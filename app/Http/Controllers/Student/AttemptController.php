<?php

namespace App\Http\Controllers\Student;

use App\Enums\SubmitReason;
use App\Enums\TimerMode;
use App\Http\Controllers\Controller;
use App\Models\AttemptQuestion;
use App\Models\TestAttempt;
use App\Services\AttemptService;
use App\Services\FileService;
use App\Services\ScoringService;
use App\Support\RichText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * CAT screen. Keys, option scores and explanations are never sent before submit (SECURITY.md).
 */
class AttemptController extends Controller
{
    public function __construct(
        private AttemptService $attempts,
        private ScoringService $scoring,
        private FileService $files,
    ) {}

    public function show(Request $request, TestAttempt $attempt): Response|RedirectResponse
    {
        $this->authorizeOwner($request, $attempt);

        if (! $attempt->isSubmitted() && $this->attempts->isPastDeadline($attempt)) {
            $this->attempts->submit($attempt, SubmitReason::Timeout);
        }
        if ($attempt->isSubmitted()) {
            return redirect()->route('attempts.result', $attempt);
        }

        $attempt->load('testSet.subtests', 'questions.question.options', 'questions.question.group', 'subtests');
        $answers = $attempt->answers()->get()->keyBy('question_id');

        return Inertia::render('student/Attempt', [
            'attempt' => [
                'id' => $attempt->id,
                'title' => $attempt->testSet->title,
                'timer_mode' => $attempt->testSet->timer_mode->value,
                'deadline_at' => $attempt->deadline_at->toIso8601String(),
                'server_now' => now()->toIso8601String(),
                'subtests' => $attempt->testSet->subtests->map(function ($s) use ($attempt) {
                    $state = $attempt->subtests->firstWhere('test_subtest_id', $s->id);

                    return [
                        'id' => $s->id,
                        'name' => $s->name,
                        'minutes' => $s->minutes,
                        'deadline_at' => $state?->deadline_at?->toIso8601String(),
                    ];
                }),
            ],
            'questions' => $attempt->questions->map(fn (AttemptQuestion $aq) => [
                'id' => $aq->question_id,
                'number' => $aq->sort_order,
                'subtest_id' => $aq->test_subtest_id,
                'body' => RichText::forQuestion($aq->question->body, $aq->question->text_format, $this->files, 180),
                'text_format' => $aq->question->text_format->value,
                'image_url' => $this->files->url($aq->question->image_path, 180),
                'passage' => RichText::forDisplay($aq->question->group?->passage, $this->files, 180),
                'passage_image_url' => $this->files->url($aq->question->group?->image_path, 180),
                'options' => collect($aq->option_order)->values()->map(function ($optionId, $i) use ($aq) {
                    $o = $aq->question->options->firstWhere('id', $optionId);

                    return $o ? [
                        'id' => $o->id,
                        'label' => mb_chr(65 + $i),
                        'body' => RichText::forQuestion($o->body, $aq->question->text_format, $this->files, 180),
                        'image_url' => $this->files->url($o->image_path, 180),
                    ] : null;
                })->filter()->values(),
                'answer' => $answers->get($aq->question_id)?->question_option_id,
                'doubtful' => (bool) $answers->get($aq->question_id)?->is_doubtful,
            ]),
        ]);
    }

    /** Saved on every click (NFR-06). Returns 409 after the deadline. */
    public function answer(Request $request, TestAttempt $attempt): JsonResponse
    {
        $this->authorizeOwner($request, $attempt);
        $data = $request->validate([
            'question_id' => ['required', 'integer'],
            'option_id' => ['nullable', 'integer'],
            'doubtful' => ['boolean'],
        ]);

        $answer = $this->attempts->saveAnswer($attempt, $data['question_id'], $data['option_id'] ?? null, (bool) ($data['doubtful'] ?? false));

        return response()->json(['saved' => true, 'answered_at' => $answer->answered_at]);
    }

    public function enterSubtest(Request $request, TestAttempt $attempt, int $subtest): JsonResponse
    {
        $this->authorizeOwner($request, $attempt);
        abort_unless($attempt->testSet->timer_mode === TimerMode::PerSubtest, 422);
        $state = $this->attempts->enterSubtest($attempt, $subtest);

        return response()->json(['deadline_at' => $state?->deadline_at?->toIso8601String()]);
    }

