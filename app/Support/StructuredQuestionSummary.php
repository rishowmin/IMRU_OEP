<?php

namespace App\Support;

class StructuredQuestionSummary
{
    public static function fromParts(array $parts): array
    {
        $difficultyRanks = [
            'easy' => 1,
            'medium' => 2,
            'hard' => 3,
        ];
        $bloomRanks = [
            'remember' => 1,
            'understand' => 2,
            'apply' => 3,
            'analyze' => 4,
            'evaluate' => 5,
            'create' => 6,
        ];

        $difficulty = 'medium';
        $highestDifficulty = 0;
        $bloom = 'remember';
        $highestBloom = 0;
        $totalMarks = 0.0;

        foreach ($parts as $part) {
            $partDifficulty = (string) ($part['difficulty_level'] ?? '');
            $difficultyRank = $difficultyRanks[$partDifficulty] ?? 0;
            if ($difficultyRank > $highestDifficulty) {
                $highestDifficulty = $difficultyRank;
                $difficulty = $partDifficulty;
            }

            $partBloom = (string) ($part['bloom_level'] ?? '');
            $bloomRank = $bloomRanks[$partBloom] ?? 0;
            if ($bloomRank > $highestBloom) {
                $highestBloom = $bloomRank;
                $bloom = $partBloom;
            }

            $totalMarks += (float) ($part['marks'] ?? 0);
        }

        return [
            'difficulty_level' => $difficulty,
            'bloom_level' => $bloom,
            'marks' => $totalMarks,
        ];
    }
}
