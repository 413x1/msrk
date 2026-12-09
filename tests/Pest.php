<?php

use App\Enums\UserRole;
use App\Models\BankAccount;
use App\Models\DifficultyLevel;
use App\Models\ExamCategory;
use App\Models\Question;
use App\Models\TestSet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Unit');

function admin(): User
{
    return User::factory()->admin()->create();
}

function teacher(): User
{
    $u = User::factory()->create();
    $u->grantRole(UserRole::Guru);

    return $u->fresh();
}

function difficulty(): DifficultyLevel
{
    return DifficultyLevel::firstOrCreate(['name' => 'mudah'], ['sort_order' => 0]);
}

function bank(): BankAccount
{
    return BankAccount::factory()->create();
}

/**
 * @param  array<int, float>  $scores
 */
function makeQuestion(User $owner, array $scores, string $mode = 'single_key', array $attrs = []): Question
{
    $q = Question::create([
        'owner_id' => $owner->id,
        'body' => 'Soal',
        'difficulty_level_id' => difficulty()->id,
        'scoring_mode' => $mode,
        'status' => 'terbit',
        ...$attrs,
    ]);
    foreach ($scores as $i => $score) {
        $q->options()->create(['label' => chr(65 + $i), 'body' => 'Opsi '.chr(65 + $i), 'score' => $score, 'sort_order' => $i]);
    }

    return $q->load('options');
}

/**
 * A published test set with fixed questions per subtest.
 *
 * @param  array<string, array<int, Question>>  $subtests
 */
function makeTestSet(User $owner, array $subtests, array $attrs = [], array $access = ['gratis']): TestSet
{
    $ts = TestSet::create([
        'owner_id' => $owner->id,
        'exam_category_id' => ExamCategory::factory()->create()->id,
        'type' => 'tryout',
        'title' => 'Tryout',
        'timer_mode' => 'overall',
        'total_minutes' => 30,
        'selection_mode' => 'fixed_shuffled',
        'status' => 'terbit',
        ...$attrs,
    ]);
    $i = 0;
    foreach ($subtests as $name => $questions) {
        $s = $ts->subtests()->create(['name' => $name, 'sort_order' => $i++, 'minutes' => ($attrs['timer_mode'] ?? 'overall') === 'per_subtest' ? 10 : null]);
        foreach ($questions as $n => $q) {
            $s->questions()->attach($q->id, ['sort_order' => $n]);
        }
    }
    $ts->syncAccessCategories($access);

    return $ts->fresh();
}
