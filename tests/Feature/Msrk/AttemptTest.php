<?php

use App\Enums\SubmitReason;
use App\Models\QuestionGroup;
use App\Models\TestAttempt;
use App\Models\User;
use App\Services\AttemptService;

beforeEach(function () {
    $this->owner = admin();
    $this->q1 = makeQuestion($this->owner, [0, 5, 0, 0, 0]);
    $this->q2 = makeQuestion($this->owner, [0, 0, 5, 0, 0]);
    $this->q3 = makeQuestion($this->owner, [1, 2, 3, 4, 5], 'per_option');
    $this->testSet = makeTestSet($this->owner, ['TWK' => [$this->q1, $this->q2], 'TKP' => [$this->q3]]);
    $this->user = User::factory()->create();
});

test('mulai test membuat attempt, soal diundi, deadline dari server', function () {
    $this->actingAs($this->user)->post(route('tests.start', $this->testSet))->assertRedirect();

    $attempt = TestAttempt::firstOrFail();
    expect($attempt->questions()->count())->toBe(3)
        ->and($attempt->deadline_at->diffInMinutes($attempt->started_at, true))->toEqual(30);
});

test('kunci jawaban tidak ada di respons Inertia sebelum submit', function () {
    $this->actingAs($this->user)->post(route('tests.start', $this->testSet));
    $attempt = TestAttempt::firstOrFail();

    $this->actingAs($this->user)->get(route('attempts.show', $attempt))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('student/Attempt')
            ->missing('questions.0.options.0.score')
            ->missing('questions.0.explanation')
            ->missing('questions.0.key'));
});

test('BR-24 skor subtes dan total dihitung saat submit', function () {
    $service = app(AttemptService::class);
    $attempt = $service->start($this->user, $this->testSet);

    $service->saveAnswer($attempt, $this->q1->id, $this->q1->options[1]->id, false); // benar: 5
    $service->saveAnswer($attempt, $this->q2->id, $this->q2->options[0]->id, true);  // salah: 0
    $service->saveAnswer($attempt, $this->q3->id, $this->q3->options[3]->id, false); // TKP: 4

    $attempt = $service->submit($attempt, SubmitReason::Manual);

    expect((float) $attempt->score)->toBe(9.0)
        ->and($attempt->subtests->map(fn ($s) => (float) $s->score)->sort()->values()->all())->toBe([4.0, 5.0]);
});

test('submit idempoten: submit kedua tidak menilai ulang', function () {
    $service = app(AttemptService::class);
    $attempt = $service->start($this->user, $this->testSet);
    $service->saveAnswer($attempt, $this->q1->id, $this->q1->options[1]->id, false);
    $first = $service->submit($attempt, SubmitReason::Manual);

    $again = $service->submit($first, SubmitReason::Timeout);

    expect($again->submit_reason)->toBe(SubmitReason::Manual)
        ->and((float) $again->score)->toBe(5.0);
});

test('BR-26 jawaban setelah deadline_at ditolak dengan 409', function () {
    $service = app(AttemptService::class);
    $attempt = $service->start($this->user, $this->testSet);
    $this->travel(31)->minutes();

    $this->actingAs($this->user)
        ->postJson(route('attempts.answer', $attempt), ['question_id' => $this->q1->id, 'option_id' => $this->q1->options[1]->id])
        ->assertStatus(409);

    expect($attempt->fresh()->submit_reason)->toBe(SubmitReason::Timeout);
});

test('job menutup attempt yang lewat waktu', function () {
    $attempt = app(AttemptService::class)->start($this->user, $this->testSet);
    $this->travel(31)->minutes();

    $this->artisan('msrk:close-expired-attempts')->assertSuccessful();

    expect($attempt->fresh()->submitted_at)->not->toBeNull()
        ->and($attempt->fresh()->submit_reason)->toBe(SubmitReason::Timeout);
});

test('BR-28 nilai tertinggi menjadi nilai resmi', function () {
    $service = app(AttemptService::class);
    $a1 = $service->start($this->user, $this->testSet);
    $service->saveAnswer($a1, $this->q1->id, $this->q1->options[1]->id, false);
    $service->submit($a1, SubmitReason::Manual);

    $a2 = $service->start($this->user, $this->testSet);
    $service->submit($a2, SubmitReason::Manual);

    expect(TestAttempt::count())->toBe(2)
        ->and($service->officialScore($this->user, $this->testSet))->toBe(5.0);
});

test('batas percobaan ditegakkan', function () {
    $this->testSet->update(['max_attempts' => 1]);
    $service = app(AttemptService::class);
    $service->submit($service->start($this->user, $this->testSet), SubmitReason::Manual);

    $this->actingAs($this->user)->post(route('tests.start', $this->testSet))->assertSessionHasNoErrors();
    expect(TestAttempt::count())->toBe(1);
});

test('mode random: soal berkelompok tidak terpecah', function () {
    $group = QuestionGroup::create(['owner_id' => $this->owner->id, 'title' => 'Bacaan', 'passage' => 'Teks']);
    $grouped = collect(range(1, 3))->map(fn () => makeQuestion($this->owner, [5, 0], 'single_key', ['question_group_id' => $group->id]));
    $ts = makeTestSet($this->owner, ['A' => []], ['selection_mode' => 'random']);
    $ts->subtests()->first()->update(['question_count' => 4]);

    foreach (range(1, 10) as $_) {
        $drawn = app(AttemptService::class)->drawQuestions($ts->fresh(), $ts->subtests()->first());
        $groupCount = $drawn->whereIn('id', $grouped->pluck('id'))->count();
        expect($groupCount)->toBeIn([0, 3]);
    }
});

test('peserta tidak bisa membuka attempt orang lain', function () {
    $attempt = app(AttemptService::class)->start($this->user, $this->testSet);

    $this->actingAs(User::factory()->create())->get(route('attempts.show', $attempt))->assertForbidden();
});
