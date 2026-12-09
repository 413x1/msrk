<?php

namespace App\Services;

use App\Enums\ScoringMode;
use App\Models\Question;
use App\Models\QuestionOption;

/**
 * Simple scoring without IRT (BR-22..BR-24).
 */
class ScoringService
{
    /**
     * Score one answer. Empty answers and options of other questions score 0; never negative.
     */
    public function scoreAnswer(Question $question, ?int $optionId): float
    {
        if ($optionId === null) {
            return 0.0;
        }

        /** @var QuestionOption|null $option */
        $option = $question->options->firstWhere('id', $optionId);
        if ($option === null) {
            return 0.0;
        }

        $score = (float) $option->score;

        if ($question->scoring_mode === ScoringMode::SingleKey) {
            // Only the key (the option carrying the weight) scores; any other option is 0.
            $key = $this->keyOption($question);

            return $key && $key->id === $option->id ? max(0.0, $score) : 0.0;
        }

        return max(0.0, $score);
    }

    public function keyOption(Question $question): ?QuestionOption
    {
        $best = $question->options->sortByDesc(fn (QuestionOption $o) => (float) $o->score)->first();

        return $best && (float) $best->score > 0 ? $best : null;
    }

    /**
     * @param  iterable<float|int|string|null>  $scores
     */
    public function sum(iterable $scores): float
    {
        $total = 0.0;
        foreach ($scores as $s) {
            $total += (float) $s;
        }

        return round($total, 2);
    }
}
