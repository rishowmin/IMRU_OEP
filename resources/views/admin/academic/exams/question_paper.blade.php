@extends('admin.layouts.app')
@section('title', 'Exams')
@section('title2', 'Question Paper')

@section('content')

@if(session('success') || session('status') || session('error'))
    @include('admin.layouts.common.status')
@endif

<div class="pagetitle mb-0">
    <section class="section">
        <div class="row">
            <div class="col-lg-12">
                <div class="card mb-3">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <div class="card-header-left">
                            <h1>
                                <i class="bi bi-plus-square"></i>
                                <span class="ms-1">@yield('title2')</span>
                            </h1>
                            <nav style="--bs-breadcrumb-divider: '•';">
                                <ol class="breadcrumb mb-0">
                                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i class="bi bi-house"></i></a></li>
                                    <li class="breadcrumb-item"><a href="{{ route('admin.academic.exams.index') }}">@yield('title')</a></li>
                                    <li class="breadcrumb-item active">@yield('title2')</li>
                                </ol>
                            </nav>
                        </div>
                        <div class="card-header-right">
                            <a href="{{ route('admin.academic.exams.index') }}" class="btn btn-outline-theme btn-sm">
                                <i class="bi bi-arrow-left-square"></i>
                                <span class="ms-1">Back to List</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

@php
    $bloomLevels = [
        'remember'   => ['label' => 'Remember',   'hint' => 'Recall facts and terms'],
        'understand' => ['label' => 'Understand', 'hint' => 'Explain ideas in your own words'],
        'apply'      => ['label' => 'Apply',      'hint' => 'Use knowledge in a new situation'],
        'analyze'    => ['label' => 'Analyze',    'hint' => 'Break down and compare'],
        'evaluate'   => ['label' => 'Evaluate',   'hint' => 'Justify a choice or judgement'],
        'create'     => ['label' => 'Create',     'hint' => 'Design or produce something new'],
    ];
    $difficultyLevels = ['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'];

    $fmt  = fn ($m) => rtrim(rtrim(number_format((float) $m, 2, '.', ''), '0'), '.') ?: '0';
    // $when = fn ($v, $format) => $v ? \Carbon\Carbon::parse($v)->format($format) : '—';
    // Soft "subtle" pill in any Bootstrap colour
    $pill = fn ($c, $extra = '') => "badge rounded-pill bg-$c-light text-$c border border-$c $extra";

    $allQuestions    = $exam->questions;
    $mcqCount        = $allQuestions->whereIn('question_type', ['mcq_2', 'mcq_4'])->count();
    $writtenCount    = $allQuestions->whereIn('question_type', ['short_question', 'long_question'])->count();
    $structuredCount = $allQuestions->where('question_type', 'structured_question')->count();

    $typeMap = [
        'mcq_2'               => ['MCQ · 2 options', 'bi-ui-radios'],
        'mcq_4'               => ['MCQ · 4 options', 'bi-ui-radios-grid'],
        'short_question'      => ['Short Question',  'bi-text-left'],
        'long_question'       => ['Long Question',   'bi-justify-left'],
        'structured_question' => ['Structured',      'bi-diagram-3'],
    ];
    $difficultyColors = ['easy' => 'success', 'medium' => 'warning', 'hard' => 'danger'];
    $bloomColors = [
        'remember' => 'remember', 'understand' => 'understand', 'apply' => 'apply',
        'analyze'  => 'analyze',   'evaluate'   => 'evaluate', 'create' => 'create',
    ];
    $bloomMap = collect($bloomLevels)->map(fn ($m) => $m['label'])->all();
@endphp

