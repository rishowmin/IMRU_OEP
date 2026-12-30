<?php

namespace App\Services;

use App\Models\Academic\AcaAiExamSet;
use App\Services\AiQuestionGeneratorService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Builds an exam set by asking the LLM to WRITE new questions.
 * Nothing is selected from the question bank any more.
 *
 * Replace the whole file: app/Services/AiExamGeneratorService.php
 * (needs app/Services/AiQuestionGeneratorService.php as well)
 */
class AiExamGeneratorService
{
    private const BLOOM_LEVELS = ['remember', 'understand', 'apply', 'analyze', 'evaluate', 'create'];

    private string $model;

    public function __construct(private AiQuestionGeneratorService $questionGenerator)
    {
        $this->model = config('services.groq.model', 'openai/gpt-oss-120b');
    }

    public function generateExamCode(): string
    {
        do {
            $code = 'AI-' . strtoupper(Str::random(6));
        } while (AcaAiExamSet::withoutGlobalScopes()->where('exam_code', $code)->exists());

        return $code;
    }

    public function generate(array $config): AcaAiExamSet
    {
        $diffTargets = $this->calculateTargetCounts(
            $config['total_questions'],
            $config['easy_percent'],
            $config['medium_percent'],
            $config['hard_percent'],
        );

        $qtTargets = $this->calculateQtTargets(
            $config['total_questions'],
            $config['question_type'] ?? 'All',
            $config['qtype1_percent'] ?? 100,
            $config['qtype2_percent'] ?? 0,
        );
        $bloomTargets = isset($config['bloom_percentages'])
            ? $this->calculateBloomTargets($config['total_questions'], $config['bloom_percentages'])
            : [];

        $created = $this->questionGenerator->generate(
            $config['topic'],
            $this->buildSpecs($diffTargets, $qtTargets, $bloomTargets),
            $config['extra_instructions'] ?? null,
            $this->auditFields()
        );

        // return $this->persistExamSet($config, $created, $qtTargets, $bloomTargets);

        return DB::transaction(function () use ($config, $created, $qtTargets, $bloomTargets) {
            $examSet = $this->persistExamSet($config, $created, $qtTargets, $bloomTargets);

            $ids = $created->map(function ($question) use ($examSet) {
                $question->exam_set_id = $examSet->id;
                $question->save();

                return $question->id;
            })->all();

            $examSet->update(['question_ids' => $ids]);

            return $examSet;
        });
    }

    // -------------------------------------------------------------------------
    // Targets
    // -------------------------------------------------------------------------

    private function calculateTargetCounts(int $total, int $easyPct, int $mediumPct, int $hardPct): array
    {
        $easy   = (int) round($total * $easyPct / 100);
        $hard   = (int) round($total * $hardPct / 100);
        $medium = $total - $easy - $hard;

        return [
            'easy'   => max(0, $easy),
            'medium' => max(0, $medium),
            'hard'   => max(0, $hard),
        ];
    }

    private function calculateQtTargets(int $total, string $questionType, int $qt1Pct, int $qt2Pct): array
    {
        $qt1Count = (int) round($total * $qt1Pct / 100);
        $qt2Count = $total - $qt1Count;

        $map = match ($questionType) {
            'All'        => ['qt1_types' => ['mcq_4', 'mcq_2'],     'qt2_types' => ['short_question', 'long_question']],
            'objective'  => ['qt1_types' => ['mcq_4'],              'qt2_types' => ['mcq_2']],
            'subjective' => ['qt1_types' => ['short_question'],     'qt2_types' => ['long_question']],
            default      => ['qt1_types' => [$questionType],        'qt2_types' => []],   // single type
        };

        return [
            'qt1_count' => $qt1Count,
            'qt2_count' => $qt2Count,
            'qt1_types' => $map['qt1_types'],
            'qt2_types' => $map['qt2_types'],
        ];
    }

    private function calculateBloomTargets(int $total, array $percentages): array
    {
        $targets = [];
        $cumulativePercentage = 0;
        $previousCutoff = 0;

        foreach (self::BLOOM_LEVELS as $level) {
            $cumulativePercentage += $percentages[$level];
            $cutoff = (int) round($total * $cumulativePercentage / 100);
            $targets[$level] = $cutoff - $previousCutoff;
            $previousCutoff = $cutoff;
        }

        return $targets;
    }

