<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Entitlement;
use App\Models\Product;
use App\Models\User;
use App\Services\AdminActivityLogger;
use App\Services\EntitlementService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(private EntitlementService $entitlements, private AdminActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        return Inertia::render('admin/Users', [
            'users' => User::query()->with('roles')
                ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                    ->where('name', 'like', '%'.$request->string('q').'%')
                    ->orWhere('email', 'like', '%'.$request->string('q').'%')
                    ->orWhere('username', 'like', '%'.$request->string('q').'%')))
                ->when($request->input('role') === 'guru', fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('role', 'guru')))
                ->latest()->paginate(25)->withQueryString()
                ->through(fn (User $u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'username' => $u->username,
                    'email' => $u->email,
                    'is_admin' => $u->is_admin,
                    'is_teacher' => $u->isTeacher(),
                    'verified' => $u->email_verified_at !== null,
                    'created_at' => $u->created_at,
                ]),
            'filters' => $request->only('q', 'role'),
        ]);
    }

    public function show(User $user): Response
    {
        $user->load('roles', 'devices');

        return Inertia::render('admin/User', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'phone_wa' => $user->phone_wa,
                'gender' => $user->gender?->label(),
                'birth_date' => $user->birth_date?->toDateString(),
                'is_admin' => $user->is_admin,
                'is_teacher' => $user->isTeacher(),
                'google' => $user->google_id !== null,
                'verified' => $user->email_verified_at !== null,
                'created_at' => $user->created_at,
                'devices' => $user->devices->map(fn ($d) => ['label' => $d->device_label, 'ip' => $d->ip, 'last_active_at' => $d->last_active_at]),
            ],
            'entitlements' => $user->entitlements()->with('item')->latest()->get()->map(fn (Entitlement $e) => [
                'id' => $e->id,
                'title' => $e->item?->getAttribute('title') ?? $e->scope->label(),
                'scope' => $e->scope->label(),
                'source' => $e->source->label(),
                'status' => $e->status->value,
                'status_label' => $e->status->label(),
                'starts_at' => $e->starts_at,
                'ends_at' => $e->ends_at,
            ]),
            'orders' => $user->orders()->with('product:id,title')->latest()->limit(20)->get()->map(fn ($o) => [
                'id' => $o->id, 'invoice_number' => $o->invoice_number, 'product' => $o->product->title, 'amount' => $o->amount,
                'status' => $o->status->value, 'status_label' => $o->status->label(), 'created_at' => $o->created_at,
            ]),
            'products' => Product::where('is_active', true)->orderBy('title')->get(['id', 'title', 'type'])
                ->map(fn ($p) => ['id' => $p->id, 'label' => $p->type->label().': '.$p->title]),
        ]);
    }

    /** FR-AUTH-06: admin grants or revokes the teacher role directly. */
    public function toggleTeacher(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is_admin, 422);
        if ($user->isTeacher()) {
            $user->revokeRole(UserRole::Guru);
            $this->logger->log($request->user(), 'role.revoke_teacher', $user);
            $this->toast('Role guru dicabut.');
        } else {
            $user->grantRole(UserRole::Guru);
            $this->logger->log($request->user(), 'role.grant_teacher', $user);
            $this->toast('Role guru diberikan.');
        }

        return back();
    }

    public function grantAccess(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['product_id' => ['required', 'exists:products,id']]);
        $this->entitlements->grantDirect($request->user(), $user, Product::findOrFail($request->integer('product_id')));
        $this->toast('Akses diberikan.');

        return back();
    }

    public function extend(Request $request, Entitlement $entitlement): RedirectResponse
    {
        $data = $request->validate(['ends_at' => ['required', 'date', 'after:now']], ['ends_at.after' => 'Tanggal berakhir harus setelah hari ini.']);
        $this->entitlements->extend($request->user(), $entitlement, CarbonImmutable::parse($data['ends_at'])->endOfDay());
        $this->toast('Masa akses diperbarui.');

        return back();
    }

    public function reopen(Request $request, Entitlement $entitlement): RedirectResponse
    {
        $data = $request->validate(['ends_at' => ['nullable', 'date', 'after:now']]);
        $this->entitlements->reopen($request->user(), $entitlement, isset($data['ends_at']) ? CarbonImmutable::parse($data['ends_at'])->endOfDay() : null);
        $this->toast('Akses dibuka kembali.');

        return back();
    }

    public function close(Request $request, Entitlement $entitlement): RedirectResponse
    {
        $this->entitlements->close($request->user(), $entitlement);
        $this->toast('Akses ditutup.');

        return back();
    }
}
