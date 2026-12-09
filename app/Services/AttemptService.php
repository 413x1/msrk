<?php

namespace App\Services;

use App\Enums\ContentStatus;
use App\Enums\SelectionMode;
use App\Enums\SubmitReason;
use App\Enums\TimerMode;
use App\Exceptions\DomainException;
use App\Models\AttemptAnswer;
use App\Models\AttemptQuestion;
use App\Models\AttemptSubtest;
use App\Models\Question;
use App\Models\TestAttempt;
use App\Models\TestSet;
use App\Models\TestSubtest;
use App\Models\User;
use App\Notifications\TestCompleted;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Server-side test state: drawn questions, option order and deadlines live in the DB (ARCHITECTURE.md).
 */
class AttemptService
{
    /** Seconds of network grace after a deadline before answers are refused. */
    public const GRACE_SECONDS = 5;

    public function __construct(
        private AccessService $access,
        private ScoringService $scoring,
    ) {}

    public function openAttempt(User $user, TestSet $testSet): ?TestAttempt
    {
        return TestAttempt::query()
            ->where('user_id', $user->id)
            ->where('test_set_id', $testSet->id)
            ->open()
            ->latest('id')
            ->first();
    }

    public function attemptsUsed(User $user, TestSet $testSet): int
    {
        return TestAttempt::query()->where('user_id', $user->id)->where('test_set_id', $testSet->id)->count();
    }

    public function remainingAttempts(User $user, TestSet $testSet): ?int
    {
        return $testSet->max_attempts === null
            ? null
            : max(0, $testSet->max_attempts - $this->attemptsUsed($user, $testSet));
    }

    /**
     * Start a new attempt or resume the open one.
     */
    public function start(User $user, TestSet $testSet): TestAttempt
    {
        if (! $this->access->canAccess($user, $testSet)) {
            throw new DomainException('Konten ini butuh paket aktif.', 403);
        }

        $open = $this->openAttempt($user, $testSet);
        if ($open) {
            if ($this->isPastDeadline($open)) {
                $this->submit($open, SubmitReason::Timeout);
            } else {
                return $open;
            }
        }

        if ($this->remainingAttempts($user, $testSet) === 0) {
            throw new DomainException('Batas percobaan untuk test ini sudah habis.');
        }

        $testSet->loadMissing('subtests');
        if ($testSet->subtests->isEmpty()) {
            throw new DomainException('Test ini belum memiliki subtes.');
        }

        return DB::transaction(function () use ($user, $testSet) {
            $now = CarbonImmutable::now();
            $attempt = TestAttempt::create([
                'user_id' => $user->id,
                'test_set_id' => $testSet->id,
                'started_at' => $now,
                'deadline_at' => $now->addMinutes(max(1, $testSet->durationMinutes())),
            ]);

            $order = 0;
            $used = [];
            foreach ($testSet->subtests as $i => $subtest) {
                $questions = $this->drawQuestions($testSet, $subtest, $used);
                foreach ($questions as $question) {
                    $used[] = $question->id;
                    AttemptQuestion::create([
                        'test_attempt_id' => $attempt->id,
                        'test_subtest_id' => $subtest->id,
                        'question_id' => $question->id,
                        'sort_order' => ++$order,
                        'option_order' => $question->options->pluck('id')->all(),
                    ]);
                }

                if ($testSet->timer_mode === TimerMode::PerSubtest) {
                    AttemptSubtest::create([
                        'test_attempt_id' => $attempt->id,
                        'test_subtest_id' => $subtest->id,
                        // The first subtest starts immediately; others when first entered.
                        'started_at' => $i === 0 ? $now : null,
                        'deadline_at' => $i === 0 ? $now->addMinutes((int) $subtest->minutes) : null,
                    ]);
                }
            }

            if ($order === 0) {
                throw new DomainException('Belum ada soal yang bisa diujikan pada test ini.');
            }

            return $attempt;
        });
    }

    /**
     * Pick questions for a subtest. Grouped questions (shared passage) are never split.
     *
     * @param  array<int, int>  $exclude
     * @return Collection<int, Question>
     */
    public function drawQuestions(TestSet $testSet, TestSubtest $subtest, array $exclude = []): Collection
    {
        if ($testSet->selection_mode === SelectionMode::FixedShuffled) {
            $pool = $subtest->questions()->with('options')->get()->whereNotIn('id', $exclude)->values();

            return $this->shuffleUnits($pool)->flatten(1)->values();
        }

        $owner = $testSet->owner;
        $pool = Question::query()
            ->with('options')
            ->where('status', ContentStatus::Terbit)
            ->when(! $owner->isAdmin(), fn ($q) => $q->where('owner_id', $owner->id)) // BR-20
            ->where(fn ($q) => $q->whereNull('exam_category_id')->orWhere('exam_category_id', $testSet->exam_category_id))
            ->when($subtest->difficulty_level_id, fn ($q) => $q->where('difficulty_level_id', $subtest->difficulty_level_id))
            ->whereNotIn('id', $exclude)
            ->get();

        $target = (int) ($subtest->question_count ?? 0);
        $picked = collect();
        foreach ($this->shuffleUnits($pool) as $unit) {
            if ($picked->count() >= $target) {
                break;
            }
            if ($picked->count() + $unit->count() > $target && $unit->count() > 1) {
                continue; // a group that does not fit is skipped rather than split
            }
            $picked = $picked->concat($unit);
        }

        return $picked->values();
    }

