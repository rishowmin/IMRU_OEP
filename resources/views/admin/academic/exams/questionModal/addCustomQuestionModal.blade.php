@php
    // The modal is included after the exam question loop, so don't inherit its last question.
    $question = null;

    $difficultyColors = ['easy' => 'success', 'medium' => 'warning', 'hard' => 'danger'];

    $questionTypes = [
        'mcq_4'               => ['label' => 'MCQ (4 options)',     'desc' => 'Pick one of four',               'icon' => 'bi-ui-radios-grid'],
        'mcq_2'               => ['label' => 'MCQ (2 options)',     'desc' => 'Pick one of two',                'icon' => 'bi-ui-radios'],
        'short_question'      => ['label' => 'Short Question',      'desc' => 'A brief written answer',         'icon' => 'bi-text-left'],
        'long_question'       => ['label' => 'Long Question',       'desc' => 'An extended written answer',     'icon' => 'bi-justify-left'],
        'structured_question' => ['label' => 'Structured Question', 'desc' => 'Multi parts, each with its own marks',  'icon' => 'bi-list-ol'],
    ];
    $currentType       = old('question_type', $question->question_type ?? 'mcq_4');
    $currentEval       = old('evaluation_type', $question->evaluation_type ?? 'automatic');
    $currentDifficulty = old('difficulty_level', $question->difficulty_level ?? 'easy');
    $currentBloom      = old('bloom_level', $question->bloom_level ?? 'remember');
    $currentMarks      = old('marks', $question->marks ?? 1);
    // An unticked switch is not submitted, so check for old input first
    $isActive          = session()->hasOldInput() ? old('is_active') : (isset($question) ? $question->is_active : 1);
    $removeFigure      = old('remove_figure') == 1;

    $figureBase        = asset('assets/storage/question_figure');
    $figureFile        = isset($question) ? ($question->question_figure ?? '') : '';

    // Keep validation input, but don't inherit the last question from the parent view loop.
    $initialParts = old('parts');
    if (!is_array($initialParts)) {
        $initialParts = [];
    }
    $deletedPartIds = old('deleted_parts', []);
    if (!is_array($deletedPartIds)) {
        $deletedPartIds = [];
    }

    $blankPart = [
        'id' => '', 'question_text' => '', 'marks' => 1, 'difficulty_level' => 'medium',
        'bloom_level' => 'remember', 'correct_answer' => '', 'existing_figure' => '', 'remove_figure' => 0,
    ];

    // Always render at least one part. The last item is the blank template the script copies.
    $renderParts = collect($initialParts)->map(fn ($p) => array_merge($blankPart, $p))->values()->all();
    if (count($renderParts) === 0) {
        $renderParts = [$blankPart];
    }
    $partItems = array_merge($renderParts, [array_merge($blankPart, ['__tpl' => true])]);

    $correctOption = old('correct_option');
    if (!$correctOption && isset($question) && $question->correct_answer !== null) {
        foreach (['a', 'b', 'c', 'd'] as $k) {
            if ($question->correct_answer === $question->{'option_' . $k}) {
                $correctOption = $k;
                break;
            }
        }
    }
@endphp