    public function tabSwitch(Request $request, TestAttempt $attempt): JsonResponse
    {
        $this->authorizeOwner($request, $attempt);
        $this->attempts->recordTabSwitch($attempt);

        return response()->json(['count' => $attempt->fresh()->tab_switch_count]);
    }

    public function submit(Request $request, TestAttempt $attempt): RedirectResponse
    {
        $this->authorizeOwner($request, $attempt);
        $reason = $this->attempts->isPastDeadline($attempt) ? SubmitReason::Timeout : SubmitReason::Manual;
        $this->attempts->submit($attempt, $reason);

        return redirect()->route('attempts.result', $attempt);
    }

    /** BR-29 / BR-54: result, key and explanation; still visible after access ends. */
    public function result(Request $request, TestAttempt $attempt): Response|RedirectResponse
    {
        $user = $request->user();
        abort_unless($attempt->user_id === $user->id || $user->isAdmin() || $attempt->testSet->owner_id === $user->id, 403);
        if (! $attempt->isSubmitted()) {
            return redirect()->route('attempts.show', $attempt);
        }

        $attempt->load('testSet.subtests', 'questions.question.options', 'questions.question.group', 'subtests');
        $answers = $attempt->answers()->get()->keyBy('question_id');

        return Inertia::render('student/AttemptResult', [
            'attempt' => [
                'id' => $attempt->id,
                'test_set_id' => $attempt->test_set_id,
                'title' => $attempt->testSet->title,
                'score' => (float) $attempt->score,
                'submitted_at' => $attempt->submitted_at,
                'submit_reason' => $attempt->submit_reason?->label(),
                'tab_switch_count' => $attempt->tab_switch_count,
                'official_score' => $this->attempts->officialScore($attempt->user, $attempt->testSet),
                'subtests' => $attempt->testSet->subtests->map(fn ($s) => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'score' => (float) ($attempt->subtests->firstWhere('test_subtest_id', $s->id)->score ?? 0),
                    'max_score' => round($attempt->questions->where('test_subtest_id', $s->id)->sum(fn ($aq) => $aq->question->maxScore()), 2),
                ]),
            ],
            'questions' => $attempt->questions->map(function (AttemptQuestion $aq) use ($answers) {
                $q = $aq->question;
                $answer = $answers->get($q->id);
                $key = $this->scoring->keyOption($q);

                return [
                    'id' => $q->id,
                    'number' => $aq->sort_order,
                    'subtest_id' => $aq->test_subtest_id,
                    'body' => RichText::forQuestion($q->body, $q->text_format, $this->files),
                    'text_format' => $q->text_format->value,
                    'image_url' => $this->files->url($q->image_path, 60),
                    'passage' => RichText::forDisplay($q->group?->passage, $this->files),
                    'scoring_mode' => $q->scoring_mode->value,
                    'options' => collect($aq->option_order)->values()->map(function ($id, $i) use ($q) {
                        $o = $q->options->firstWhere('id', $id);

                        return $o ? ['id' => $o->id, 'label' => mb_chr(65 + $i), 'body' => RichText::forQuestion($o->body, $q->text_format, $this->files), 'image_url' => $this->files->url($o->image_path, 60), 'score' => (float) $o->score] : null;
                    })->filter()->values(),
                    'answer' => $answer?->question_option_id,
                    'key' => $key?->id,
                    'score' => (float) ($answer->score ?? 0),
                    'explanation' => RichText::forQuestion($q->explanation, $q->text_format, $this->files),
                    'explanation_image_url' => $this->files->url($q->explanation_image, 60),
                    'explanation_video_url' => $q->explanation_video_url,
                ];
            }),
        ]);
    }

    public function history(Request $request): Response
    {
        return Inertia::render('student/ScoreHistory', [
            'attempts' => $request->user()->attempts()->whereNotNull('submitted_at')->with('testSet')->latest('submitted_at')->paginate(20)
                ->through(fn ($a) => [
                    'id' => $a->id,
                    'test_set' => $a->testSet->title,
                    'type' => $a->testSet->type->label(),
                    'score' => (float) $a->score,
                    'submitted_at' => $a->submitted_at,
                ]),
        ]);
    }

    private function authorizeOwner(Request $request, TestAttempt $attempt): void
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);
    }
}