    /**
     * One "slot" per question to write:
     * [['question_type' => 'mcq_4', 'difficulty_level' => 'easy'], ...]
     */
    private function buildSpecs(array $diffTargets, array $qtTargets, array $bloomTargets = []): array
    {
        $levels = [];
        $bloomLevels = [];

        foreach ($diffTargets as $level => $count) {
            $levels = array_merge($levels, array_fill(0, $count, $level));
        }

        foreach ($bloomTargets as $level => $count) {
            $bloomLevels = array_merge($bloomLevels, array_fill(0, $count, $level));
        }

        // Shuffle so difficulty is independent of question type (totals stay exact)
        shuffle($levels);
        if ($bloomLevels) {
            shuffle($bloomLevels);
        }

        $specs = [];

        foreach (['qt1', 'qt2'] as $key) {
            $types = $qtTargets["{$key}_types"];

            for ($n = 0; $n < $qtTargets["{$key}_count"]; $n++) {
                $specs[] = [
                    'question_type'    => $types[$n % count($types)],   // rotate when a bucket has 2 types
                    'difficulty_level' => array_shift($levels),
                    'bloom_level'      => $bloomLevels ? array_shift($bloomLevels) : null,
                ];
            }
        }

        return $specs;
    }

    // -------------------------------------------------------------------------
    // Persist
    // -------------------------------------------------------------------------

    private function auditFields(): array
    {
        return [
            'created_by'     => auth('admin')->check()   ? auth('admin')->id()   : null,
            'aca_created_by' => auth('teacher')->check() ? auth('teacher')->id() : null,
        ];
    }

    private function persistExamSet(array $config, Collection $created, array $qtTargets, array $bloomTargets = []): AcaAiExamSet
    {
        $idsFor = fn (string $level) => $created->where('difficulty_level', $level)->pluck('id')->values()->all();

        $easy   = $idsFor('easy');
        $medium = $idsFor('medium');
        $hard   = $idsFor('hard');

        return $this->createWithUniqueCode(array_merge($this->auditFields(), [
            'exam_title'       => $config['exam_title'],
            'exam_code'        => $config['exam_code'] ?? $this->generateExamCode(),
            'topic'            => $config['topic'],
            'question_type'    => $config['question_type'],
            'total_questions'  => $created->count(),
            'easy_count'       => count($easy),
            'medium_count'     => count($medium),
            'hard_count'       => count($hard),
            'remember_count'   => $bloomTargets['remember'] ?? 0,
            'understand_count' => $bloomTargets['understand'] ?? 0,
            'apply_count'      => $bloomTargets['apply'] ?? 0,
            'analyze_count'    => $bloomTargets['analyze'] ?? 0,
            'evaluate_count'   => $bloomTargets['evaluate'] ?? 0,
            'create_count'     => $bloomTargets['create'] ?? 0,
            'qt1_count'        => $created->whereIn('question_type', $qtTargets['qt1_types'])->count(),
            'qt2_count'        => $created->whereIn('question_type', $qtTargets['qt2_types'])->count(),
            'duration_minutes' => $config['duration_minutes'],
            'total_marks'      => $created->sum('marks'),
            'ai_reasoning'     => sprintf(
                'Generated %d new questions on "%s" with %s (easy %d, medium %d, hard %d).',
                $created->count(),
                $config['topic'],
                $this->model,
                count($easy),
                count($medium),
                count($hard)
            ),
            'question_ids'     => $created->pluck('id')->values()->all(),
            'custom_marks'     => null,
            'syllabus_files'   => $config['syllabus_file_metadata'] ?? null,
            'status'           => 'draft',
        ]));
    }

    private function createWithUniqueCode(array $attributes): AcaAiExamSet
    {
        $maxAttempts = 5;

        for ($attempt = 1; ; $attempt++) {
            try {
                return AcaAiExamSet::create($attributes);
            } catch (QueryException $e) {
                // 1062 = MySQL "Duplicate entry"
                $isDuplicate = ($e->errorInfo[1] ?? null) === 1062;

                if (!$isDuplicate || $attempt >= $maxAttempts) {
                    throw $e;
                }

                $attributes['exam_code'] = $this->generateExamCode();
            }
        }
    }
}
