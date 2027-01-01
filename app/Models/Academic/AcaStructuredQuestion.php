<?php

namespace App\Models\Academic;

use App\Models\Academic\AcaAiQuestion;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcaStructuredQuestion extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'aca_structured_questions';

    protected $fillable = [
        'question_id',
        'question_library_id',
        'ai_question_id',
        'question_text',
        'difficulty_level',
        'bloom_level',
        'marks',
        'correct_answer',
        'question_figure',
        'part_order',
        'is_active',
        'aca_created_by',
        'aca_updated_by',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'marks' => 'decimal:2',
        'is_active' => 'boolean',
        'deleted_at' => 'datetime',
    ];

    public function question()
    {
        return $this->belongsTo(AcaQuestion::class, 'question_id');
    }

    public function questionLibrary()
    {
        return $this->belongsTo(AcaQuestionLibrary::class, 'question_library_id');
    }

    public function aiQuestion()
    {
        return $this->belongsTo(AcaAiQuestion::class, 'ai_question_id');
    }
}
