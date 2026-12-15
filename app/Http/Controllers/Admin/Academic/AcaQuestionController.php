<?php

namespace App\Http\Controllers\Admin\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\QuestionFormRequest;
use App\Models\Academic\AcaCourse;
use App\Models\Academic\AcaExam;
use App\Models\Academic\AcaQuestion;
use App\Models\Academic\AcaStructuredQuestion;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class AcaQuestionController extends Controller
{
    public function index()
    {
        $serialNo = 1;
        $questionList = AcaQuestion::with('parts')
            ->orderBy('id', 'ASC')
            ->where('deleted_at', NULL)
            ->get();
        return view('admin.academic.questions.index', compact('serialNo', 'questionList'));
    }

    public function create()
    {
        $examList = AcaExam::orderBy('id', 'ASC')->where('deleted_at', NULL)->get();
        $courseList = AcaCourse::orderBy('id', 'ASC')->where('deleted_at', NULL)->get();
        return view('admin.academic.questions.form', compact('examList', 'courseList'));
    }

    public function store(QuestionFormRequest $request)
    {
        try {
            return DB::transaction(function () use ($request) {
                $structured = $request->question_type === 'structured_question';
                $questionData = $this->questionData($request);
                $questionData['question_figure'] = $structured
                    ? null
                    : $this->uploadFigure($request->file('question_figure'), $request->question_text);
                $questionData['created_by'] = auth()->id();

                $question = AcaQuestion::create($questionData);

                if ($structured) {
                    $this->syncStructuredParts($request, $question);
                }

                return redirect()->route('admin.academic.questions.index')->with('success', 'Question has been created successfully!');
            });
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withInput()->with('error', 'Question could not be created. Please try again.');
        }
    }

    public function edit(AcaQuestion $question)
    {
        $examList = AcaExam::orderBy('id', 'ASC')->where('deleted_at', NULL)->get();
        $courseList = AcaCourse::orderBy('id', 'ASC')->where('deleted_at', NULL)->get();
        return view('admin.academic.questions.form', compact('question', 'examList', 'courseList'));
    }

    public function update(QuestionFormRequest $request, AcaQuestion $question)
    {
        try {
            return DB::transaction(function () use ($request, $question) {
                $structured = $request->question_type === 'structured_question';
                $questionData = $this->questionData($request);
                $questionData['question_figure'] = $this->questionFigureForUpdate($request, $question, $structured);
                $questionData['updated_by'] = auth()->id();
                $question->update($questionData);

                if ($structured) {
                    $this->syncStructuredParts($request, $question);
                } else {
                    $this->deleteStructuredParts($question);
                }

                return redirect()->route('admin.academic.questions.index')->with('success', 'Question has been updated successfully!');
            });
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withInput()->with('error', 'Question update failed. Please try again.');
        }
    }

    public function destroy(AcaQuestion $question)
    {
        $question->delete(); // Soft delete

        return redirect()
            ->route('admin.academic.questions.index')
            ->with('status', 'Question has been deleted successfully!');
    }

    private function questionData(QuestionFormRequest $request): array
    {
        $structured = $request->question_type === 'structured_question';
        $parts = collect($request->input('parts', []))->values();

        if ($structured) {
            $difficultyRanks = ['easy' => 1, 'medium' => 2, 'hard' => 3];
            $bloomRanks = ['remember' => 1, 'understand' => 2, 'apply' => 3, 'analyze' => 4, 'evaluate' => 5, 'create' => 6];
            $difficulty = $parts->sortByDesc(fn ($part) => $difficultyRanks[$part['difficulty_level']] ?? 0)->first()['difficulty_level'] ?? 'medium';
            $bloom = $parts->sortByDesc(fn ($part) => $bloomRanks[$part['bloom_level']] ?? 0)->first()['bloom_level'] ?? 'remember';

            return [
                'exam_id' => $request->exam_id,
                'question_type' => $request->question_type,
                'question_text' => $request->input('question_text') ?? '',
                'difficulty_level' => $difficulty,
                'bloom_level' => $bloom,
                'marks' => $parts->sum(fn ($part) => (float) $part['marks']),
                'evaluation_type' => 'manual',
                'option_a' => null,
                'option_b' => null,
                'option_c' => null,
                'option_d' => null,
                'correct_answer' => null,
                'question_order' => $request->question_order ?? 0,
                'is_active' => $request->boolean('is_active'),
            ];
        }

        return [
            'exam_id' => $request->exam_id,
            'question_type' => $request->question_type,
            'question_text' => $request->question_text,
            'difficulty_level' => $request->difficulty_level,
            'bloom_level' => $request->bloom_level,
            'marks' => $request->marks,
            'evaluation_type' => $request->evaluation_type,
            'option_a' => $request->option_a,
            'option_b' => $request->option_b,
            'option_c' => $request->option_c,
            'option_d' => $request->option_d,
            'correct_answer' => $request->correct_answer,
            'question_order' => $request->question_order ?? 0,
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function questionFigureForUpdate(QuestionFormRequest $request, AcaQuestion $question, bool $structured): ?string
    {
        if ($structured) {
            $this->deleteStoredFigure($question->question_figure);
            return null;
        }

        if ($request->hasFile('question_figure')) {
            $this->deleteStoredFigure($question->question_figure);
            return $this->uploadFigure($request->file('question_figure'), $request->question_text);
        }

        if ($request->boolean('remove_figure')) {
            $this->deleteStoredFigure($question->question_figure);
            return null;
        }

        return $question->question_figure;
    }

    private function syncStructuredParts(QuestionFormRequest $request, AcaQuestion $question): void
    {
        $deletedIds = array_filter($request->input('deleted_parts', []));
        if ($deletedIds) {
            $question->parts()->whereIn('id', $deletedIds)->get()->each(function ($part) {
                $part->delete();
            });
        }

        foreach ($request->input('parts', []) as $index => $partData) {
            $part = !empty($partData['id'])
                ? $question->parts()->whereKey($partData['id'])->first()
                : null;
            $figure = $this->partFigureForUpdate($request, $index, $part);
            $data = [
                'question_text' => $partData['question_text'],
                'difficulty_level' => $partData['difficulty_level'],
                'bloom_level' => $partData['bloom_level'],
                'marks' => $partData['marks'],
                'correct_answer' => $partData['correct_answer'] ?? null,
                'question_figure' => $figure,
                'part_order' => $index,
                'is_active' => true,
            ];

            if ($part) {
                $data['updated_by'] = auth()->id();
                $part->update($data);
            } else {
                $data['question_id'] = $question->id;
                $data['created_by'] = auth()->id();
                AcaStructuredQuestion::create($data);
            }
        }
    }

    private function partFigureForUpdate(QuestionFormRequest $request, int $index, ?AcaStructuredQuestion $part): ?string
    {
        if ($request->hasFile("parts.$index.question_figure")) {
            $this->deleteStoredFigure($part?->question_figure);
            return $this->uploadFigure(
                $request->file("parts.$index.question_figure"),
                $request->input("parts.$index.question_text", 'structured-part')
            );
        }

        if ($request->boolean("parts.$index.remove_figure")) {
            $this->deleteStoredFigure($part?->question_figure);
            return null;
        }

        return $part?->question_figure;
    }

    private function deleteStructuredParts(AcaQuestion $question): void
    {
        $question->parts()->get()->each(function ($part) {
            $part->delete();
        });
    }

    private function uploadFigure($file, ?string $slug): ?string
    {
        if (!$file) {
            return null;
        }

        $uploadPath = 'assets/storage/question_figure/';
        $fileName = substr(Str::slug($slug ?: 'question'), 0, 20)
            . '-' . time() . '-' . Str::random(6) . '.' . $file->getClientOriginalExtension();
        $file->move($uploadPath, $fileName);

        return $fileName;
    }

    private function deleteStoredFigure(?string $fileName): void
    {
        if (!$fileName) {
            return;
        }

        $filePath = 'assets/storage/question_figure/' . $fileName;
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }
}