<div class="modal fade" id="addCustomQuestionModal" tabindex="-1" aria-hidden="true" data-figure-base="{{ $figureBase }}">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">

        <form method="POST" action="{{ route('admin.academic.exams.questionPaper.store', $exam->id) }}" enctype="multipart/form-data" id="customQuestionFormEl">
            @csrf

            <div class="modal-content">

                <div class="modal-header bg-theme text-white">
                    <h5 class="modal-title" id="modalTitle">
                        <i class="bi bi-file-earmark-plus me-1"></i>Add Custom Question
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">

                        {{-- ───────────── Settings ───────────── --}}
                        <div class="col-lg-4">
                            <div class="card mb-0">
                                <div class="card-header">
                                    <div class="d-flex align-item-center justify-content-between">
                                        <h6 class="card-title p-0 m-0">
                                            <i class="bi bi-sliders me-1"></i>
                                            Question Setup
                                        </h6>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" {{ $isActive ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                </div>

                                <div class="card-body p-0">

                                    <input type="hidden" name="_method" id="formMethod" value="POST">
                                    <input type="hidden" name="exam_id" value="{{ $exam->id }}">
                                    <input type="hidden" name="question_id" id="question_id" value="">

                                    {{-- Question type --}}
                                    <div class="setup-section">
                                        <div class="setup-title"><i class="bi bi-ui-checks-grid"></i> Question Type</div>

                                        <div class="type-list" role="radiogroup" aria-label="Question type">
                                            @foreach($questionTypes as $value => $type)
                                            <div class="type-wide">
                                                <input type="radio" class="btn-check" name="question_type" id="type-{{ $value }}" value="{{ $value }}" autocomplete="off" {{ $currentType === $value ? 'checked' : '' }}>
                                                <label class="type-option" for="type-{{ $value }}">
                                                    <span class="type-icon"><i class="bi {{ $type['icon'] }}"></i></span>
                                                    <span>
                                                        <span class="type-name d-block">{{ $type['label'] }}</span>
                                                        <span class="type-desc d-block">{{ $type['desc'] }}</span>
                                                    </span>
                                                </label>
                                            </div>
                                            @endforeach
                                        </div>
                                        @error('question_type')
                                        <div class="invalid-feedback d-block"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>
                                        @enderror
                                    </div>

                                    {{-- Evaluation --}}
                                    <div class="setup-section">
                                        <div class="setup-title"><i class="bi bi-check2-circle"></i> Evaluation</div>

                                        <div id="eval_wrap">
                                            <div class="btn-group btn-group-sm w-100" role="group" aria-label="Evaluation type">
                                                <input type="radio" class="btn-check" name="evaluation_type" id="eval-automatic" value="automatic" autocomplete="off" {{ $currentEval === 'automatic' ? 'checked' : '' }}>
                                                <label class="btn btn-outline-secondary" for="eval-automatic"><i class="bi bi-lightning-charge"></i> Automatic</label>
                                                <input type="radio" class="btn-check" name="evaluation_type" id="eval-manual" value="manual" autocomplete="off" {{ $currentEval === 'manual' ? 'checked' : '' }}>
                                                <label class="btn btn-outline-secondary" for="eval-manual"><i class="bi bi-person-check"></i> Manual</label>
                                            </div>
                                            <div class="form-text small">Automatic marks answers against the correct option or answer. Manual sends them to a teacher for review.</div>
                                        </div>

                                        <div id="eval_note" class="small text-muted" style="display:none">
                                            <i class="bi bi-person-check"></i> Structured questions are always reviewed by a teacher.
                                        </div>

                                        @error('evaluation_type')
                                        <div class="invalid-feedback d-block"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>
                                        @enderror
                                    </div>

                                    {{-- Question Order --}}
                                    <div class="setup-section">
                                        <div class="setup-title"><i class="bi bi-hash"></i> Question Order</div>

                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">#</span>
                                            <input type="number" class="form-control" id="question_order" name="question_order" placeholder="Position in the paper" value="{{ old('question_order', $question->question_order ?? '') }}">
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>

                        {{-- ───────────── Builder ───────────── --}}
                        <div class="col-lg-8">
                            <div class="card mb-0">
                                <div class="card-header d-flex align-items-center justify-content-between">
                                    <h6 class="card-title p-0 m-0">
                                        <i class="bi bi-pencil-square me-1"></i>
                                        {{ isset($question) ? 'Edit' : 'Create' }} Question
                                    </h6>
                                    <span class="type-badge" id="typeBadge"><i class="bi {{ $questionTypes[$currentType]['icon'] ?? 'bi-ui-radios-grid' }}"></i> <span>{{ $questionTypes[$currentType]['label'] ?? '' }}</span></span>
                                </div>

                                <div class="card-body pt-3">

                                    {{-- Only the panel for the chosen type is put on the page; the script moves it in from its template --}}
                                    <div id="panelHost"></div>

                                    <template id="tpl-objective">
                                        <div>@include('admin.academic.exams.questionModal.partials.objective')</div>
                                    </template>

                                    <template id="tpl-subjective">
                                        <div>@include('admin.academic.exams.questionModal.partials.subjective')</div>
                                    </template>

                                    <template id="tpl-structured">
                                        <div>@include('admin.academic.exams.questionModal.partials.structured')</div>
                                    </template>

                                    <div id="clientError" class="alert alert-danger d-none py-2 mt-3 mb-0 small" role="alert"></div>
                                </div>

                                {{-- <div class="card-footer">
                                    <div class="d-flex align-items-center justify-content-end gap-2">
                                        <button type="reset" class="btn btn-outline-secondary">
                                            <i class="bi bi-arrow-clockwise"></i>
                                            <span class="ms-1">Reset</span>
                                        </button>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-floppy"></i>
                                            <span class="ms-1">{{ isset($question) ? 'Update question' : 'Save question' }}</span>
                                        </button>
                                    </div>
                                </div> --}}
                            </div>
                        </div>

                    </div>
                </div>

                <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle me-1"></i>Cancel
                        </button>
                        <button type="submit" class="btn btn-sm btn-theme" id="modalSubmitBtn">
                            <i class="bi bi-save me-1"></i>Add Question
                        </button>
                    </div>

            </div>

        </form>

    </div>
</div>
