<?php

namespace Tests\Unit;

use App\Http\Controllers\Admin\Academic\AcaQuestionLibraryController;
use App\Http\Controllers\Admin\Academic\AcaQuestionController;
use App\Http\Requests\Academic\QuestionFormRequest;
use App\Http\Requests\Academic\QuestionLibraryFormRequest;
use App\Models\Academic\AcaQuestionLibrary;
use App\Models\Academic\AcaStructuredQuestion;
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

    private function questionRequestForRoute(string $routeName): QuestionFormRequest
    {
        $request = new QuestionFormRequest();
        $route = new Route(['POST'], '/', []);
        $route->name($routeName);
        $request->setRouteResolver(fn () => $route);

        return $request;
    }
}
