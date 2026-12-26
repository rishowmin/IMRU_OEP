<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\ExamFormRequest;
use App\Http\Requests\Academic\QuestionFormRequest;
use App\Models\Academic\AcaCourse;
use App\Models\Academic\AcaExam;
use App\Models\Academic\AcaExamRule;
use App\Models\Academic\AcaExamRuleMap;
use App\Models\Academic\AcaQuestion;
use App\Models\Academic\AcaQuestionLibrary;
use App\Models\Academic\AcaStructuredQuestion;
use App\Support\StructuredQuestionSummary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TechExamController extends Controller
{
    public function index()
    {
        $serialNo = 1;
        $teacherId = auth()->id();
        $examList = AcaExam::with('course')
            ->where(function ($query) use ($teacherId) {
                $query->where('aca_created_by', $teacherId)
                    ->orWhereHas('course', function ($courseQuery) use ($teacherId) {
                        $courseQuery->where('teacher_id', $teacherId);
                    });
            })
            ->orderBy('id', 'ASC')
            ->where('deleted_at', NULL)
            ->get();

        return view('teacher.modules.exams.index', compact('serialNo', 'examList'));
    }

    public function create()
    {
        $teacherId = auth()->id();
        $courseList = AcaCourse::orderBy('id', 'ASC')->where('teacher_id', $teacherId)->where('deleted_at', NULL)->get();
        return view('teacher.modules.exams.form', compact('teacherId', 'courseList'));
    }

    public function store(ExamFormRequest $request)
    {
        try {
            AcaExam::create([
                'course_id' => $request->course_id,
                'exam_title' => $request->exam_title,
                'exam_code' => $request->exam_code,
                'exam_type' => $request->exam_type,
                'exam_status' => $request->exam_status,
                'semester' => $request->semester,
                'exam_date' => $request->exam_date,
                'start_time' => $request->start_time,
                'end_time' => $request->end_time,
                'exam_duration_min' => $request->exam_duration_min,
                'total_marks' => $request->total_marks,
                'passing_marks' => $request->passing_marks,
                'total_questions' => $request->total_questions,
                'comments' => $request->comments,
                'is_active'  => $request->boolean('is_active'),
                'aca_created_by' => auth()->id(),
            ]);

            return redirect()->route('teacher.exams.index')->with('success', 'Exam has been created successfully!');
        } catch (\Throwable $exception) {
            return back()->withInput()->with('error', 'Exam could not be created. Please try again.');
        }
    }

    public function edit(AcaExam $exam)
    {
        $teacherId = auth()->id();
        $courseList = AcaCourse::orderBy('id', 'ASC')->where('teacher_id', $teacherId)->where('deleted_at', NULL)->get();
        return view('teacher.modules.exams.form', compact('exam', 'teacherId', 'courseList'));
    }

    public function update(ExamFormRequest $request, AcaExam $exam)
    {
        try {
            $exam->update([
                'course_id' => $request->course_id,
                'exam_title' => $request->exam_title,
                'exam_code' => $request->exam_code,
                'exam_type' => $request->exam_type,
                'exam_status' => $request->exam_status,
                'semester' => $request->semester,
                'exam_date' => $request->exam_date,
                'start_time' => $request->start_time,
                'end_time' => $request->end_time,
                'exam_duration_min' => $request->exam_duration_min,
                'total_marks' => $request->total_marks,
                'passing_marks' => $request->passing_marks,
                'total_questions' => $request->total_questions,
                'comments' => $request->comments,
                'is_active'  => $request->boolean('is_active'),
                'aca_updated_by' => auth()->id(),
            ]);

            return redirect()->route('teacher.exams.index')->with('success', 'Exam has been updated successfully!');
        } catch (\Throwable $exception) {
            return back()->withInput()->with('error', 'Exam update failed. Please try again.');
        }
    }

    public function destroy(AcaExam $exam)
    {
        $exam->delete(); // Soft delete

        return redirect()
            ->route('teacher.exams.index')
            ->with('status', 'Exam has been deleted successfully!');
    }

    public function examSettings(AcaExam $exam)
    {
        $allRules = AcaExamRule::whereNull('deleted_at')
            ->orderBy('type')
            ->orderBy('order')
            ->get()
            ->groupBy('type');

        $mappedRuleIds = AcaExamRuleMap::where('exam_id', $exam->id)
            ->where('is_active', true)
            ->pluck('rule_id')
            ->toArray();

        return view('teacher.modules.exams.exam_settings', compact('exam', 'allRules', 'mappedRuleIds'));
    }

    public function updateExamSettings(Request $request, AcaExam $exam)
    {
        $selectedRuleIds = $request->input('rules', []);

        // Get all existing maps for this exam
        $existingMaps = AcaExamRuleMap::where('exam_id', $exam->id)->get();

        foreach ($existingMaps as $map) {
            if (in_array($map->rule_id, $selectedRuleIds)) {
                // Rule is checked — ensure active
                $map->update(['is_active' => true]);
            } else {
                // Rule is unchecked — set inactive
                $map->update(['is_active' => false]);
            }
        }

        // Create new maps for newly checked rules
        $existingRuleIds = $existingMaps->pluck('rule_id')->toArray();
        foreach ($selectedRuleIds as $ruleId) {
            if (!in_array($ruleId, $existingRuleIds)) {
                AcaExamRuleMap::create([
                    'exam_id'    => $exam->id,
                    'rule_id'    => $ruleId,
                    'is_active'  => true,
                    'order'      => 0,
                ]);
            }
        }

        return redirect()->back()->with('success', 'Exam settings updated successfully.');
    }

    public function questionPaper(AcaExam $exam)
    {
        $serialNo = 1;
        $exam->load('questions.parts');
        $questionLibrary = AcaQuestionLibrary::with('parts')
            ->where('is_active', true)
            ->orderBy('topic')
            ->orderBy('id')
            ->get()
            ->groupBy('topic');

        return view('teacher.modules.exams.question_paper', compact('exam', 'questionLibrary', 'serialNo'));
    }

    public function previewQuestionPaper(Request $request, AcaExam $exam)
    {
        $validated = $request->validate([
            'selected_questions'   => ['required', 'array', 'min:1'],
            'selected_questions.*' => ['integer', 'distinct'],
        ]);

        $exam->load(['course', 'questions' => function ($query) use ($validated) {
            $query->whereIn('aca_questions.id', $validated['selected_questions'])
                ->whereNull('aca_questions.deleted_at')
                ->orderBy('question_order')
                ->orderBy('id')
                ->with('parts');
        }]);

        if ($exam->questions->isEmpty()) {
            abort(404, 'No selected questions were found for this exam.');
        }

        return view('teacher.modules.exams.printPdf.questionPaperPdf', [
            'exam' => $exam,
            'questions' => $exam->questions,
        ]);
    }

    public function storeQuestion(QuestionFormRequest $request, AcaExam $exam)
    {
        try {
            return DB::transaction(function () use ($request, $exam) {
                $structured = $request->question_type === 'structured_question';
                $questionData = $this->examQuestionData($request);
                $questionData['question_figure'] = $structured
                    ? null
                    : $this->uploadQuestionFigure($request->file('question_figure'), $request->question_text);
                $questionData['aca_created_by'] = auth()->id();

                $questionData['question_order'] = (int) $exam->questions()->reorder()->max('question_order') + 1;

                $question = $exam->questions()->create($questionData);
                if ($structured) {
                    $this->syncExamStructuredParts($request, $question);
                }

                $this->updateExamQuestionTotals($exam);

                return redirect()->route('teacher.exams.questionPaper', $exam->id)
                    ->with('success', 'Question added successfully.');
            });

        } catch (\Throwable $exception) {
            report($exception);
            return back()->withInput()
                ->with('error', 'Question could not be created. Please try again.');
        }
    }

    public function storeFromLibrary(Request $request, AcaExam $exam)
    {
        $request->validate([
            'library_question_ids'   => ['required', 'array', 'min:1'],
            'library_question_ids.*' => ['integer', 'exists:aca_question_libraries,id'],
        ]);

        try {
            $added = 0;
            $skipped = 0;

            DB::transaction(function () use ($request, $exam, &$added, &$skipped) {
                $libraries = AcaQuestionLibrary::with('parts')
                    ->whereIn('id', $request->library_question_ids)
                    ->where('is_active', true)
                    ->get();

                $nextOrder = (int) $exam->questions()->reorder()->max('question_order');

                foreach ($libraries as $lib) {
                    $structured = $lib->question_type === 'structured_question';
                    $text = (string) $lib->question_text;

                    // Structured questions can have blank text, so only dedupe when there is text
                    if ($text !== '' && $exam->questions()->where('question_text', $text)->exists()) {
                        $skipped++;
                        continue;
                    }

                    // A structured question without parts would be added with 0 marks
                    if ($structured && $lib->parts->isEmpty()) {
                        $skipped++;
                        continue;
                    }

                    if ($structured) {
                        $summary = StructuredQuestionSummary::fromParts(
                            $lib->parts->map->only(['question_text', 'marks', 'difficulty_level', 'bloom_level', 'correct_answer'])->all()
                        );

                        $data = [
                            'difficulty_level' => $summary['difficulty_level'],
                            'bloom_level'      => $summary['bloom_level'],
                            'marks'            => $summary['marks'],
                            'evaluation_type'  => 'manual',
                            'option_a' => null, 'option_b' => null, 'option_c' => null, 'option_d' => null,
                            'correct_answer'   => null,
                            'question_figure'  => null, // same as storeQuestion(): the parent has no figure
                        ];
                    } else {
                        $data = [
                            'difficulty_level' => $lib->difficulty_level ?? 'medium',
                            'bloom_level'      => $lib->bloom_level,
                            'marks'            => $lib->marks ?? 1,
                            'evaluation_type'  => $lib->correct_answer ? 'automatic' : 'manual',
                            'option_a'         => $lib->option_a,
                            'option_b'         => $lib->option_b,
                            'option_c'         => $lib->option_c,
                            'option_d'         => $lib->option_d,
                            'correct_answer'   => $lib->correct_answer,
                            'question_figure'  => $this->copyLibraryFigure(
                                $lib->question_figure,
                                'assets/storage/question_figure/library',
                                'assets/storage/question_figure',
                                $text
                            ),
                        ];
                    }

                    $question = AcaQuestion::create($data + [
                        'exam_id'        => $exam->id,
                        'question_type'  => $lib->question_type,
                        'question_text'  => $text,
                        'question_order' => ++$nextOrder,
                        'is_active'      => true,
                        'aca_created_by'     => auth()->id(),
                    ]);

                    if ($structured) {
                        foreach ($lib->parts as $index => $part) {
                            AcaStructuredQuestion::create([
                                'question_id'      => $question->id,
                                'question_text'    => $part->question_text,
                                'difficulty_level' => $part->difficulty_level,
                                'bloom_level'      => $part->bloom_level,
                                'marks'            => $part->marks,
                                'correct_answer'   => $part->correct_answer,
                                // Exam part figures live in assets/storage/question_figure
                                'question_figure'  => $this->copyLibraryFigure(
                                    $part->question_figure,
                                    'assets/storage/question_figure/library',
                                    'assets/storage/question_figure',
                                    $part->question_text
                                ),
                                'part_order'       => $index,
                                'is_active'        => true,
                                'aca_created_by'       => auth()->id(),
                            ]);
                        }
                    }

                    $added++;
                }

                $this->updateExamQuestionTotals($exam);
            });

            $message = "$added question(s) added from library successfully.";
            if ($skipped) {
                $message .= " $skipped skipped (already in this exam or structured with no parts).";
            }

            return redirect()->route('teacher.exams.questionPaper', $exam->id)
                ->with('success', $message);

        } catch (\Throwable $exception) {
            report($exception);
            return back()->with('error', 'Questions could not be added. Please try again.');
        }
    }

    private function copyLibraryFigure(?string $fileName, string $sourceDir, string $destDir, ?string $text): ?string
    {
        if (!$fileName) {
            return null;
        }

        $source = public_path($sourceDir . '/' . $fileName);
        if (!file_exists($source)) {
            return null;
        }

        $newName = substr(Str::slug(Str::limit($text ?: 'question', 20)) ?: 'question', 0, 20)
            . '-' . time() . '-' . Str::random(6)
            . '.' . pathinfo($fileName, PATHINFO_EXTENSION);

        copy($source, public_path($destDir . '/' . $newName));

        return $newName;
    }

    public function updateQuestion(QuestionFormRequest $request, AcaExam $exam, AcaQuestion $question)
    {
        try {
            return DB::transaction(function () use ($request, $exam, $question) {
                $structured = $request->question_type === 'structured_question';
                $questionData = $this->examQuestionData($request);
                $questionData['question_figure'] = $this->examQuestionFigureForUpdate($request, $question, $structured);
                $questionData['aca_updated_by'] = auth()->id();
                $question->update($questionData);

                if ($structured) {
                    $this->syncExamStructuredParts($request, $question);
                } else {
                    $question->parts()->get()->each(function ($part) {
                        $part->delete();
                    });
                }

                $this->updateExamQuestionTotals($exam);

                return redirect()->route('teacher.exams.questionPaper', $exam->id)
                    ->with('success', 'Question updated successfully.');
            });

        } catch (\Throwable $exception) {
            report($exception);
            return back()->withInput()
                ->with('error', 'Question could not be updated. Please try again.');
        }
    }

    private function examQuestionData(QuestionFormRequest $request): array
    {
        if ($request->question_type === 'structured_question') {
            $parts = collect($request->input('parts', []))->values();
            $summary = StructuredQuestionSummary::fromParts($parts->all());

            return [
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
                'question_order' => $request->input('question_order') ?? 0,
                'is_active' => $request->boolean('is_active'),
            ];
        }

        return [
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
            'question_order' => $request->input('question_order') ?? 0,
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function examQuestionFigureForUpdate(QuestionFormRequest $request, AcaQuestion $question, bool $structured): ?string {
        if ($structured) {
            return null;
        }

        if ($request->hasFile('question_figure')) {
            $this->deleteQuestionFigure($question->question_figure);
            return $this->uploadQuestionFigure($request->file('question_figure'), $request->question_text);
        }

        if ($request->boolean('remove_figure')) {
            $this->deleteQuestionFigure($question->question_figure);
            return null;
        }

        return $question->question_figure;
    }

    private function syncExamStructuredParts(QuestionFormRequest $request, AcaQuestion $question): void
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
            $figure = $this->examPartFigureForUpdate($request, $index, $part);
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

    private function examPartFigureForUpdate(QuestionFormRequest $request, int $index, ?AcaStructuredQuestion $part): ?string {
        if ($request->hasFile("parts.$index.question_figure")) {
            $this->deleteStructuredQuestionFigure($part?->question_figure);
            return $this->uploadStructuredQuestionFigure(
                $request->file("parts.$index.question_figure"),
                $request->input("parts.$index.question_text", 'structured-part')
            );
        }

        if ($request->boolean("parts.$index.remove_figure")) {
            $this->deleteStructuredQuestionFigure($part?->question_figure);
            return null;
        }

        return $part?->question_figure;
    }

    private function uploadQuestionFigure($file, ?string $questionText): ?string
    {
        if (!$file) {
            return null;
        }

        $fileName = substr(Str::slug($questionText ?: 'question'), 0, 20)
            . '-' . time() . '-' . Str::random(6) . '.' . $file->getClientOriginalExtension();
        $file->move('assets/storage/question_figure/', $fileName);

        return $fileName;
    }

    private function uploadStructuredQuestionFigure($file, ?string $questionText): ?string
    {
        if (!$file) {
            return null;
        }

        $fileName = substr(Str::slug($questionText ?: 'structured-part'), 0, 20)
            . '-' . time() . '-' . Str::random(6) . '.' . $file->getClientOriginalExtension();
        $file->move('assets/storage/question_figure/', $fileName);

        return $fileName;
    }

    private function deleteQuestionFigure(?string $fileName): void
    {
        if ($fileName && file_exists('assets/storage/question_figure/' . $fileName)) {
            unlink('assets/storage/question_figure/' . $fileName);
        }
    }

    private function deleteStructuredQuestionFigure(?string $fileName): void
    {
        if ($fileName && file_exists('assets/storage/question_figure/' . $fileName)) {
            unlink('assets/storage/question_figure/' . $fileName);
        }
    }

    private function updateExamQuestionTotals(AcaExam $exam): void
    {
        $exam->update([
            'total_questions' => $exam->questions()->count(),
            'total_marks' => $exam->questions()->sum('marks'),
            'passing_marks' => $exam->questions()->sum('marks') * 0.4,
        ]);
    }

    public function destroyQuestion(AcaExam $exam, AcaQuestion $question)
    {
        $question->delete(); // Soft delete

        return redirect()
            ->route('teacher.exams.questionPaper', $exam->id)
            ->with('status', 'Question has been deleted successfully!');
    }

    public function reorderQuestions(Request $request, AcaExam $exam)
    {
        $validated = $request->validate([
            'order'   => ['required', 'array'],
            'order.*' => ['integer', 'distinct'],
        ]);

        $ids = array_map('intval', $validated['order']);
        $existing = $exam->questions()->pluck('id')->all();

        // The list must contain exactly this exam's questions
        if (count($ids) !== count($existing) || array_diff($ids, $existing)) {
            return response()->json(['message' => 'Question list has changed. Please reload.'], 422);
        }

        DB::transaction(function () use ($ids, $exam) {
            foreach ($ids as $index => $id) {
                AcaQuestion::where('exam_id', $exam->id)->whereKey($id)->update([
                    'question_order' => $index + 1,
                    'aca_updated_by'     => auth()->id(),
                ]);
            }
        });

        return response()->json(['message' => 'Order saved.']);
    }
}
