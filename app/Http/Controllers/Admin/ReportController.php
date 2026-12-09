<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EntitlementStatus;
use App\Enums\OrderStatus;
use App\Exports\SalesExport;
use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Entitlement;
use App\Models\Order;
use App\Models\TestAttempt;
use App\Models\TestSet;
use App\Models\User;
use App\Models\UserDevice;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** FR-ADMIN-02..06 */
class ReportController extends Controller
{
    public function sales(Request $request): Response
    {
        [$from, $to] = $this->range($request);
        $orders = $this->salesQuery($from, $to)->with('product:id,title,type')->get();

        return Inertia::render('admin/reports/Sales', [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'total' => $orders->sum('amount'),
            'count' => $orders->count(),
            'byDay' => $orders->groupBy(fn ($o) => $o->verified_at->setTimezone(config('app.timezone'))->toDateString())
                ->map(fn ($g, $day) => ['day' => $day, 'count' => $g->count(), 'amount' => $g->sum('amount')])->sortKeys()->values(),
            'byMonth' => $orders->groupBy(fn ($o) => $o->verified_at->setTimezone(config('app.timezone'))->format('Y-m'))
                ->map(fn ($g, $m) => ['month' => $m, 'count' => $g->count(), 'amount' => $g->sum('amount')])->sortKeys()->values(),
            'byProduct' => $orders->groupBy('product_id')
                ->map(fn ($g) => ['product' => $g->first()->product->title, 'count' => $g->count(), 'amount' => $g->sum('amount')])->sortByDesc('amount')->values(),
            'byType' => $orders->groupBy(fn ($o) => $o->product->type->label())
                ->map(fn ($g, $type) => ['type' => $type, 'count' => $g->count(), 'amount' => $g->sum('amount')])->values(),
        ]);
    }

    public function salesExport(Request $request): BinaryFileResponse
    {
        [$from, $to] = $this->range($request);
        $orders = $this->salesQuery($from, $to)->with('product:id,title,type', 'user:id,name,email')->orderBy('verified_at')->get();

        return Excel::download(new SalesExport($orders), 'penjualan-'.$from->toDateString().'-'.$to->toDateString().'.xlsx');
    }

    public function access(): Response
    {
        $active = Entitlement::query()->where('status', EntitlementStatus::Aktif)->where('ends_at', '>', now());

        return Inertia::render('admin/reports/Access', [
            'activeCount' => (clone $active)->count(),
            'expiringSoon' => (clone $active)->where('ends_at', '<=', now()->addDays(7))->with('user:id,name,email', 'item')->orderBy('ends_at')->get()
                ->map(fn ($e) => [
                    'id' => $e->id,
                    'user_id' => $e->user_id,
                    'user' => $e->user->name,
                    'email' => $e->user->email,
                    'title' => $e->item?->getAttribute('title') ?? $e->scope->label(),
                    'ends_at' => $e->ends_at,
                ]),
            'byScope' => (clone $active)->select('scope', DB::raw('count(*) as total'))->groupBy('scope')->get()
                ->map(fn ($r) => ['scope' => $r->scope->label(), 'total' => (int) $r->getAttribute('total')]),
        ]);
    }

    public function participants(Request $request): Response
    {
        [$from, $to] = $this->range($request);
        $tz = config('app.timezone');

        $registrations = User::query()->where('is_admin', false)->whereBetween('created_at', [$from, $to])->get(['created_at'])
            ->groupBy(fn ($u) => $u->created_at->setTimezone($tz)->toDateString())
            ->map(fn ($g, $day) => ['day' => $day, 'total' => $g->count()])->sortKeys()->values();

        // Daily active participants approximated from devices active and test attempts started per day.
        $attemptUsers = TestAttempt::query()->whereBetween('started_at', [$from, $to])->get(['user_id', 'started_at'])
            ->groupBy(fn ($a) => $a->started_at->setTimezone($tz)->toDateString())
            ->map(fn ($g, $day) => ['day' => $day, 'total' => $g->pluck('user_id')->unique()->count()])->sortKeys()->values();

        return Inertia::render('admin/reports/Participants', [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'totalUsers' => User::where('is_admin', false)->count(),
            'activeToday' => UserDevice::where('last_active_at', '>=', now()->startOfDay())->distinct('user_id')->count('user_id'),
            'registrations' => $registrations,
            'dailyTestTakers' => $attemptUsers,
        ]);
    }

    public function tests(Request $request): Response
    {
        $selected = $request->integer('test_set') ?: null;
        $stats = null;
        if ($selected) {
            $attempts = TestAttempt::query()->where('test_set_id', $selected)->whereNotNull('submitted_at')->with('user:id,name,username')->get();
            // BR-28: official score = best attempt per participant.
            $best = $attempts->groupBy('user_id')->map(fn ($g) => $g->sortByDesc('score')->first())->values();
            $scores = $best->pluck('score')->map(fn ($s) => (float) $s);
            $max = max(1, (int) ceil($scores->max() ?? 1));
            $bucket = max(1, (int) ceil($max / 10));
            $distribution = $scores->groupBy(fn ($s) => (int) floor($s / $bucket) * $bucket)
                ->map(fn ($g, $start) => ['range' => $start.'–'.($start + $bucket - 1), 'start' => $start, 'total' => $g->count()])
                ->sortBy('start')->values();

            $stats = [
                'participants' => $best->count(),
                'attempts' => $attempts->count(),
                'average' => round($scores->avg() ?? 0, 2),
                'highest' => $scores->max(),
                'lowest' => $scores->min(),
                'distribution' => $distribution,
                'top' => $best->sortByDesc('score')->take(10)->values()->map(fn ($a) => [
                    'user' => $a->user->name, 'username' => $a->user->username, 'score' => (float) $a->score, 'attempt_id' => $a->id,
                ]),
            ];
        }

        return Inertia::render('admin/reports/Tests', [
            'testSets' => TestSet::orderBy('title')->get(['id', 'title']),
            'selected' => $selected,
            'stats' => $stats,
        ]);
    }

    public function activity(Request $request): Response
    {
        return Inertia::render('admin/reports/Activity', [
            'logs' => AdminActivityLog::query()->with('admin:id,name')->latest('created_at')->paginate(50)
                ->through(fn ($l) => [
                    'id' => $l->id,
                    'admin' => $l->admin->name,
                    'action' => $l->action,
                    'subject' => $l->subject_type ? $l->subject_type.' #'.$l->subject_id : null,
                    'data' => $l->data,
                    'created_at' => $l->created_at,
                ]),
        ]);
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function range(Request $request): array
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        $from = $request->filled('from') ? CarbonImmutable::parse($request->input('from'))->startOfDay() : now()->startOfMonth();
        $to = $request->filled('to') ? CarbonImmutable::parse($request->input('to'))->endOfDay() : now()->endOfDay();

        return [$from, $to];
    }

    /**
     * @return Builder<Order>
     */
    private function salesQuery(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return Order::query()->where('status', OrderStatus::Diverifikasi)->whereBetween('verified_at', [$from, $to]);
    }
}