<section class="section">

    @php
    $allocated      = (float) $allQuestions->sum('marks');
    $marksMatch     = abs($allocated - (float) $exam->total_marks) < 0.001;
    $typeStats = [
        ['Questions',  $allQuestions->count()],
        ['Objective',  $mcqCount],
        ['Subjective', $writtenCount],
        ['Structured', $structuredCount],
    ];

    $duration = (int) $exam->exam_duration_min;
    $hours    = intdiv($duration, 60);
    $mins     = $duration % 60;

    $durationText = collect([
        $hours ? $hours . ' ' . Str::plural('hour', $hours) : null,
        $mins ? $mins . ' ' . Str::plural('min', $mins) : null,
    ])->filter()->implode(' ') ?: 'N/A';

    @endphp

    <div class="row g-3">

        {{-- Left Panle: Exam Details --}}
        <div class="col-lg-4">

            {{-- Exam details --}}
            <div class="card border shadow-sm mb-3 overflow-hidden">
                <div class="card-body bg-theme-gradient">
                    <div>
                        <h5 class="text-light fw-bold mb-1 text-truncate" title="{{ $exam->exam_title }}"><span>{{ $exam->exam_title }}</span></h5>

                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge bg-theme font-monospace">{{ $exam->exam_code ?? 'N/A' }}</span>

                            @php
                            $examStatus = $exam->exam_status ?? 'N/A';

                            [$badgeClass] = match ($examStatus) {
                            'Draft'     => ['bg-warning text-dark'],
                            'Published' => ['bg-success'],
                            'Cancelled' => ['bg-danger'],
                            default => ['bg-secondary'],
                            };
                            @endphp
                            <span class="badge {{ $badgeClass }} font-monospace">{{ $examStatus }}</span>
                        </div>

                        <div class="text-light small">
                            <small><i class="bi bi-clock-history me-1"></i>Created {{ $exam->created_at?->diffForHumans() ?? '—' }}</small>
                        </div>
                    </div>
                </div>

                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex align-items-center justify-content-between gap-2">
                        <span class="text-body-secondary w-50"><i class="bi bi-book me-2"></i>Course</span>
                        <span class="fw-semibold text-end text-truncate" title="{{ $exam->course?->course_title }}">{{ $exam->course?->course_title ?? 'N/A' }}</span>
                    </li>
                    <li class="list-group-item d-flex align-items-center justify-content-between gap-2">
                        <span class="text-body-secondary w-50"><i class="bi bi-journal-medical me-2"></i>Course Code</span>
                        <span class="fw-semibold text-end">{{ $exam->course?->course_code ?? 'N/A' }}</span>
                    </li>
                    <li class="list-group-item d-flex align-items-center justify-content-between gap-2">
                        <span class="text-body-secondary w-50"><i class="bi bi-calendar2-event me-2"></i>Date</span>
                        <span class="fw-semibold">{{ $exam->exam_date?->format('d M Y') ?? 'N/A' }}</span>
                    </li>
                    <li class="list-group-item d-flex align-items-center justify-content-between gap-2">
                        <span class="text-body-secondary w-50"><i class="bi bi-clock me-2"></i>Start time</span>
                        <span class="fw-semibold">{{ $exam->start_time?->format('h:i A') ?? 'N/A' }}</span>
                    </li>
                    <li class="list-group-item d-flex align-items-center justify-content-between gap-2">
                        <span class="text-body-secondary w-50"><i class="bi bi-stopwatch me-2"></i>Duration</span>
                        <span class="fw-semibold">{{ $durationText }}</span>
                    </li>
                    <li class="list-group-item d-flex align-items-center justify-content-between gap-2">
                        <span class="text-body-secondary w-50"><i class="bi bi-award me-2"></i>Total Marks</span>
                        <span class="fw-semibold">{{ $exam->total_marks ?? 'N/A' }}</span>
                    </li>
                </ul>

                <div class="card-footer d-flex flex-col gap-2">
                    <button type="button" class="btn btn-theme btn-sm w-100" data-bs-toggle="modal" data-bs-target="#addQuestionFromLibraryModal">
                        <i class="bi bi-journal-plus me-1"></i> Q. Bank
                    </button>
                    <button type="button" class="btn btn-theme btn-sm w-100" data-bs-toggle="modal" data-bs-target="#addCustomQuestionModal">
                        <i class="bi bi-plus-lg me-1"></i> Custom Q.
                    </button>
                </div>
            </div>

            {{-- Stats --}}
            <div class="d-flex flex-column gap-3">
                {{-- Question types --}}
                <div class="card border shadow-sm mb-0 overflow-hidden flex-fill">
                    <div class="card-header">
                        <h6 class="card-title p-0 m-0 fs-6">
                            <i class="bi bi-collection text-theme me-1"></i>Question Types
                        </h6>
                    </div>
                    <div class="card-body p-0 row row-cols-2 g-0 text-center">
                        @foreach ($typeStats as [$label, $value])
                            <div @class([
                                'col py-3',
                                'border-end'    => $loop->index % 2 === 0,
                                'border-bottom' => $loop->index < 2,
                            ])>
                                <div class="fs-3 fw-bold lh-1 text-theme">{{ $value }}</div>
                                <div class="small text-body-secondary fw-semibold mt-1">{{ $label }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Difficulty --}}
                <div class="card border shadow-sm mb-0 overflow-hidden flex-fill">
                    <div class="card-header">
                        <h6 class="card-title p-0 m-0 fs-6">
                            <i class="bi bi-speedometer2 text-theme me-1"></i>Difficulty Level
                        </h6>
                    </div>
                    <div class="card-body p-0 row row-cols-3 g-0 text-center">
                        @foreach ($difficultyLevels as $key => $label)
                            <div @class(['col py-3', 'border-end' => ! $loop->last])>
                                <div class="fs-3 fw-bold lh-1 text-{{ $difficultyColors[$key] }}">{{ $allQuestions->where('difficulty_level', $key)->count() }}</div>
                                <div class="small text-body-secondary fw-semibold mt-1">{{ $label }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Bloom's Taxonomy --}}
                <div class="card border shadow-sm mb-0 overflow-hidden flex-fill">
                    <div class="card-header">
                        <h6 class="card-title p-0 m-0 fs-6">
                            <i class="bi bi-layers text-theme me-1"></i>Bloom's Level
                        </h6>
                    </div>
                    <div class="card-body p-0 row row-cols-3 g-0 text-center">
                        @foreach ($bloomLevels as $key => $meta)
                            <div @class([
                                'col py-3',
                                'border-end'    => $loop->index % 3 !== 2,
                                'border-bottom' => $loop->index < 3,
                            ]) title="{{ $meta['hint'] }}">
                                <div class="fs-3 fw-bold lh-1 text-{{ $bloomColors[$key] }}">{{ $allQuestions->where('bloom_level', $key)->count() }}</div>
                                <div class="small text-body-secondary fw-semibold mt-1 text-truncate px-1">{{ $meta['label'] }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

        </div>

        {{-- Right Panel: Exam Questions --}}
        <div class="col-lg-8">

            <div class="card mb-0">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <div class="card-header-left">
                        <h6 class="card-title p-0 m-0 fs-6">
                            <i class="bi bi-list-check text-theme me-1"></i>
                            Allowcated Questions
                        </h6>
                    </div>
                    <div class="card-header-right">
                        <button type="button" id="selectAllQuestions" class="btn btn-sm btn-outline-theme" title="Select or clear all questions">
                            <i class="bi bi-check-square me-1"></i>
                            <span class="select-all-label">Select All</span>
                        </button>
                        <button type="button" class="btn btn-sm btn-success openQuestionPaperPreviewBtn" title="Preview Question Paper">
                            <i class="bi bi-file-earmark-pdf me-1"></i>
                            Download
                        </button>
                    </div>
                </div>


                <div class="card-body">

                    <div class="question-list-div">

                        @if ($allQuestions->count() > 0)
                        <div class="d-flex flex-column gap-3" id="questionList">

                            @foreach ($allQuestions as $question)
                            @php
                            [$typeLabel, $typeIcon] = $typeMap[$question->question_type] ?? ['Structured', 'bi-diagram-3'];
                            $diff = $difficultyColors[$question->difficulty_level] ?? 'danger';
                            $bloom = $question->bloom_level;
                            $bloomColor = $bloomColors[$bloom] ?? 'remember';
                            $bloomLabel = $bloomMap[$bloom] ?? ucfirst((string) $bloom);
                            $isMcq = in_array($question->question_type, ['mcq_2', 'mcq_4']);
                            $options = ['A' => $question->option_a, 'B' => $question->option_b, 'C' => $question->option_c, 'D' => $question->option_d];
                            $marks = (float) $question->marks;
                            $structuredParts = $question->parts->map(fn ($part) => [
                            'id' => $part->id,
                            'question_text' => $part->question_text,
                            'marks' => $part->marks,
                            'difficulty_level' => $part->difficulty_level,
                            'bloom_level' => $part->bloom_level,
                            'correct_answer' => $part->correct_answer,
                            'existing_figure' => $part->question_figure,
                            ])->values();
                            @endphp

                            <div class="card border shadow-sm overflow-hidden mb-0 question-card" data-id="{{ $question->id }}">

                                {{-- Header --}}
                                @if($question->question_type === 'structured_question')
                                <script type="application/json" id="question-parts-{{ $question->id }}">@json($structuredParts)</script>
                                @endif
                                <div class="card-header bg-body-tertiary d-flex flex-wrap align-items-center gap-2 py-2">
                                    <div class="selection-check">
                                        <div class="form-check">
                                            <input class="form-check-input q-selector" type="checkbox" name="selected_questions[]" value="{{ $question->id }}" id="q_selector_{{ $question->id }}" aria-label="Select question {{ $question->id }}">
                                        </div>
                                    </div>

                                    <div class="question-serial">{{ $serialNo++ }}</div>

                                    <span class="badge rounded-pill bg-secondary-light border border-theme text-theme">
                                        <i class="bi bi-award me-1"></i>{{ $fmt($marks) }} mark{{ $marks != 1 ? 's' : '' }}
                                    </span>

                                    <span class="badge rounded-pill bg-secondary-light border border-theme text-theme">
                                        <i class="bi {{ $question->evaluation_type == 'automatic' ? 'bi-lightning-charge' : 'bi-person-check' }} me-1"></i>{{ $question->evaluation_type == 'automatic' ? 'Automatic' : 'Manual' }}
                                    </span>

                                    <div class="ms-auto d-flex gap-1">
                                        <div class="btn-group btn-group-sm" role="group" aria-label="Part actions">
                                            <button type="button" class="btn btn-sm btn-outline-secondary question-up" title="Move up" aria-label="Move question up"><i class="bi bi-arrow-up"></i></button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary question-down" title="Move down" aria-label="Move question down"><i class="bi bi-arrow-down"></i></button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary bg-secondary-light border-secondary question-collapse" data-bs-toggle="collapse" data-bs-target="#question-body-{{ $question->id }}" aria-controls="question-body-{{ $question->id }}" aria-expanded="true" title="Collapse or expand" aria-label="Collapse or expand question">
                                                <i class="bi bi-chevron-up"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                {{-- Body --}}
                                <div class="collapse show" id="question-body-{{ $question->id }}">
                                    <div class="row g-0">

                                        {{-- Meta rail --}}
                                        <div class="col-12 col-md-3 bg-body-tertiary position-relative p-3">
                                            <div class="action-buttons text-center mb-3">
                                                <a href="javascript:void(0)" class="btn btn-sm btn-outline-warning bg-warning-light border-warning editQuestionBtn" data-id="{{ $question->id }}" data-exam_id="{{ $exam->id }}" data-question_type="{{ $question->question_type }}" data-question_text="{{ $question->question_text }}" data-difficulty_level="{{ $question->difficulty_level }}" data-bloom_level="{{ $question->bloom_level }}" data-marks="{{ $question->marks }}" data-evaluation_type="{{ $question->evaluation_type }}" data-option_a="{{ $question->option_a }}" data-option_b="{{ $question->option_b }}" data-option_c="{{ $question->option_c }}" data-option_d="{{ $question->option_d }}" data-correct_answer="{{ $question->correct_answer }}" data-question_order="{{ $question->question_order }}" data-question_figure="{{ $question->question_figure ? asset('assets/storage/question_figure/' . $question->question_figure) : '' }}" data-question_figure_name="{{ $question->question_figure }}" data-is_active="{{ $question->is_active ? 1 : 0 }}" data-parts-id="question-parts-{{ $question->id }}" data-parts="{{ $question->question_type === 'structured_question' ? json_encode($structuredParts->all(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) : '[]' }}" data-bs-toggle="modal" data-bs-target="#addCustomQuestionModal" title="Edit" aria-label="Edit question">
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>
                                                <a href="javascript:void(0)" class="btn btn-sm btn-outline-danger bg-danger-light border-danger deleteBtn" data-id="{{ $question->id }}" data-exam="{{ $exam->id }}" data-bs-toggle="modal" data-bs-target="#delete_modal" title="Delete" aria-label="Delete question">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>

                                            <div class="d-flex flex-row flex-md-column flex-wrap gap-2">
                                                <div class="flex-fill small">
                                                    <div class="small text-uppercase text-body-secondary fw-bold">Type</div>
                                                    <span class="{{ $pill('primary', 'w-100') }}"><i class="bi {{ $typeIcon }} me-1"></i>{{ $typeLabel }}</span>
                                                </div>
                                                <div class="flex-fill small">
                                                    <div class="small text-uppercase text-body-secondary fw-bold">Difficulty</div>
                                                    <span class="{{ $pill($diff, 'w-100') }}">{{ ucfirst($question->difficulty_level) }}</span>
                                                </div>
                                                <div class="flex-fill small">
                                                    <div class="small text-uppercase text-body-secondary fw-bold">Bloom</div>
                                                    <span class="{{ $pill($bloomColor, 'w-100') }}">{{ $bloomLabel }}</span>
                                                </div>
                                            </div>

                                            {{-- Phones: line under the rail --}}
                                            <span class="position-absolute bottom-0 start-0 w-100 border-bottom d-md-none"></span>
                                            {{-- md and up: line on the right of the rail --}}
                                            <span class="position-absolute top-0 end-0 h-100 border-end d-none d-md-block"></span>
                                        </div>

                                        {{-- Content --}}
                                        <div class="col-12 col-md-9 p-3">
                                            <h6 class="fw-semibold mb-0">{!! nl2br(e($question->question_text)) !!}</h6>

                                            @if($question->question_figure)
                                            <div class="ratio ratio-16x9 w-75 mx-auto mt-3 border rounded bg-body-tertiary">
                                                <img src="{{ asset('assets/storage/question_figure/' . $question->question_figure) }}" alt="Question figure" class="object-fit-contain p-2">
                                            </div>
                                            @endif

                                            @if($isMcq)
                                            <div class="row g-2 mt-1">
                                                @foreach($options as $letter => $option)
                                                @if($option)
                                                <div class="col-12 col-md-6">
                                                    <div class="d-flex align-items-baseline gap-2 rounded border border-theme px-3 py-2 bg-body-tertiary small h-100">
                                                        <span class="badge text-light bg-theme">{{ $letter }}</span>
                                                        <span class="flex-grow-1">{{ $option }}</span>
                                                    </div>
                                                </div>
                                                @endif
                                                @endforeach
                                            </div>
                                            @endif

                                            {{-- Structured parts --}}
                                            @if($question->question_type === 'structured_question' && $question->parts->count())
                                            @php
                                            $partsTotal = (float) $question->parts->sum('marks');
                                            $partsMatch = abs($partsTotal - $marks) < 0.001;
                                            @endphp

                                            @foreach($question->parts as $partIndex => $part)
                                            @php
                                            $pd = $difficultyColors[$part->difficulty_level] ?? null;
                                            $pb = $part->bloom_level;
                                            $pm = (float) $part->marks;
                                            @endphp

                                            <div class="card border shadow-sm overflow-hidden mt-2 mb-0">

                                                {{-- Part Header --}}
                                                <div class="card-header bg-body-tertiary d-flex flex-wrap align-items-center gap-1 py-2">
                                                    <div class="part-question-serial">{{ chr(97 + $partIndex) }}</div>

                                                    @if($pd || $pb)
                                                    @if($pd)<span class="{{ $pill($pd) }}">{{ ucfirst($part->difficulty_level) }}</span>@endif
                                                    @if($pb)<span class="{{ $pill($bloomColors[$pb] ?? 'secondary') }}">{{ $bloomMap[$pb] ?? ucfirst($pb) }}</span>@endif
                                                    @endif

                                                    <div class="ms-auto d-flex gap-1">
                                                        <span class="badge rounded-pill bg-secondary-light border border-theme text-theme">
                                                            {{ $fmt($pm) }} mark{{ $pm != 1 ? 's' : '' }}
                                                        </span>
                                                    </div>
                                                </div>

                                                <div class="card-body py-2">
                                                    <p class="fw-medium mb-0">{!! nl2br(e($part->question_text)) !!}</p>

                                                    @if($part->question_figure)
                                                    <div class="ratio ratio-16x9 w-75 mx-auto mt-3 border rounded bg-body-tertiary">
                                                        <img src="{{ asset('assets/storage/question_figure/' . $part->question_figure) }}" alt="Figure for part {{ chr(97 + $partIndex) }}" class="object-fit-contain p-2">
                                                    </div>
                                                    @endif

                                                </div>

                                            </div>

                                            @endforeach

                                            @endif
                                        </div>

                                    </div>
                                </div>
                            </div>

                            @endforeach

                            <div class="card add-q-card text-center mb-0">
                                <div class="card-body py-5 text-body-secondary">
                                    <i class="bi bi-file-earmark-text display-5 d-block mb-2"></i>
                                    <h6 class="fw-bold">Add more questions</h6>

                                    <div class="d-flex flex-wrap justify-content-center gap-2 mt-3">
                                        <button type="button" class="btn btn-theme btn-sm" data-bs-toggle="modal" data-bs-target="#addCustomQuestionModal">
                                            <i class="bi bi-plus-lg me-1"></i> Add Custom Question
                                        </button>
                                        <button type="button" class="btn btn-theme btn-sm" data-bs-toggle="modal" data-bs-target="#addQuestionFromLibraryModal">
                                            <i class="bi bi-journal-plus me-1"></i> From Question Bank
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>



                        @else
                        <div class="d-flex flex-column gap-3">
                            <div class="card add-q-card text-center mb-0">
                                <div class="card-body py-5 text-body-secondary">
                                    <i class="bi bi-file-earmark-text display-5 d-block mb-2"></i>
                                    <h6 class="fw-bold">No questions yet</h6>
                                    <p class="small mb-3">Add questions from the question bank or write your own.</p>

                                    <div class="d-flex flex-wrap justify-content-center gap-2 mt-3">
                                        <button type="button" class="btn btn-theme btn-sm" data-bs-toggle="modal" data-bs-target="#addCustomQuestionModal">
                                            <i class="bi bi-plus-lg me-1"></i> Add Custom Question
                                        </button>
                                        <button type="button" class="btn btn-theme btn-sm" data-bs-toggle="modal" data-bs-target="#addQuestionFromLibraryModal">
                                            <i class="bi bi-journal-plus me-1"></i> From Question Bank
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif

                    </div>

                </div>
            </div>

        </div>
    </div>

</section>


@include('admin.layouts.common.deleteModal')
@include('admin.academic.exams.questionModal.customQuestionModal')
@include('admin.academic.exams.questionModal.questionFromLibraryModal')

@endsection


@section('scripts')

<script>
    let pendingStructuredEditParts = null;

    // Reset modal for Add
    document.getElementById('addCustomQuestionModal').addEventListener('hidden.bs.modal', function () {
        pendingStructuredEditParts = null;
        const form = document.getElementById('customQuestionFormEl');
        form.reset();
        form.action = "{{ route('admin.academic.exams.questionPaper.store', $exam->id) }}";
        document.getElementById('formMethod').value = 'POST';
        document.getElementById('question_id').value = '';
        document.getElementById('modalTitle').innerHTML = '<i class="bi bi-file-earmark-plus me-1"></i>Add Custom Question';
        document.getElementById('modalSubmitBtn').innerHTML = '<i class="bi bi-save me-1"></i>Add Question';
        window.resetCustomQuestionBuilder();
    });

    // Populate modal for Edit
    document.querySelectorAll('.editQuestionBtn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const data = this.dataset;
            const form = document.getElementById('customQuestionFormEl');

            form.reset();
            window.resetCustomQuestionBuilder();
            form.action = "{{ route('admin.academic.exams.questionPaper.update', ['exam' => $exam->id, 'question' => ':id']) }}".replace(':id', data.id);
            document.getElementById('formMethod').value = 'PUT';
            document.getElementById('question_id').value = data.id;
            document.getElementById('question_order').value = data.question_order;

            document.getElementById('modalTitle').innerHTML = '<i class="bi bi-pencil-square me-1"></i>Edit Question';
            document.getElementById('modalSubmitBtn').innerHTML = '<i class="bi bi-save me-1"></i>Update Question';

            const typeInput = form.querySelector('input[name="question_type"][value="' + data.question_type + '"]');
            if (typeInput) {
                typeInput.checked = true;
                $(typeInput).trigger('change');
            }

            const setValue = function (selector, value) {
                const field = form.querySelector(selector);
                if (field) field.value = value || '';
            };
            const setRadio = function (name, value) {
                const input = form.querySelector('input[name="' + name + '"][value="' + value + '"]');
                if (input) input.checked = true;
            };

            setValue('#question_text', data.question_text);
            setValue('#marks', data.marks);
            setValue('#option_a', data.option_a);
            setValue('#option_b', data.option_b);
            setValue('#option_c', data.option_c);
            setValue('#option_d', data.option_d);
            setValue('#correct_answer', data.correct_answer);
            setValue('#correct_answer_mcq', data.correct_answer);
            setRadio('difficulty_level', data.difficulty_level);
            setRadio('bloom_level', data.bloom_level);
            setRadio('evaluation_type', data.evaluation_type);

            if (data.is_active !== undefined) {
                const activeInput = form.querySelector('#is_active');
                if (activeInput) activeInput.checked = data.is_active === '1';
            }

            // Tick the radio whose text matches the saved answer
            $('input[name="correct_option"]').prop('checked', false);
            ['a', 'b', 'c', 'd'].forEach(function (k) {
                if (data['option_' + k] && data['option_' + k] === data.correct_answer) {
                    $('input[name="correct_option"][value="' + k + '"]').prop('checked', true);
                }
            });
            $('#option_row .option-item').removeClass('is-correct');
            $('input[name="correct_option"]:checked').closest('.option-item').addClass('is-correct');

            if (data.question_type === 'structured_question') {
                let structuredParts = [];
                if (data.parts) {
                    try {
                        structuredParts = JSON.parse(data.parts);
                    } catch (error) {
                        console.error('Unable to read structured question data.', error);
                    }
                }
                if (!Array.isArray(structuredParts) || structuredParts.length === 0) {
                    const partsElement = document.getElementById(data.partsId || '');
                    if (partsElement) {
                        try {
                            structuredParts = JSON.parse(partsElement.textContent || '[]');
                        } catch (error) {
                            console.error('Unable to read structured question parts.', error);
                        }
                    }
                }
                structuredParts = Array.isArray(structuredParts) ? structuredParts : [];
                pendingStructuredEditParts = structuredParts;
                window.loadCustomQuestionParts(structuredParts);
            } else {
                pendingStructuredEditParts = null;
                const $figure = $('#panelHost .fig').first();
                const figureName = data.question_figure_name || '';
                const figureUrl = data.question_figure || '';
                $figure.attr('data-saved', figureName ? '1' : '0')
                    .attr('data-src', figureUrl)
                    .attr('data-name', figureName)
                    .find('.fig-removed').val('0');

                if (figureUrl) {
                    $figure.addClass('has-image');
                    $figure.find('.fig-img').attr('src', figureUrl);
                    $figure.find('.fig-name').text(figureName);
                } else {
                    $figure.removeClass('has-image');
                    $figure.find('.fig-img').removeAttr('src');
                    $figure.find('.fig-name, .fig-size').empty();
                }
            }
        });
    });

    document.getElementById('addCustomQuestionModal').addEventListener('shown.bs.modal', function () {
        if (pendingStructuredEditParts && window.loadCustomQuestionParts) {
            window.loadCustomQuestionParts(pendingStructuredEditParts);
        }
    });
