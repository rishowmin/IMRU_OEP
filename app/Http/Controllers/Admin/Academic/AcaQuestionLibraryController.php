<?php

namespace App\Http\Controllers\Admin\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\QuestionLibraryFormRequest;
use App\Models\Academic\AcaQuestionLibrary;
use App\Models\Academic\AcaStructuredQuestion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AcaQuestionLibraryController extends Controller
{
    public function index()
    {
        $serialNo = 1;
        $questionList = AcaQuestionLibrary::with('parts')
            ->orderBy('id', 'ASC')
            ->where('deleted_at', NULL)
            ->get();

        return view('admin.academic.questionsLibrary.index', compact('serialNo', 'questionList'));
    }

    public function create()
    {
        $topicList = AcaQuestionLibrary::whereNotNull('topic')
            ->distinct()
            ->orderBy('topic')
            ->pluck('topic');

        return view('admin.academic.questionsLibrary.form', compact('topicList'));
    }

    public function store(QuestionLibraryFormRequest $request)
    {
        try {
            return DB::transaction(function () use ($request) {
                $structured = $request->question_type === 'structured_question';
                $questionData = $this->questionData($request);
                $questionData['question_figure'] = $structured
                    ? null
                    : $this->uploadFigure($request->file('question_figure'), $request->question_text);
                $questionData['created_by'] = auth()->id();

                $questionLib = AcaQuestionLibrary::create($questionData);

                if ($structured) {
                    $this->syncStructuredParts($request, $questionLib);
                }

                return redirect()
                    ->route('admin.academic.questions.library.index')
                    ->with('success', 'Question has been created successfully to library!');
            });
        } catch (\Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->with('error', 'Question could not be created. Please try again.');
        }
    }

    public function edit(AcaQuestionLibrary $questionLib)
    {
        $topicList = AcaQuestionLibrary::whereNotNull('topic')
            ->distinct()
            ->orderBy('topic')
            ->pluck('topic');

        return view('admin.academic.questionsLibrary.form', compact('questionLib', 'topicList'));
    }

    public function update(QuestionLibraryFormRequest $request, AcaQuestionLibrary $questionLib)
    {
        try {
            return DB::transaction(function () use ($request, $questionLib) {
                $structured = $request->question_type === 'structured_question';
                $questionData = $this->questionData($request);
                $questionData['question_figure'] = $this->questionFigureForUpdate(
                    $request,
                    $questionLib,
                    $structured
                );
                $questionData['updated_by'] = auth()->id();
                $questionLib->update($questionData);

                if ($structured) {
                    $this->syncStructuredParts($request, $questionLib);
                } else {
                    $this->deleteStructuredParts($questionLib);
                }

                return redirect()
                    ->route('admin.academic.questions.library.index')
                    ->with('success', 'Question has been updated successfully to library!');
            });
        } catch (\Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->with('error', 'Question update failed. Please try again.');
        }
    }

    public function destroy(AcaQuestionLibrary $questionLib)
    {
        $questionLib->delete();

        return redirect()
            ->route('admin.academic.questions.library.index')
            ->with('status', 'Question has been deleted successfully!');
    }

    private function questionData(QuestionLibraryFormRequest $request): array
    {
        $structured = $request->question_type === 'structured_question';
        $parts = collect($request->input('parts', []))->values();

        if ($structured) {
            $difficultyRanks = ['easy' => 1, 'medium' => 2, 'hard' => 3];
            $bloomRanks = [
                'remember' => 1,
                'understand' => 2,
                'apply' => 3,
                'analyze' => 4,
                'evaluate' => 5,
                'create' => 6,
            ];
            $difficulty = $parts
                ->sortByDesc(fn ($part) => $difficultyRanks[$part['difficulty_level']] ?? 0)
                ->first()['difficulty_level'] ?? 'medium';
            $bloom = $parts
                ->sortByDesc(fn ($part) => $bloomRanks[$part['bloom_level']] ?? 0)
                ->first()['bloom_level'] ?? 'remember';

            return [
                'topic' => $request->topic,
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
            'topic' => $request->topic,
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

    private function questionFigureForUpdate(
        QuestionLibraryFormRequest $request,
        AcaQuestionLibrary $questionLib,
        bool $structured
    ): ?string {
        if ($structured) {
            $this->deleteStoredFigure($questionLib->question_figure);

            return null;
        }

        if ($request->hasFile('question_figure')) {
            $this->deleteStoredFigure($questionLib->question_figure);

            return $this->uploadFigure($request->file('question_figure'), $request->question_text);
        }

        if ($request->boolean('remove_figure')) {
            $this->deleteStoredFigure($questionLib->question_figure);

            return null;
        }

        return $questionLib->question_figure;
    }

    private function syncStructuredParts(
        QuestionLibraryFormRequest $request,
        AcaQuestionLibrary $questionLib
    ): void {
        $deletedIds = array_filter($request->input('deleted_parts', []));
        if ($deletedIds) {
            $questionLib->parts()->whereIn('id', $deletedIds)->get()->each(function ($part) {
                $part->delete();
            });
        }

        foreach ($request->input('parts', []) as $index => $partData) {
            $part = !empty($partData['id'])
                ? $questionLib->parts()->whereKey($partData['id'])->first()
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
                $data['question_id'] = null;
                $data['question_library_id'] = $questionLib->id;
                $data['created_by'] = auth()->id();
                AcaStructuredQuestion::create($data);
            }
        }
    }

    private function partFigureForUpdate(
        QuestionLibraryFormRequest $request,
        int $index,
        ?AcaStructuredQuestion $part
    ): ?string {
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

    private function deleteStructuredParts(AcaQuestionLibrary $questionLib): void
    {
        $questionLib->parts()->get()->each(function ($part) {
            $part->delete();
        });
    }

    private function uploadFigure($file, ?string $slug): ?string
    {
        if (!$file) {
            return null;
        }

        $uploadPath = 'assets/storage/question_figure/library/';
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

        $filePath = 'assets/storage/question_figure/library/' . $fileName;
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }
}
