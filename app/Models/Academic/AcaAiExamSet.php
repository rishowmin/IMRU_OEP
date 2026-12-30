<?php

namespace App\Models\Academic;

use App\Models\Academic\AcaAiQuestion;
use App\Models\Academic\AcaQuestionLibrary;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcaAiExamSet extends Model
{
    use SoftDeletes;

    protected $table = 'aca_ai_exam_sets';

    protected $fillable = [
        'exam_title',
        'exam_code',
        'topic',
        'question_type',
        'total_questions',

        'qt1_count',
        'qt2_count',

        'easy_count',
        'medium_count',
        'hard_count',

        'remember_count',
        'understand_count',
        'apply_count',
        'analyze_count',
        'evaluate_count',
        'create_count',

        'duration_minutes',
        'total_marks',
        'ai_reasoning',
        'question_ids',
        'custom_marks',
        'syllabus_files',
        'randomization_seed',
        'status',
        'published_exam_id',
        'aca_created_by',
        'aca_updated_by',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'question_ids'  => 'array',
        'custom_marks'  => 'array',
        'syllabus_files' => 'array',
    ];

    // -------------------------------------------------------------------------
    // Accessors
    // -------------------------------------------------------------------------

    public function aiQuestions()
    {
        return $this->hasMany(AcaAiQuestion::class, 'exam_set_id');
    }

    public function getQuestions()
    {
        $ids = $this->question_ids ?? [];

        // Exam sets created before the new table still use the question library
        $query = $this->aiQuestions()->withTrashed()->exists()
            ? $this->aiQuestions()
            : AcaQuestionLibrary::query();

        return $query->whereIn('id', $ids)->get()->keyBy('id');
    }

    public function getQuestionsInOrder(): \Illuminate\Support\Collection
    {
        $keyed = $this->getQuestions();
        return collect($this->question_ids)->map(fn($id) => $keyed[$id] ?? null)->filter();
    }

    public function getDifficultyBreakdownAttribute(): array
    {
        $total = $this->total_questions ?: 1;
        return [
            'easy'   => ['count' => $this->easy_count,   'pct' => round($this->easy_count   / $total * 100)],
            'medium' => ['count' => $this->medium_count, 'pct' => round($this->medium_count / $total * 100)],
            'hard'   => ['count' => $this->hard_count,   'pct' => round($this->hard_count   / $total * 100)],

            'qt1'   => ['count' => $this->qt1_count,   'pct' => round($this->qt1_count   / $total * 100)],
            'qt2'   => ['count' => $this->qt2_count,   'pct' => round($this->qt2_count   / $total * 100)],
        ];
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function publishedExam()
    {
        return $this->belongsTo(AcaExam::class, 'published_exam_id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
