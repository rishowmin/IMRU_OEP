<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\QuestionFormRequest;
use App\Models\Academic\AcaCourse;
use App\Models\Academic\AcaExam;
use App\Models\Academic\AcaQuestion;
use App\Models\Academic\AcaStructuredQuestion;
use App\Support\StructuredQuestionSummary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TechQuestionController extends Controller
{
    public function index()
    {
        $teacherId = auth()->id();
        $serialNo = 1;
        $questionList = AcaQuestion::with('parts')
            ->orderBy('id', 'ASC')
            ->where('aca_created_by', $teacherId)
            ->where('deleted_at', NULL)
            ->get();

        return view('teacher.modules.questions.index', compact('teacherId', 'serialNo', 'questionList'));
    }

    public function create()
    {
        $teacherId = auth()->id();
        $examList = AcaExam::with('course')
            ->where(function ($query) use ($teacherId) {
                $query->where('aca_created_by', $teacherId)
                    ->orWhereHas('course', function ($courseQuery) use ($teacherId) {
                        $courseQuery->where('teacher_id', $teacherId);
                    });
            })
            ->orderBy('id', 'ASC')
            ->get();
        $courseList = AcaCourse::orderBy('id', 'ASC')->where('aca_created_by', $teacherId)->where('deleted_at', NULL)->get();
        return view('teacher.modules.questions.form', compact('teacherId', 'examList', 'courseList'));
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
                $questionData['aca_created_by'] = auth()->id();

                $question = AcaQuestion::create($questionData);

                if ($structured) {
                    $this->syncStructuredParts($request, $question);
                }

                return redirect()->route('teacher.questions.index')->with('success', 'Question has been created successfully!');
            });
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withInput()->with('error', 'Question could not be created. Please try again.');
        }
    }

    public function edit(AcaQuestion $question)
    {
        $teacherId = auth()->id();
        $examList = AcaExam::with('course')
            ->where(function ($query) use ($teacherId) {
                $query->where('aca_created_by', $teacherId)
                    ->orWhereHas('course', function ($courseQuery) use ($teacherId) {
                        $courseQuery->where('teacher_id', $teacherId);
                    });
            })
            ->orderBy('id', 'ASC')
            ->get();
        $courseList = AcaCourse::orderBy('id', 'ASC')->where('aca_created_by', $teacherId)->where('deleted_at', NULL)->get();
        return view('teacher.modules.questions.form', compact('teacherId', 'question', 'examList', 'courseList'));
    }

    public function update(QuestionFormRequest $request, AcaQuestion $question)
    {
        try {
            return DB::transaction(function () use ($request, $question) {
                $structured = $request->question_type === 'structured_question';
                $questionData = $this->questionData($request);
                $questionData['question_figure'] = $this->questionFigureForUpdate($request, $question, $structured);
                $questionData['aca_updated_by'] = auth()->id();
                $question->update($questionData);

                if ($structured) {
                    $this->syncStructuredParts($request, $question);
                } else {
                    $this->deleteStructuredParts($question);
                }

                return redirect()->route('teacher.questions.index')->with('success', 'Question has been updated successfully!');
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
            ->route('teacher.questions.index')
            ->with('status', 'Question has been deleted successfully!');
    }

    private function questionData(QuestionFormRequest $request): array
    {
        $structured = $request->question_type === 'structured_question';
        $parts = collect($request->input('parts', []))->values();

        if ($structured) {
            $summary = StructuredQuestionSummary::fromParts($parts->all());

            return [
                'exam_id' => $request->exam_id,
                'question_type' => $request->question_type,
                'question_text' => $request->input('question_text') ?? '',
                'difficulty_level' => $summary['difficulty_level'],
                'bloom_level' => $summary['bloom_level'],
                'marks' => $summary['marks'],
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
                $data['aca_updated_by'] = auth()->id();
                $part->update($data);
            } else {
                $data['question_id'] = $question->id;
                $data['aca_created_by'] = auth()->id();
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