</script>

<script>
    // Library modal: search + filter + counter
    (function () {
        const searchInput   = document.getElementById('librarySearch');
        const typeFilter    = document.getElementById('libraryTypeFilter');
        const selectAll     = document.getElementById('selectAllLibrary');
        const selectedCount = document.getElementById('selectedCount');
        const submitCount   = document.getElementById('submitCount');
        const submitBtn     = document.getElementById('librarySubmitBtn');
        const visibleCount  = document.getElementById('visibleCount');
        const noResults     = document.getElementById('libraryNoResults');

        function getItems() {
            return document.querySelectorAll('.library-question-item');
        }

        function updateCounts() {
            const checked = document.querySelectorAll('.library-checkbox:checked').length;
            selectedCount.textContent = checked + ' selected';
            submitCount.textContent   = checked;
            if (submitBtn) submitBtn.disabled = checked === 0;
        }

        function filterItems() {
            const keyword = searchInput ? searchInput.value.toLowerCase() : '';
            const type    = typeFilter  ? typeFilter.value : '';
            let visible   = 0;

            getItems().forEach(function (item) {
                const matchText  = item.dataset.questionText.includes(keyword) || item.dataset.topic.includes(keyword);
                const matchType  = !type || item.dataset.questionType === type;
                const show       = matchText && matchType;
                item.style.display = show ? '' : 'none';
                if (show) visible++;
            });

            // Show/hide topic groups and update totalBadge per topic
            document.querySelectorAll('.library-topic-group').forEach(function (group) {
                const visibleItems = Array.from(group.querySelectorAll('.library-question-item'))
                    .filter(i => i.style.display !== 'none');
                const anyVisible = visibleItems.length > 0;
                group.style.display = anyVisible ? '' : 'none';

                // Update total badge to reflect filtered count
                const topicId   = group.querySelector('.library-question-item')?.dataset.topicId;
                if (topicId) {
                    const totalBadge = document.getElementById('totalBadge_' + topicId);
                    if (totalBadge) totalBadge.textContent = visibleItems.length;
                }
            });

            if (visibleCount) visibleCount.textContent = visible;
            if (noResults) noResults.classList.toggle('d-none', visible > 0);

            // Sync select-all state
            if (selectAll) {
                const visibleCheckboxes = Array.from(document.querySelectorAll('.library-question-item'))
                    .filter(i => i.style.display !== 'none')
                    .map(i => i.querySelector('.library-checkbox'));
                selectAll.checked = visibleCheckboxes.length > 0 && visibleCheckboxes.every(cb => cb.checked);
            }
        }

        if (searchInput) searchInput.addEventListener('input', filterItems);
        if (typeFilter)  typeFilter.addEventListener('change', filterItems);

        if (selectAll) {
            selectAll.addEventListener('change', function () {
                document.querySelectorAll('.library-question-item').forEach(function (item) {
                    if (item.style.display !== 'none') {
                        item.querySelector('.library-checkbox').checked = selectAll.checked;
                    }
                });
                updateCounts();
            });
        }

        document.querySelectorAll('.library-checkbox').forEach(function (cb) {
            cb.addEventListener('change', updateCounts);
        });

        // Reset on modal close
        const modal = document.getElementById('addQuestionFromLibraryModal');
        if (modal) {
            modal.addEventListener('hidden.bs.modal', function () {
                if (searchInput) searchInput.value = '';
                if (typeFilter)  typeFilter.value  = '';
                document.querySelectorAll('.library-checkbox').forEach(cb => cb.checked = false);
                if (selectAll) selectAll.checked = false;
                filterItems();
                updateCounts();
            });
        }
    })();