    /**
     * Group questions into units (a passage group or a single question) and shuffle the units.
     *
     * @param  Collection<int, Question>  $questions
     * @return Collection<int, Collection<int, Question>>
     */
    private function shuffleUnits(Collection $questions): Collection
    {
        return $questions
            ->groupBy(fn (Question $q) => $q->question_group_id ? 'g'.$q->question_group_id : 'q'.$q->id)
            ->map(fn (Collection $unit) => $unit->sortBy('id')->values())
            ->shuffle()
            ->values();
    }

    public function isPastDeadline(TestAttempt $attempt, ?CarbonImmutable $at = null): bool
    {
        $at ??= CarbonImmutable::now();

        return $at->greaterThan(CarbonImmutable::parse($attempt->deadline_at)->addSeconds(self::GRACE_SECONDS));
    }

    /**
     * Per-subtest timer: start the subtest clock the first time it is opened.
     */
    public function enterSubtest(TestAttempt $attempt, int $subtestId): ?AttemptSubtest
    {
        $state = AttemptSubtest::query()
            ->where('test_attempt_id', $attempt->id)
            ->where('test_subtest_id', $subtestId)
            ->first();

        if ($state && $state->started_at === null && ! $attempt->isSubmitted()) {
            $now = CarbonImmutable::now();
            $deadline = $now->addMinutes((int) $state->subtest->minutes);
            $attemptDeadline = CarbonImmutable::parse($attempt->deadline_at);
            $state->update([
                'started_at' => $now,
                'deadline_at' => $deadline->lessThan($attemptDeadline) ? $deadline : $attemptDeadline,
            ]);
        }

        return $state;
    }

    /**
     * Save one answer (each click). Refused after the deadline (HTTP 409).
     */
    public function saveAnswer(TestAttempt $attempt, int $questionId, ?int $optionId, bool $doubtful): AttemptAnswer
    {
        if ($attempt->isSubmitted()) {
            throw new DomainException('Test sudah selesai.', 409);
        }
        if ($this->isPastDeadline($attempt)) {
            $this->submit($attempt, SubmitReason::Timeout);
            throw new DomainException('Waktu habis. Jawaban sudah dikumpulkan.', 409);
        }

        /** @var AttemptQuestion|null $aq */
        $aq = $attempt->questions()->where('question_id', $questionId)->first();
        if ($aq === null) {
            throw new DomainException('Soal tidak ditemukan pada test ini.', 404);
        }
        if ($optionId !== null && ! in_array($optionId, $aq->option_order, true)) {
            throw new DomainException('Pilihan jawaban tidak valid.');
        }

        if ($attempt->testSet->timer_mode === TimerMode::PerSubtest) {
            $state = $this->enterSubtest($attempt, $aq->test_subtest_id);
            if ($state && $state->deadline_at
                && CarbonImmutable::now()->greaterThan(CarbonImmutable::parse($state->deadline_at)->addSeconds(self::GRACE_SECONDS))) {
                throw new DomainException('Waktu subtes ini sudah habis.', 409);
            }
        }

        return AttemptAnswer::updateOrCreate(
            ['test_attempt_id' => $attempt->id, 'question_id' => $questionId],
            ['question_option_id' => $optionId, 'is_doubtful' => $doubtful, 'answered_at' => now()],
        );
    }

    public function recordTabSwitch(TestAttempt $attempt): void
    {
        if (! $attempt->isSubmitted()) {
            $attempt->increment('tab_switch_count');
        }
    }

    /**
     * Submit and grade. Idempotent: a second submit returns the same result without re-grading.
     */
    public function submit(TestAttempt $attempt, SubmitReason $reason): TestAttempt
    {
        $graded = DB::transaction(function () use ($attempt, $reason) {
            /** @var TestAttempt $locked */
            $locked = TestAttempt::query()->lockForUpdate()->findOrFail($attempt->id);
            if ($locked->isSubmitted()) {
                return false;
            }

            $attemptQuestions = $locked->questions()->with('question.options')->get();
            $answers = $locked->answers()->get()->keyBy('question_id');
            $subtestScores = [];

            foreach ($attemptQuestions as $aq) {
                /** @var AttemptAnswer|null $answer */
                $answer = $answers->get($aq->question_id);
                $score = $this->scoring->scoreAnswer($aq->question, $answer?->question_option_id);
                $answer?->update(['score' => $score]);
                $subtestScores[$aq->test_subtest_id] = ($subtestScores[$aq->test_subtest_id] ?? 0) + $score;
            }

            foreach ($locked->testSet->subtests as $subtest) {
                AttemptSubtest::updateOrCreate(
                    ['test_attempt_id' => $locked->id, 'test_subtest_id' => $subtest->id],
                    ['score' => round($subtestScores[$subtest->id] ?? 0, 2)],
                );
            }

            $locked->update([
                'submitted_at' => now(),
                'submit_reason' => $reason,
                'score' => $this->scoring->sum($subtestScores), // BR-24
            ]);

            return true;
        });

        $attempt->refresh();
        if ($graded) {
            $attempt->user->notify(new TestCompleted($attempt));
        }

        return $attempt;
    }

    /**
     * BR-28: the highest score is the official one.
     */
    public function officialScore(User $user, TestSet $testSet): ?float
    {
        $max = TestAttempt::query()
            ->where('user_id', $user->id)
            ->where('test_set_id', $testSet->id)
            ->whereNotNull('submitted_at')
            ->max('score');

        return $max === null ? null : (float) $max;
    }

    /**
     * Scheduled: submit attempts whose deadline has passed.
     */
    public function closeExpired(): int
    {
        $count = 0;
        TestAttempt::query()
            ->open()
            ->where('deadline_at', '<', now()->subSeconds(self::GRACE_SECONDS))
            ->each(function (TestAttempt $attempt) use (&$count) {
                $this->submit($attempt, SubmitReason::Timeout);
                $count++;
            });

        return $count;
    }
}
