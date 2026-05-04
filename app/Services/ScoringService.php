<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Collection;

class ScoringService
{
    // Points awarded per correct answer
    const POINTS_PER_CORRECT = 10;

    /**
     * Calculate total score based on submitted answers vs correct answers.
     *
     * @param  Collection  $questions   Collection of Question models
     * @param  array       $answers     ['question_id' => 'selected_option', ...]
     * @return int         Score out of (questions * POINTS_PER_CORRECT)
     */
    public function calculate(Collection $questions, array $answers): int
    {
        $score = 0;

        foreach ($questions as $question) {
            $submitted = $answers[$question->id] ?? null;

            if ($submitted !== null && strtolower(trim($submitted)) === strtolower(trim($question->correct_answer))) {
                $score += self::POINTS_PER_CORRECT;
            }
        }

        return $score;
    }

    /**
     * Calculate score as percentage out of 100.
     */
    public function asPercentage(Collection $questions, array $answers): int
    {
        if ($questions->isEmpty()) return 0;

        $raw = $this->calculate($questions, $answers);
        $max = $questions->count() * self::POINTS_PER_CORRECT;

        return (int) round(($raw / $max) * 100);
    }
}