</script>

<script>
    (function () {
        const selectAllButton = document.getElementById('selectAllQuestions');
        const questionSelectors = () => Array.from(document.querySelectorAll('.q-selector'));

        function syncSelectAllButton() {
            const selectors = questionSelectors();
            const checkedCount = selectors.filter(function (selector) {
                return selector.checked;
            }).length;
            const label = selectAllButton ? selectAllButton.querySelector('.select-all-label') : null;

            if (selectAllButton) {
                selectAllButton.disabled = selectors.length === 0;
                selectAllButton.setAttribute('aria-pressed', checkedCount === selectors.length && selectors.length > 0 ? 'true' : 'false');
            }
            if (label) {
                label.textContent = checkedCount === selectors.length && selectors.length > 0 ? 'Clear All' : 'Select All';
            }
        }

        if (selectAllButton) {
            selectAllButton.addEventListener('click', function () {
                const selectors = questionSelectors();
                const shouldSelect = selectors.some(function (selector) {
                    return !selector.checked;
                });

                selectors.forEach(function (selector) {
                    selector.checked = shouldSelect;
                });
                syncSelectAllButton();
            });
        }

        questionSelectors().forEach(function (selector) {
            selector.addEventListener('change', syncSelectAllButton);
        });

        syncSelectAllButton();
    })();
