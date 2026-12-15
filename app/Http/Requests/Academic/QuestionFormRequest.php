<?php

namespace App\Http\Requests\Academic;

use Illuminate\Foundation\Http\FormRequest;

class QuestionFormRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        $isStructured = $this->input('question_type') === 'structured_question';
        $bloomLevelRule = $this->routeIs(
            'admin.academic.questions.store',
            'admin.academic.questions.update',
            'teacher.questions.store',
            'teacher.questions.update'
        )
            ? 'required|in:remember,understand,apply,analyze,evaluate,create'
            : 'nullable|in:remember,understand,apply,analyze,evaluate,create';

        return [
            'exam_id' => 'required|exists:aca_exams,id',
            'question_type' => 'required|string',
            'question_text' => $isStructured ? 'nullable|string' : 'required|string',
            'difficulty_level' => $isStructured ? 'nullable|string' : 'required|string',
            'bloom_level' => $isStructured ? 'nullable|string' : $bloomLevelRule,
            'marks' => $isStructured ? 'nullable|numeric|min:0.5|max:100' : 'required|numeric|min:0.5|max:100',
            'evaluation_type' => 'required|string',
            'option_a' => 'nullable|string',
            'option_b' => 'nullable|string',
            'option_c' => 'nullable|string',
            'option_d' => 'nullable|string',
            'correct_answer' => 'nullable|string',
            'question_figure' => 'nullable|image|max:2048',
            'question_order' => 'nullable|integer|min:0',
            'is_active'   => 'nullable|boolean',
            'parts' => $isStructured ? 'required|array|min:1|max:10' : 'nullable|array',
            'parts.*.id' => 'nullable|integer',
            'parts.*.question_text' => $isStructured ? 'required|string' : 'nullable|string',
            'parts.*.difficulty_level' => $isStructured ? 'required|in:easy,medium,hard' : 'nullable|in:easy,medium,hard',
            'parts.*.bloom_level' => $isStructured ? 'required|in:remember,understand,apply,analyze,evaluate,create' : 'nullable|in:remember,understand,apply,analyze,evaluate,create',
            'parts.*.marks' => $isStructured ? 'required|numeric|min:0.5|max:100' : 'nullable|numeric|min:0.5|max:100',
            'parts.*.correct_answer' => 'nullable|string',
            'parts.*.question_figure' => 'nullable|image|max:2048',
            'parts.*.existing_figure' => 'nullable|string',
            'parts.*.remove_figure' => 'nullable|boolean',
            'deleted_parts' => 'nullable|array',
            'deleted_parts.*' => 'integer',
        ];
    }

    public function messages()
    {
        return [
            'exam_id.required' => 'The exam is required.',
            'exam_id.exists' => 'The selected exam is invalid.',
            'question_type.required' => 'The question type is required.',
            'question_type.string' => 'The question type must be a string.',
            'question_text.required' => 'The question text is required.',
            'question_text.string' => 'The question text must be a string.',
            'difficulty_level.required' => 'The difficulty level is required.',
            'difficulty_level.string' => 'The difficulty level must be a string.',
            'bloom_level.required' => "Bloom's Taxonomy level is required.",
            'bloom_level.in' => "Select a valid Bloom's Taxonomy level.",
            'marks.required' => 'The marks are required.',
            'marks.numeric' => 'The marks must be a number.',
            'marks.min' => 'The marks must be at least 0.5.',
            'marks.max' => 'The marks may not be greater than 100.',
            'evaluation_type.required' => 'The evaluation type is required.',
            'evaluation_type.string' => 'The evaluation type must be a string.',
            'option_a.string' => 'Option A must be a string.',
            'option_b.string' => 'Option B must be a string.',
            'option_c.string' => 'Option C must be a string.',
            'option_d.string' => 'Option D must be a string.',
            'correct_answer.string' => 'Correct answer must be a string.',
            'question_figure.image' => 'Question figure must be an image file.',
            'question_figure.max' => 'Question figure may not be greater than 2MB.',
            'question_order.integer' => 'Question order must be an integer.',
            'question_order.min' => 'Question order must be at least 0.',
            'is_active.boolean' => 'The active status must be true or false.',
            'parts.required' => 'Add at least one part.',
            'parts.min' => 'Add at least one part.',
            'parts.max' => 'A structured question may contain up to 10 parts.',
            'parts.*.question_text.required' => 'The part question text is required.',
            'parts.*.difficulty_level.required' => 'The part difficulty level is required.',
            'parts.*.difficulty_level.in' => 'Select a valid part difficulty level.',
            'parts.*.bloom_level.required' => "The part Bloom's Taxonomy level is required.",
            'parts.*.bloom_level.in' => "Select a valid part Bloom's Taxonomy level.",
            'parts.*.marks.required' => 'The part marks are required.',
            'parts.*.marks.numeric' => 'The part marks must be a number.',
            'parts.*.marks.min' => 'The part marks must be at least 0.5.',
            'parts.*.marks.max' => 'The part marks may not be greater than 100.',
            'parts.*.question_figure.image' => 'The part figure must be an image file.',
            'parts.*.question_figure.max' => 'The part figure may not be greater than 2MB.',
        ];
    }

    protected function prepareForValidation()
    {
        $this->merge([
            'question_order'     => $this->input('question_order') !== '' ? $this->input('question_order') : null,
            'is_active' => $this->boolean('is_active'),
            'evaluation_type' => $this->input('question_type') === 'structured_question'
                ? 'manual'
                : $this->input('evaluation_type'),
        ]);
    }
}
