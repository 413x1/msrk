<?php

use App\Services\ScoringService;

beforeEach(fn () => $this->scoring = app(ScoringService::class));

test('BR-22 single_key: benar = bobot, salah = 0, kosong = 0', function () {
    $q = makeQuestion(teacher(), [0, 5, 0, 0, 0]);
    [$a, $b] = $q->options->values();

    expect($this->scoring->scoreAnswer($q, $b->id))->toBe(5.0)
        ->and($this->scoring->scoreAnswer($q, $a->id))->toBe(0.0)
        ->and($this->scoring->scoreAnswer($q, null))->toBe(0.0);
});

test('BR-23 per_option: skor sesuai pilihan, kosong = 0', function () {
    $q = makeQuestion(teacher(), [1, 2, 3, 4, 5], 'per_option');

    expect($this->scoring->scoreAnswer($q, $q->options[3]->id))->toBe(4.0)
        ->and($this->scoring->scoreAnswer($q, null))->toBe(0.0);
});

test('BR-24 tidak ada nilai negatif dan pilihan soal lain bernilai 0', function () {
    $q = makeQuestion(teacher(), [0, 5]);
    $other = makeQuestion(teacher(), [5, 0]);

    expect($this->scoring->scoreAnswer($q, $other->options[0]->id))->toBe(0.0)
        ->and($this->scoring->sum([1.5, 2, '3.25']))->toBe(6.75);
});