</script>

<script>
    (function () {
        const previewRoute = @json(route('admin.academic.exams.questionPaper.preview', $exam->id));

        document.querySelectorAll('.openQuestionPaperPreviewBtn').forEach(function (button) {
            button.addEventListener('click', function () {
                const selectedIds = Array.from(document.querySelectorAll('.q-selector:checked'))
                    .map(function (selector) {
                        return selector.value;
                    });

                if (selectedIds.length === 0) {
                    alert('Please select at least one question.');
                    return;
                }

                const query = new URLSearchParams();
                selectedIds.forEach(function (id) {
                    query.append('selected_questions[]', id);
                });

                window.open(previewRoute + '?' + query.toString(), '_blank', 'noopener');
            });
        });
    })();
</script>

{{-- Delete modal action binding --}}
<script>
    $(document).on("click", ".deleteBtn", function() {
        let question = $(this).data("id");
        let exam = $(this).data("exam");
        let deleteRoute = "{{ route('admin.academic.exams.questionPaper.destroy', ['exam' => ':exam', 'question' => ':id']) }}";
        $("#deleteForm").attr("action", deleteRoute.replace(':id', question).replace(':exam', exam));
    });

</script>

<script>
    $(function() {
        const MAX_PARTS = 10;

        // Each partial uses the same field names, so only one may be in the document at a time.
        // A detached panel keeps whatever was typed or picked in it.
        const panels = {};
        ['objective', 'subjective', 'structured'].forEach(function(key) {
            panels[key] = document.getElementById('tpl-' + key).content.firstElementChild;
        });
        const initialPanelMarkup = {};
        Object.keys(panels).forEach(function(key) {
            initialPanelMarkup[key] = panels[key].innerHTML;
        });
        const panelFor = t => isMcq(t) ? 'objective' : (t === 'structured_question' ? 'structured' : 'subjective');
        let activePanel = null;
        let lastSingle = null; // last non-structured panel, the source for marks, levels and figure

        const partTemplate = panels.structured.querySelector('#partsList > .part');
        const partTemplateHtml = partTemplate ? partTemplate.outerHTML : '';
        const initialPartCount = panels.structured.querySelectorAll('#partsList > .part').length;
        let nextIdx = initialPartCount;

        function makeBlankPartHtml(index) {
            if (!partTemplateHtml) return '';
            return partTemplateHtml
                .replace(/parts\[0\]/g, 'parts[' + index + ']')
                .replace(/p0-/g, 'p' + index + '-')
                .replace(/p0/g, 'p' + index);
        }

        const currentType = () => $('input[name="question_type"]:checked').val();
        const isMcq = t => t === 'mcq_2' || t === 'mcq_4';
        const letter = i => String.fromCharCode(97 + i);
        const $parts = () => $(panels.structured).find('#partsList > .part');

        /* ───────── Marks + / − (question and parts) ───────── */

        $(document).on('click', '.marks-step', function() {
            const $i = $(this).closest('.input-group').find('input[type="number"]');
            const v = parseFloat($i.val()) || 0;
            const delta = parseFloat($(this).data('delta'));
            if (!v && delta < 0) return;
            $i.val(Math.max(0.5, v + delta).toFixed(1)).trigger('input');
        });

        /* ───────── Parts ───────── */

        // Letters, move-button states and the add button follow the order on the page
        function renumber() {
            const $all = $parts();
            $all.each(function(i) {
                const $p = $(this);
                $p.find('.part-badge').text(letter(i));
                $p.find('.part-up').prop('disabled', i === 0);
                $p.find('.part-down').prop('disabled', i === $all.length - 1);
                $p.find('.part-delete').prop('disabled', $all.length === 1);
            });

            const n = $all.length;
            $(panels.structured).find('#addPart').prop('disabled', n >= MAX_PARTS);
            $(panels.structured).find('#addPartLabel').text(n >= MAX_PARTS ? 'Maximum of ' + MAX_PARTS + ' parts' : 'Add part ' + letter(n));
        }

        // Swap a part with its neighbour. Both cards slide and the moved one is highlighted,
        // because the letters renumber and two similar parts would otherwise look unchanged.
        function movePart($p, dir) {
            const $other = dir < 0 ? $p.prevAll('.part').first() : $p.nextAll('.part').first();
            if (!$other.length) return;

            const tops = [$p[0].getBoundingClientRect().top, $other[0].getBoundingClientRect().top];
            if (dir < 0) $other.before($p); else $other.after($p);
            renumber();

            const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            [[$p[0], tops[0]], [$other[0], tops[1]]].forEach(function(pair) {
                const dy = pair[1] - pair[0].getBoundingClientRect().top;
                if (dy && !reduce && pair[0].animate) {
                    pair[0].animate([{ transform: 'translateY(' + dy + 'px)' }, { transform: 'none' }], { duration: 220, easing: 'ease-out' });
                }
            });

            $p.addClass('just-moved');
            setTimeout(function() { $p.removeClass('just-moved'); }, 800);

            // Keep keyboard focus on a working arrow
            let $btn = $p.find(dir < 0 ? '.part-up' : '.part-down');
            if ($btn.prop('disabled')) $btn = $p.find(dir < 0 ? '.part-down' : '.part-up');
            $btn.trigger('focus');
        }

        // Header badges follow the part's fields
        const DIFF_LABEL = @json($difficultyLevels);
        const BLOOM_LABEL = @json(collect($bloomLevels)->map(fn ($m) => $m['label']));

        function updateChips($p) {
            const marks = parseFloat($p.find('.part-marks').val()) || 0;
            const diff = $p.find('.part-diff:checked').val() || 'medium';
            const bloom = $p.find('.part-bloom:checked').val() || 'understand';

            $p.find('.chip-marks').text(marks > 0 ? marks + (marks === 1 ? ' mark' : ' marks') : 'No marks');
            $p.find('.chip-diff').attr('class', 'part-chip chip-diff chip-' + diff).text(DIFF_LABEL[diff] || diff);
            $p.find('.chip-bloom').attr('style', '--c: var(--bloom-' + bloom + ')').text(BLOOM_LABEL[bloom] || bloom);
        }

        $(panels.structured).on('click', '#addPart', function() {
            if ($parts().length >= MAX_PARTS) return;

            const index = nextIdx++;
            const html = makeBlankPartHtml(index)
                .replace(/__IDX__/g, index)
                .replace(/__LABEL__/g, letter($parts().length));

            const $p = $(html.trim());
            const templateElement = $(panels.structured).find('#partTemplate')[0];
            if (templateElement) {
                templateElement.parentNode.insertBefore($p[0], templateElement);
            } else {
                $(panels.structured).find('#partsList').append($p);
            }
            renumber();
        });

        $(panels.structured)
            .on('click', '#partsList .part-up', function() { movePart($(this).closest('.part'), -1); })
            .on('click', '#partsList .part-down', function() { movePart($(this).closest('.part'), 1); })
            .on('click', '#partsList .part-collapse', function() {
                const $p = $(this).closest('.part');
                $p.toggleClass('is-collapsed');
                $(this).attr('aria-expanded', String(!$p.hasClass('is-collapsed')));
            })
            // Delete asks for a second click so a part is not lost by accident
            .on('click', '#partsList .part-delete', function() {
                const $btn = $(this);
                if (!$btn.hasClass('is-confirm')) {
                    $btn.addClass('is-confirm');
                    setTimeout(function() { $btn.removeClass('is-confirm'); }, 3000);
                    return;
                }
                const $p = $btn.closest('.part');
                const id = $p.find('input[name$="[id]"]').val();
                if (id) $('<input type="hidden" class="deleted-part" name="deleted_parts[]">').val(id).appendTo($(panels.structured).find('#parts_section'));
                $p.remove();
                renumber();
            })
            .on('input change', '#partsList .part-marks, #partsList .part-diff, #partsList .part-bloom', function() {
                updateChips($(this).closest('.part'));
            });

        /* ───────── Show the partial that belongs to the chosen type ───────── */

        // Keep shared values when the type moves between partials
        function carryOver(from, to) {
            $(to).find('[name="question_text"]').val($(from).find('[name="question_text"]').val());
        }

        function carrySingle(from, to) {
            $(to).find('#marks').val($(from).find('#marks').val());
            ['difficulty_level', 'bloom_level'].forEach(function(name) {
                const value = $(from).find('input[name="' + name + '"]:checked').val();
                $(to).find('input[name="' + name + '"][value="' + value + '"]').prop('checked', true);
            });

            // Swap the figure blocks so a chosen file is not lost
            const a = from.querySelector('.fig');
            const b = to.querySelector('.fig');
            const hold = document.createComment('');
            a.replaceWith(hold);
            b.replaceWith(a);
            hold.replaceWith(b);
        }

        function showPanel(key) {
            if (key === activePanel) return;
            const next = panels[key];

            if (activePanel) {
                carryOver(panels[activePanel], next);
                panels[activePanel].remove();
            }
            if (key !== 'structured') {
                if (lastSingle && lastSingle !== key) carrySingle(panels[lastSingle], next);
                lastSingle = key;
            }

            document.getElementById('panelHost').appendChild(next);
            activePanel = key;
            noteSavedFigures(next);
        }

        function handleOptions() {
            const type = currentType();
            const structured = type === 'structured_question';

            showPanel(panelFor(type));

            if (isMcq(type)) {
                $('#eval-automatic').prop('checked', true);
            } else if (type === 'short_question' || type === 'long_question') {
                $('#eval-manual').prop('checked', true);
            } else if (structured) {
                $('#eval-manual').prop('checked', true);
            }

            // Header badge shows the chosen type
            const $choice = $('label[for="type-' + type + '"]');
            $('#typeBadge i').attr('class', $choice.find('.type-icon i').attr('class'));
            $('#typeBadge span').text($choice.find('.type-name').text());

            if (isMcq(type)) {
                const is4 = type === 'mcq_4';
                $('#option_col_c, #option_col_d').toggle(is4);
                if (!is4) $('input[name="correct_option"][value="c"], input[name="correct_option"][value="d"]').prop('checked', false);
                highlightCorrectOption();
            }

            if (type === 'short_question') {
                $('#correct_answer').attr({ rows: 2, placeholder: 'Expected short answer' });
            } else if (type === 'long_question') {
                $('#correct_answer').attr({ rows: 4, placeholder: 'Key points the answer should cover' });
            }

            $('#eval_wrap').toggle(!structured);
            $('#eval_note').toggle(structured);

            if (structured) renumber();
        }

        function highlightCorrectOption() {
            $('#option_row .option-item').removeClass('is-correct');
            $('input[name="correct_option"]:checked').closest('.option-item').addClass('is-correct');
        }

        /* ───────── Submit ───────── */

        $('#customQuestionFormEl').on('submit', function(e) {
            const type = currentType();
            $('#clientError').addClass('d-none').text('');

            if (type === 'structured_question') {
                $('#eval-manual').prop('checked', true);
                // Number the parts in page order, so validation errors land on the right card.
                // Temporarily give every part a unique temporary index before restoring
                // ordered parts[] names. This keeps radio groups from sharing a name.
                $parts().each(function(i) {
                    $(this).find('[name]').each(function() {
                        this.name = this.name.replace(/^parts\[\d+\]/, 'tmp[' + i + ']');
                    });
                });
                $parts().each(function(i) {
                    $(this).find('[name]').each(function() {
                        this.name = this.name.replace(/^tmp\[\d+\]/, 'parts[' + i + ']');
                    });
                });
                return;
            }

            if (!isMcq(type)) return;

            // MCQ: copy the ticked option's text into correct_answer
            const key = $('input[name="correct_option"]:checked').val();
            let message = '';
            if (!key) message = 'Mark the correct option.';
            else if (!$('#option_' + key).val().trim()) message = 'The option you marked as correct is empty.';

            if (message) {
                e.preventDefault();
                $('#clientError').removeClass('d-none').text(message);
                return;
            }
            if (type === 'mcq_2') $('#option_c, #option_d').val('');
            $('#correct_answer_mcq').val($('#option_' + key).val().trim());
        });

        /* ───────── Figure upload (question and parts) ───────── */

        const fmtSize = b => b < 1024 ? b + ' B' : b < 1048576 ? Math.round(b / 1024) + ' KB' : (b / 1048576).toFixed(1) + ' MB';

        function figNote($fig, extra) {
            const img = $fig.find('.fig-img')[0];
            const dims = img && img.naturalWidth ? img.naturalWidth + ' × ' + img.naturalHeight + ' px' : '';
            $fig.find('.fig-size').text([dims, extra].filter(Boolean).join(', '));
        }

        function figShow($fig, src, name, extra) {
            const img = $fig.find('.fig-img')[0];
            $fig.addClass('has-image');
            $fig.find('.fig-name').text(name);
            $fig.find('.fig-size').text(extra || '');
            $fig.find('.fig-error').text('').hide();
            img.onload = function() { figNote($fig, extra); };
            img.src = src;
        }

        function figClear($fig) {
            const url = $fig.data('objUrl');
            if (url) { URL.revokeObjectURL(url); $fig.removeData('objUrl'); }
            $fig.removeClass('has-image is-drag');
            $fig.find('.fig-img').removeAttr('src');
            $fig.find('.fig-input').val('');
        }

        function figPick($fig, file) {
            if (!file.type || file.type.indexOf('image/') !== 0) {
                $fig.find('.fig-input').val('');
                $fig.find('.fig-error').text('Choose an image file (PNG, JPG, GIF or WebP).').show();
                return;
            }
            const prev = $fig.data('objUrl');
            if (prev) URL.revokeObjectURL(prev);

            const url = URL.createObjectURL(file);
            $fig.data('objUrl', url);
            $fig.find('.fig-removed').val('0');
            figShow($fig, url, file.name, fmtSize(file.size));
        }

        $(document)
            .on('change', '.fig-input', function() {
                if (this.files[0]) figPick($(this).closest('.fig'), this.files[0]);
            })
            .on('click', '.fig-remove', function() {
                const $fig = $(this).closest('.fig');
                figClear($fig);
                if ($fig.attr('data-saved') === '1') $fig.find('.fig-removed').val('1');
            })
            .on('dragenter dragover', '.fig', function(e) {
                e.preventDefault();
                $(this).addClass('is-drag');
            })
            .on('dragleave', '.fig', function(e) {
                if (!this.contains(e.relatedTarget)) $(this).removeClass('is-drag');
            })
            .on('drop', '.fig', function(e) {
                e.preventDefault();
                const $fig = $(this).removeClass('is-drag');
                const files = e.originalEvent.dataTransfer && e.originalEvent.dataTransfer.files;
                if (!files || !files.length) return;
                $fig.find('.fig-input')[0].files = files;
                figPick($fig, files[0]);
            });

        // Saved figures: show their dimensions once loaded
        function noteSavedFigures(panel) {
            $(panel).find('.fig.has-image .fig-img').each(function() {
                const img = this;
                const note = function() { figNote($(img).closest('.fig'), ''); };
                if (img.complete && img.naturalWidth) { if (!$(img).closest('.fig').find('.fig-size').text()) note(); }
                else img.addEventListener('load', note, { once: true });
            });
        }

        function loadStructuredParts(parts) {
            const $list = $(panels.structured).find('#partsList');
            const partsToLoad = Array.isArray(parts) ? parts : [];
            $(panels.structured).find('.deleted-part').remove();
            $list.find('.part').remove();

            if (!partsToLoad.length) {
                $(panels.structured).html(initialPanelMarkup.structured);
                nextIdx = initialPartCount;
                renumber();
                return;
            }

            const figureBase = document.getElementById('addCustomQuestionModal').dataset.figureBase;
            partsToLoad.forEach(function(part, index) {
                const html = makeBlankPartHtml(index)
                    .replace(/__LABEL__/g, letter(index));
                const $part = $(html.trim());
                const figure = part.existing_figure || '';
                const figureUrl = figure
                    ? figureBase.replace(/\/$/, '') + '/' + encodeURIComponent(figure)
                    : '';

                $part.find('input[name$="[id]"]').val(part.id || '');
                $part.find('input[name$="[existing_figure]"]').val(figure);
                $part.find('.part-marks').val(part.marks ?? '');
                $part.find('.part-text').val(part.question_text || '');
                $part.find('textarea[name$="[correct_answer]"]').val(part.correct_answer || '');
                $part.find('.part-diff').filter(function() {
                    return this.value === part.difficulty_level;
                }).prop('checked', true);
                $part.find('.part-bloom').filter(function() {
                    return this.value === part.bloom_level;
                }).prop('checked', true);
                $part.find('.fig-removed').val('0');
                $part.find('.fig')
                    .attr('data-saved', figure ? '1' : '0')
                    .attr('data-src', figureUrl)
                    .attr('data-name', figure);

                if (figureUrl) {
                    $part.find('.fig').addClass('has-image');
                    $part.find('.fig-img').attr('src', figureUrl);
                    $part.find('.fig-name').text(figure);
                }

                const templateElement = $list.find('#partTemplate')[0];
                if (templateElement) {
                    templateElement.parentNode.insertBefore($part[0], templateElement);
                } else {
                    $list.append($part);
                }
                updateChips($part);
            });

            nextIdx = partsToLoad.length;
            renumber();
            noteSavedFigures(panels.structured);
        }

        window.resetCustomQuestionBuilder = function() {
            Object.keys(panels).forEach(function(key) {
                panels[key].innerHTML = initialPanelMarkup[key];
            });
            activePanel = null;
            lastSingle = null;
            nextIdx = initialPartCount;
            $('#panelHost').empty();
            $('#clientError').addClass('d-none').text('');
            handleOptions();
        };
        window.loadCustomQuestionParts = loadStructuredParts;

        /* ───────── Init ───────── */

        $('input[name="question_type"]').on('change', handleOptions);
        $(document).on('change', 'input[name="correct_option"]', highlightCorrectOption);
        handleOptions();

        // Reload, so detached panels, deleted parts and picked figures are all reset together
        $('button[type="reset"]').on('click', function(e) {
            e.preventDefault();
            window.location.reload();
        });
    });
