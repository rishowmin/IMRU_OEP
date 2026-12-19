<?php

namespace Tests\Unit;

use App\Http\Controllers\Admin\Academic\AcaQuestionLibraryController;
use App\Http\Controllers\Admin\Academic\AcaQuestionController;
use App\Http\Controllers\Admin\Academic\AcaExamController;
use App\Http\Requests\Academic\QuestionFormRequest;
use App\Http\Requests\Academic\QuestionLibraryFormRequest;
use App\Models\Academic\AcaCourse;
use App\Models\Academic\AcaExam;
use App\Models\Academic\AcaQuestion;
use App\Models\Academic\AcaQuestionLibrary;
use App\Models\Academic\AcaStructuredQuestion;
use App\Support\StructuredQuestionSummary;
use Illuminate\Routing\Route;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class QuestionBloomLevelValidationTest extends TestCase
{
    public function test_admin_question_create_and_edit_require_a_valid_bloom_level(): void
    {
        foreach (['admin.academic.questions.store', 'admin.academic.questions.update'] as $routeName) {
            $rules = ['bloom_level' => $this->questionRequestForRoute($routeName)->rules()['bloom_level']];

            $this->assertTrue(Validator::make([], $rules)->fails());
            $this->assertFalse(Validator::make(['bloom_level' => 'analyze'], $rules)->fails());
            $this->assertTrue(Validator::make(['bloom_level' => 'invalid'], $rules)->fails());
        }
    }

    public function test_exam_question_forms_can_omit_bloom_level(): void
    {
        $rules = ['bloom_level' => $this->questionRequestForRoute('teacher.exams.questionPaper.store')->rules()['bloom_level']];

        $this->assertFalse(Validator::make([], $rules)->fails());
    }

    public function test_teacher_question_create_and_edit_require_a_valid_bloom_level(): void
    {
        foreach (['teacher.questions.store', 'teacher.questions.update'] as $routeName) {
            $rules = ['bloom_level' => $this->questionRequestForRoute($routeName)->rules()['bloom_level']];

            $this->assertTrue(Validator::make([], $rules)->fails());
            $this->assertFalse(Validator::make(['bloom_level' => 'analyze'], $rules)->fails());
        }
    }

    public function test_question_bank_requires_a_valid_bloom_level(): void
    {
        $request = new QuestionLibraryFormRequest();
        $route = new Route(['POST'], '/', []);
        $route->name('admin.academic.questions.library.store');
        $request->setRouteResolver(fn () => $route);
        $rules = ['bloom_level' => $request->rules()['bloom_level']];

        $this->assertTrue(Validator::make([], $rules)->fails());
        $this->assertFalse(Validator::make(['bloom_level' => 'create'], $rules)->fails());
        $this->assertTrue(Validator::make(['bloom_level' => 'invalid'], $rules)->fails());
    }

    public function test_teacher_question_bank_requires_a_valid_bloom_level(): void
    {
        foreach (['teacher.questions.library.store', 'teacher.questions.library.update'] as $routeName) {
            $request = new QuestionLibraryFormRequest();
            $route = new Route(['POST'], '/', []);
            $route->name($routeName);
            $request->setRouteResolver(fn () => $route);
            $rules = ['bloom_level' => $request->rules()['bloom_level']];

            $this->assertTrue(Validator::make([], $rules)->fails());
            $this->assertFalse(Validator::make(['bloom_level' => 'apply'], $rules)->fails());
        }
    }

    public function test_structured_question_requires_valid_parts(): void
    {
        $request = $this->questionRequestForRoute('admin.academic.questions.store');
        $request->replace(['question_type' => 'structured_question']);
        $rules = Arr::only($request->rules(), [
            'question_text',
            'difficulty_level',
            'bloom_level',
            'marks',
            'parts',
            'parts.*.question_text',
            'parts.*.difficulty_level',
            'parts.*.bloom_level',
            'parts.*.marks',
        ]);

        $this->assertTrue(Validator::make([], $rules)->fails());
        $this->assertFalse(Validator::make([
            'parts' => [
                [
                    'question_text' => 'Explain the result.',
                    'difficulty_level' => 'medium',
                    'bloom_level' => 'analyze',
                    'marks' => 3,
                ],
            ],
        ], $rules)->fails());
    }

    public function test_structured_question_uses_empty_parent_instruction(): void
    {
        $request = $this->questionRequestForRoute('admin.academic.questions.store');
        $request->replace([
            'question_type' => 'structured_question',
            'question_text' => null,
            'parts' => [
                [
                    'question_text' => 'Explain the result.',
                    'difficulty_level' => 'medium',
                    'bloom_level' => 'analyze',
                    'marks' => 3,
                ],
            ],
        ]);
        $request->route()->bind($request);

        $method = new \ReflectionMethod(AcaQuestionController::class, 'questionData');
        $method->setAccessible(true);
        $data = $method->invoke(new AcaQuestionController(), $request);

        $this->assertSame('', $data['question_text']);
    }

    public function test_structured_question_library_requires_valid_parts(): void
    {
        $request = new QuestionLibraryFormRequest();
        $request->replace(['question_type' => 'structured_question']);
        $rules = Arr::only($request->rules(), [
            'question_text',
            'difficulty_level',
            'bloom_level',
            'marks',
            'parts',
            'parts.*.question_text',
            'parts.*.difficulty_level',
            'parts.*.bloom_level',
            'parts.*.marks',
        ]);

        $this->assertTrue(Validator::make([], $rules)->fails());
        $this->assertFalse(Validator::make([
            'parts' => [
                [
                    'question_text' => 'Explain the result.',
                    'difficulty_level' => 'medium',
                    'bloom_level' => 'analyze',
                    'marks' => 3,
                ],
            ],
        ], $rules)->fails());
    }

    public function test_structured_question_library_uses_empty_parent_instruction(): void
    {
        $request = new QuestionLibraryFormRequest();
        $request->replace([
            'topic' => 'General',
            'question_type' => 'structured_question',
            'question_text' => null,
            'parts' => [
                [
                    'question_text' => 'Explain the result.',
                    'difficulty_level' => 'medium',
                    'bloom_level' => 'analyze',
                    'marks' => 3,
                ],
            ],
        ]);

        $method = new \ReflectionMethod(AcaQuestionLibraryController::class, 'questionData');
        $method->setAccessible(true);
        $data = $method->invoke(new AcaQuestionLibraryController(), $request);

        $this->assertSame('', $data['question_text']);
    }

    public function test_structured_question_library_part_explicitly_clears_question_id(): void
    {
        $request = new QuestionLibraryFormRequest();
        $request->replace([
            'topic' => 'General',
            'question_type' => 'structured_question',
            'parts' => [
                [
                    'question_text' => 'Explain the result.',
                    'difficulty_level' => 'medium',
                    'bloom_level' => 'analyze',
                    'marks' => 3,
                ],
            ],
        ]);

        DB::beginTransaction();
        try {
            $questionLib = AcaQuestionLibrary::create([
                'topic' => 'General',
                'question_type' => 'structured_question',
                'difficulty_level' => 'medium',
                'bloom_level' => 'analyze',
                'marks' => 3,
                'question_text' => '',
                'evaluation_type' => 'manual',
                'question_order' => 0,
                'is_active' => true,
            ]);

            $method = new \ReflectionMethod(AcaQuestionLibraryController::class, 'syncStructuredParts');
            $method->setAccessible(true);
            $method->invoke(new AcaQuestionLibraryController(), $request, $questionLib);

            $part = AcaStructuredQuestion::where('question_library_id', $questionLib->id)->first();
            $this->assertNotNull($part);
            $this->assertNull($part->question_id);
        } finally {
            DB::rollBack();
        }
    }

    public function test_question_marks_accept_half_values(): void
    {
        $questionRules = $this->questionRequestForRoute('admin.academic.questions.store')->rules();
        $libraryRules = (new QuestionLibraryFormRequest())->rules();

        $this->assertFalse(Validator::make(['marks' => 0.5], [
            'marks' => $questionRules['marks'],
        ])->fails());
        $this->assertFalse(Validator::make(['marks' => 1.4], [
            'marks' => $questionRules['marks'],
        ])->fails());
        $this->assertFalse(Validator::make(['marks' => 0.5], [
            'marks' => $libraryRules['marks'],
        ])->fails());
        $this->assertFalse(Validator::make(['marks' => 1.4], [
            'marks' => $libraryRules['marks'],
        ])->fails());
    }

    public function test_exam_structured_questions_save_parts_and_soft_delete_removed_parts(): void
    {
        $request = $this->questionRequestForRoute('admin.academic.exams.questionPaper.store');
        $request->replace([
            'question_type' => 'structured_question',
            'question_text' => null,
            'question_order' => 2,
            'is_active' => true,
            'parts' => [
                [
                    'question_text' => 'Part one',
                    'difficulty_level' => 'medium',
                    'bloom_level' => 'analyze',
                    'marks' => 1.5,
                ],
                [
                    'question_text' => 'Part two',
                    'difficulty_level' => 'hard',
                    'bloom_level' => 'create',
                    'marks' => 2,
                ],
            ],
        ]);

        $dataMethod = new \ReflectionMethod(AcaExamController::class, 'examQuestionData');
        $dataMethod->setAccessible(true);
        $questionData = $dataMethod->invoke(new AcaExamController(), $request);

        $this->assertSame('', $questionData['question_text']);
        $this->assertSame(3.5, $questionData['marks']);
        $this->assertSame('hard', $questionData['difficulty_level']);
        $this->assertSame('create', $questionData['bloom_level']);
        $this->assertSame('manual', $questionData['evaluation_type']);

        DB::beginTransaction();
        try {
            $course = AcaCourse::create(['course_title' => 'Structured exam test']);
            $exam = AcaExam::create(['course_id' => $course->id, 'exam_title' => 'Structured exam test']);
            $question = $exam->questions()->create(array_merge($questionData, [
                'question_figure' => null,
                'created_by' => null,
            ]));

            $syncMethod = new \ReflectionMethod(AcaExamController::class, 'syncExamStructuredParts');
            $syncMethod->setAccessible(true);
            $syncMethod->invoke(new AcaExamController(), $request, $question);

            $parts = $question->parts()->orderBy('part_order')->get();
            $this->assertCount(2, $parts);
            $this->assertSame('Part one', $parts[0]->question_text);
            $this->assertSame('Part two', $parts[1]->question_text);

            $request->replace([
                'deleted_parts' => [$parts[0]->id],
                'parts' => [
                    [
                        'id' => $parts[1]->id,
                        'question_text' => 'Updated part two',
                        'difficulty_level' => 'hard',
                        'bloom_level' => 'create',
                        'marks' => 2,
                    ],
                ],
            ]);
            $syncMethod->invoke(new AcaExamController(), $request, $question);

            $this->assertTrue(AcaStructuredQuestion::withTrashed()->findOrFail($parts[0]->id)->trashed());
            $this->assertSame('Updated part two', $question->parts()->firstOrFail()->question_text);
        } finally {
            DB::rollBack();
        }
    }

    public function test_exam_question_update_persists_structured_question_data(): void
    {
        DB::beginTransaction();
        try {
            $course = AcaCourse::create(['course_title' => 'Structured update test']);
            $exam = AcaExam::create(['course_id' => $course->id, 'exam_title' => 'Structured update test']);
            $question = $exam->questions()->create([
                'question_type' => 'short_question',
                'question_text' => 'Before update',
                'difficulty_level' => 'easy',
                'bloom_level' => 'remember',
                'marks' => 1,
                'evaluation_type' => 'manual',
                'is_active' => true,
            ]);

            $request = $this->questionRequestForRoute('admin.academic.exams.questionPaper.update');
            $request->replace([
                'exam_id' => $exam->id,
                'question_type' => 'structured_question',
                'question_text' => 'Updated shared instruction',
                'question_order' => 3,
                'evaluation_type' => 'manual',
                'is_active' => true,
                'parts' => [
                    [
                        'question_text' => 'Updated part',
                        'difficulty_level' => 'hard',
                        'bloom_level' => 'analyze',
                        'marks' => 1.5,
                    ],
                ],
            ]);

            (new AcaExamController())->updateQuestion($request, $exam, $question);

            $question->refresh();
            $this->assertSame('structured_question', $question->question_type);
            $this->assertSame('Updated shared instruction', $question->question_text);
            $this->assertSame('1.50', $question->marks);
            $this->assertSame('manual', $question->evaluation_type);
            $this->assertSame('Updated part', $question->parts()->firstOrFail()->question_text);
            $this->assertSame(1.5, (float) $exam->fresh()->total_marks);
        } finally {
            DB::rollBack();
        }
    }

    public function test_structured_parent_summary_uses_highest_levels_and_total_marks(): void
    {
        $summary = StructuredQuestionSummary::fromParts([
            [
                'difficulty_level' => 'easy',
                'bloom_level' => 'remember',
                'marks' => 0.5,
            ],
            [
                'difficulty_level' => 'medium',
                'bloom_level' => 'evaluate',
                'marks' => 1.4,
            ],
            [
                'difficulty_level' => 'hard',
                'bloom_level' => 'understand',
                'marks' => 2,
            ],
        ]);

        $this->assertSame('hard', $summary['difficulty_level']);
        $this->assertSame('evaluate', $summary['bloom_level']);
        $this->assertSame(3.9, $summary['marks']);
    }

    public function test_admin_question_and_library_preserve_filled_or_empty_structured_instruction(): void
    {
        foreach (['filled' => 'Shared instruction', 'empty' => null] as $instruction) {
            $request = $this->questionRequestForRoute('admin.academic.questions.store');
            $request->replace([
                'question_type' => 'structured_question',
                'exam_id' => 1,
                'question_text' => $instruction,
                'parts' => [
                    [
                        'question_text' => 'Part',
                        'difficulty_level' => 'hard',
                        'bloom_level' => 'create',
                        'marks' => 2.5,
                    ],
                ],
            ]);
            $request->route()->bind($request);

            $method = new \ReflectionMethod(AcaQuestionController::class, 'questionData');
            $method->setAccessible(true);
            $questionData = $method->invoke(new AcaQuestionController(), $request);

            $this->assertSame($instruction ?? '', $questionData['question_text']);
            $this->assertSame('hard', $questionData['difficulty_level']);
            $this->assertSame('create', $questionData['bloom_level']);
            $this->assertSame(2.5, $questionData['marks']);

            $libraryRequest = new QuestionLibraryFormRequest();
            $libraryRequest->replace([
                'topic' => 'General',
                'question_type' => 'structured_question',
                'question_text' => $instruction,
                'parts' => [
                    [
                        'question_text' => 'Part',
                        'difficulty_level' => 'hard',
                        'bloom_level' => 'create',
                        'marks' => 2.5,
                    ],
                ],
            ]);

            $libraryMethod = new \ReflectionMethod(AcaQuestionLibraryController::class, 'questionData');
            $libraryMethod->setAccessible(true);
            $libraryData = $libraryMethod->invoke(new AcaQuestionLibraryController(), $libraryRequest);

            $this->assertSame($instruction ?? '', $libraryData['question_text']);
            $this->assertSame('hard', $libraryData['difficulty_level']);
            $this->assertSame('create', $libraryData['bloom_level']);
            $this->assertSame(2.5, $libraryData['marks']);
        }
    }

    private function questionRequestForRoute(string $routeName): QuestionFormRequest
    {
        $request = new QuestionFormRequest();
        $route = new Route(['POST'], '/', []);
        $route->name($routeName);
        $request->setRouteResolver(fn () => $route);

        return $request;
    }
}
