<?php

namespace App\Http\Controllers\Student;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\TestSet;
use App\Services\AccessService;
use App\Services\AttemptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TestSetController extends Controller
{
    public function __construct(private AccessService $access, private AttemptService $attempts) {}

    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('student/Tests', [
            'testSets' => TestSet::published()->with('examCategory', 'subtests', 'accessCategories', 'linkable')->latest()->get()
                ->map(fn (TestSet $t) => [
                    'id' => $t->id,
                    'title' => $t->title,
                    'type' => $t->type->value,
                    'type_label' => $t->type->label(),
                    'category' => $t->examCategory->name,
                    'minutes' => $t->durationMinutes(),
                    'subtest_count' => $t->subtests->count(),
                    'can_access' => $this->access->canAccess($user, $t),
                    'best_score' => $this->attempts->officialScore($user, $t),
                ]),
        ]);
    }

    public function show(Request $request, TestSet $testSet): Response
    {
        $user = $request->user();
        abort_unless($testSet->status === ContentStatus::Terbit || $this->access->canManage($user, $testSet), 404);
        $testSet->load('subtests', 'examCategory');

        $open = $this->attempts->openAttempt($user, $testSet);

        return Inertia::render('student/TestInfo', [
            'testSet' => [
                'id' => $testSet->id,
                'title' => $testSet->title,
                'description' => $testSet->description,
                'type_label' => $testSet->type->label(),
                'category' => $testSet->examCategory->name,
                'timer_mode' => $testSet->timer_mode->value,
                'minutes' => $testSet->durationMinutes(),
                'max_attempts' => $testSet->max_attempts,
                'subtests' => $testSet->subtests->map(fn ($s) => ['name' => $s->name, 'minutes' => $s->minutes, 'question_count' => $s->question_count]),
            ],
            'canAccess' => $this->access->canAccess($user, $testSet),
            'remainingAttempts' => $this->attempts->remainingAttempts($user, $testSet),
            'openAttemptId' => $open && ! $this->attempts->isPastDeadline($open) ? $open->id : null,
            'officialScore' => $this->attempts->officialScore($user, $testSet),
            'history' => $user->attempts()->where('test_set_id', $testSet->id)->whereNotNull('submitted_at')->latest()->get()
                ->map(fn ($a) => ['id' => $a->id, 'score' => (float) $a->score, 'submitted_at' => $a->submitted_at, 'reason' => $a->submit_reason?->label()]),
            'products' => Product::purchasable()
                ->whereHas('items', fn ($q) => $q->where('item_type', 'test_set')->where('item_id', $testSet->id))
                ->get()->map(fn ($p) => ['id' => $p->id, 'title' => $p->title, 'price' => $p->price, 'type_label' => $p->type->label()]),
        ]);
    }

    public function start(Request $request, TestSet $testSet): RedirectResponse
    {
        $attempt = $this->attempts->start($request->user(), $testSet);

        return redirect()->route('attempts.show', $attempt);
    }
}