</script>

<script>
    (function () {
        const list = document.getElementById('questionList');
        if (!list) return;

        const url = @json(route('admin.academic.exams.questionPaper.reorder', $exam->id));
        const token = @json(csrf_token());
        const cards = () => Array.from(list.querySelectorAll(':scope > .question-card'));
        let saving = false;

        function refresh() {
            const all = cards();
            all.forEach(function (card, i) {
                card.querySelector('.question-serial').textContent = i + 1;
                card.querySelector('.question-up').disabled = i === 0;
                card.querySelector('.question-down').disabled = i === all.length - 1;
            });
        }

        // The "Add more questions" card stays last
        function place(ordered) {
            const addCard = list.querySelector(':scope > .add-q-card');
            ordered.forEach(card => list.insertBefore(card, addCard));
            refresh();
        }

        list.addEventListener('click', async function (e) {
            const btn = e.target.closest('.question-up, .question-down');
            if (!btn || saving) return;

            const before = cards();
            const after = [...before];
            const from = after.indexOf(btn.closest('.question-card'));
            const to = from + (btn.classList.contains('question-up') ? -1 : 1);
            if (to < 0 || to >= after.length) return;

            [after[from], after[to]] = [after[to], after[from]];
            saving = true;
            place(after);

            try {
                const response = await fetch(url, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify({ order: after.map(card => card.dataset.id) })
                });
                if (!response.ok) throw new Error('Save failed');

                // Keep the edit modal from sending back the old order
                after.forEach(function (card, i) {
                    card.querySelector('.editQuestionBtn').setAttribute('data-question_order', i + 1);
                });
            } catch (error) {
                place(before);
                alert('Could not save the order. Please reload and try again.');
            } finally {
                saving = false;
            }
        });

        refresh();
    })();
</script>

@endsection























































