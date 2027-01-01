@extends('admin.layouts.app')
@section('title', 'View AI Exam Set')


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
                                <i class="bi bi-stars"></i>
                                <span class="ms-1">@yield('title')</span>
                            </h1>
                            <nav style="--bs-breadcrumb-divider: '•';">
                                <ol class="breadcrumb mb-0">
                                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i class="bi bi-house"></i></a></li>
                                    <li class="breadcrumb-item"><a href="{{ route('admin.academic.aiExamSets.index') }}">Exam Sets by AI</a></li>
                                    <li class="breadcrumb-item active">
                                        @yield('title')
                                    </li>
                                </ol>
                            </nav>
                        </div>
                        <div class="card-header-right d-flex align-items-center gap-2">
                            @if(!$examSet->published_exam_id)
                            <form action="{{ route('admin.academic.aiExamSets.destroy', $examSet) }}" method="POST" onsubmit="return confirm('Delete this exam set?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i>Delete</button>
                            </form>
                            @endif

                            <a href="{{ route('admin.academic.aiExamSets.index') }}" class="btn btn-outline-theme btn-sm">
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

<section class="section">

    <div class="row g-3 mb-3">

        <div class="col-md-4">

            {{-- Exam details --}}
            <div class="card border shadow-sm mb-3 overflow-hidden">
                <div class="card-body bg-theme-gradient">
                    <h5 class="text-light fw-bold mb-1 text-truncate" title="{{ $examSet->exam_title }}"><span>{{ $examSet->exam_title }}</span></h5>

                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge bg-theme font-monospace">{{ $examSet->exam_code ?? 'N/A' }}</span>

                        @php
                        $examStatus = $examSet->status ?? 'N/A';

                        [$badgeClass] = match ($examStatus) {
                        'draft' => ['bg-warning text-dark'],
                        'active' => ['bg-success'],
                        'archived' => ['bg-info'],
                        default => ['bg-secondary'],
                        };
                        @endphp
                        <span class="badge {{ $badgeClass }} font-monospace">{{ ucfirst($examStatus) }}</span>
                    </div>

                    <div class="text-light small">
                        <small><i class="bi bi-clock-history me-1"></i>Created {{ $examSet->created_at?->diffForHumans() ?? '—' }}</small>
                    </div>
                </div>

                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex align-items-center justify-content-between gap-2">
                        <span class="text-body-secondary w-50"><i class="bi bi-journal-text me-2"></i>Topic</span>
                        <span class="fw-semibold text-truncate" title="{{ $examSet->topic }}">{{ $examSet->topic ?? 'N/A' }}</span>
                    </li>
                    <li class="list-group-item d-flex align-items-center justify-content-between gap-2">
                        <span class="text-body-secondary w-50"><i class="bi bi-patch-question me-2"></i>Question Type</span>
                        <span class="fw-semibold">{{ ucfirst($examSet->question_type) }}</span>
                    </li>
                    <li class="list-group-item d-flex align-items-center justify-content-between gap-2">
                        <span class="text-body-secondary w-50"><i class="bi bi-list-ol me-2"></i>Total Questions</span>
                        <span class="fw-semibold">{{ $examSet->total_questions }}</span>
                    </li>
                    <li class="list-group-item d-flex align-items-center justify-content-between gap-2">
                        <span class="text-body-secondary w-50"><i class="bi bi-stopwatch me-2"></i>Duration</span>
                        <span class="fw-semibold">{{ $examSet->duration_minutes }} mins</span>
                    </li>
                    <li class="list-group-item d-flex align-items-center justify-content-between gap-2">
                        <span class="text-body-secondary w-50"><i class="bi bi-award me-2"></i>Total Marks</span>
                        <span class="fw-semibold">{{ $examSet->total_marks }}</span>
                    </li>
                    <li class="list-group-item d-flex align-items-center justify-content-between gap-2">
                        <span class="text-body-secondary w-50"><i class="bi bi-book me-2"></i>Syllabus</span>
                        @php
                        $syllabusFileNames = collect($examSet->syllabus_files ?? [])
                        ->map(fn ($file) => is_array($file) ? ($file['name'] ?? '') : $file)
                        ->filter(fn ($fileName) => is_string($fileName) && $fileName !== '')
                        ->values();
                        @endphp
                        @if($syllabusFileNames->isNotEmpty())
                        <span title="{{ $syllabusFileNames->implode(', ') }}">{{ $syllabusFileNames->count() }} Files</span>
                        @else
                        <span>No Files</span>
                        @endif
                    </li>
                </ul>

                <div class="card-footer ai-reasoning-box">
                    {{-- AI Reasoning --}}
                    @if($examSet->ai_reasoning)
                    <div class="small">
                        <div class="d-flex align-items-center text-primary gap-2 mb-1">
                            <i class="bi bi-stack"></i>
                            <strong>AI Selection Reasoning</strong>
                        </div>
                        <p class="mb-0 small text-muted">{{ $examSet->ai_reasoning }}</p>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Question Distribution --}}
            <div class="card mb-3">

                <div class="card-header">
                    <div class="d-flex align-item-center justify-content-between">
                        <h6 class="card-title p-0 m-0">
                            <i class="bi bi-percent text-theme me-1"></i>
                            Question Distribution
                        </h6>
                    </div>
                </div>

                <div class="card-body">

                    {{-- Question type --}}
                    @php
                    $typeCounts = $questions->groupBy('question_type')->map->count();
                    $typeTotal = max($questions->count(), 1);

                    // Each row: label, color, and which real question types it counts
                    $rowDefs = [
                    'objective' => ['label' => 'Objective', 'color' => 'info', 'types' => ['mcq_4', 'mcq_2']],
                    'subjective' => ['label' => 'Subjective', 'color' => 'primary', 'types' => ['short_question', 'long_question']],
                    'mcq_4' => ['label' => 'MCQ (4 options)', 'color' => 'info', 'types' => ['mcq_4']],
                    'mcq_2' => ['label' => 'MCQ (2 options)', 'color' => 'primary', 'types' => ['mcq_2']],
                    'short_question' => ['label' => 'Short Question', 'color' => 'info', 'types' => ['short_question']],
                    'long_question' => ['label' => 'Long Question', 'color' => 'primary', 'types' => ['long_question']],
                    ];

                    // Which rows to show for each exam set type
                    $visibleRows = match ($examSet->question_type) {
                    'objective' => ['mcq_4', 'mcq_2'],
                    'subjective' => ['short_question', 'long_question'],
                    'mcq_4' => ['mcq_4'],
                    'mcq_2' => ['mcq_2'],
                    'short_question' => ['short_question'],
                    'long_question' => ['long_question'],
                    default => ['objective', 'subjective'], // All
                    };
                    @endphp

                    <h6 class="small text-uppercase text-muted fw-bold mb-2">By Question Type</h6>
                    @foreach($visibleRows as $key)
                    @php
                    $row = $rowDefs[$key];
                    $count = collect($row['types'])->sum(fn ($t) => $typeCounts[$t] ?? 0);
                    $pct = round(($count / $typeTotal) * 100);
                    @endphp
                    <div class="mb-2">
                        <div class="d-flex justify-content-between mb-1">
                            <small class="text-{{ $row['color'] }} fw-semibold">{{ $row['label'] }}</small>
                            <small class="text-muted">{{ $count }} ({{ $pct }}%)</small>
                        </div>
                        <div class="progress" style="height:6px">
                            <div class="progress-bar bg-{{ $row['color'] }}" style="width:{{ $pct }}%"></div>
                        </div>
                    </div>
                    @endforeach

                    <hr class="my-3">

                    {{-- Difficulty --}}
                    @php $breakdown = $examSet->difficulty_breakdown; @endphp
                    <h6 class="small text-uppercase text-muted fw-bold mb-2">By Difficulty</h6>
                    @foreach(['easy'=>'success','medium'=>'warning','hard'=>'danger'] as $diff=>$color)
                    <div class="mb-2">
                        <div class="d-flex justify-content-between mb-1">
                            <small class="text-{{ $color }} fw-semibold">{{ ucfirst($diff) }}</small>
                            <small class="text-muted">{{ $breakdown[$diff]['count'] }} ({{ $breakdown[$diff]['pct'] }}%)</small>
                        </div>
                        <div class="progress" style="height:6px">
                            <div class="progress-bar bg-{{ $color }}" style="width:{{ $breakdown[$diff]['pct'] }}%"></div>
                        </div>
                    </div>
                    @endforeach

                    @php
                    $bloomLabels = [
                    'remember' => 'Remember',
                    'understand' => 'Understand',
                    'apply' => 'Apply',
                    'analyze' => 'Analyze',
                    'evaluate' => 'Evaluate',
                    'create' => 'Create',
                    ];
                    $bloomColors = [
                    'remember' => 'remember',
                    'understand' => 'understand',
                    'apply' => 'apply',
                    'analyze' => 'analyze',
                    'evaluate' => 'evaluate',
                    'create' => 'create',
                    ];
                    $bloomQuestionCounts = $questions->whereNotNull('bloom_level')->groupBy('bloom_level')->map->count();
                    $bloomTotal = $bloomQuestionCounts->sum();
                    @endphp
                    @if($bloomTotal > 0)
                    <hr class="my-3">
                    <h6 class="small text-uppercase text-muted fw-bold mb-2">By Bloom's Taxonomy</h6>
                    @foreach($bloomLabels as $level => $label)
                    @php
                    $count = $bloomQuestionCounts[$level] ?? 0;
                    $target = $examSet->{$level . '_count'} ?? $count;
                    $pct = round($count / max($bloomTotal, 1) * 100);
                    @endphp
                    <div class="mb-2">
                        <div class="d-flex justify-content-between mb-1">
                            <small class="text-{{ $bloomColors[$level] }} fw-semibold">{{ $label }}</small>
                            <small class="text-muted">{{ $count }} / {{ $target }} ({{ $pct }}%)</small>
                        </div>
                        <div class="progress" style="height:6px">
                            <div class="progress-bar bg-{{ $bloomColors[$level] }}" style="width:{{ $pct }}%"></div>
                        </div>
                    </div>
                    @endforeach
                    @endif
                </div>

                <div class="card-footer py-2">
                    <div class="d-flex justify-content-between">
                        <small class="text-muted">Total Marks</small>
                        <small class="fw-semibold">
                            @if($examSet->status === 'active' && !$examSet->published_exam_id)
                            <span id="liveTotalMarks">{{ $examSet->total_marks }}</span> marks
                            @else
                            {{ $examSet->total_marks }} marks
                            @endif
                        </small>
                    </div>
                    <div class="d-flex justify-content-between">
                        <small class="text-muted">Duration</small>
                        <small class="fw-semibold">{{ $examSet->duration_minutes }} mins</small>
                    </div>
                </div>

            </div>

            {{-- Exam Status --}}
            <div class="card mb-0">

                <div class="card-header">
                    <div class="d-flex align-item-center justify-content-between">
                        <h6 class="card-title p-0 m-0">
                            <i class="bi bi-check-circle text-theme me-1"></i>
                            Exam Status
                        </h6>
                    </div>
                </div>

                @if(!$examSet->published_exam_id)
                <div class="card-body">
                    <form action="{{ route('admin.academic.aiExamSets.status', $examSet) }}" method="POST">
                        @csrf @method('PATCH')
                        <div class="mb-2">
                            <select name="status" class="form-select form-select-sm">
                                @foreach(['draft','active','archived'] as $s)
                                <option value="{{ $s }}" {{ $examSet->status === $s ? 'selected' : '' }}>
                                    {{ ucfirst($s) }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <button class="btn btn-sm btn-outline-primary w-100">Update Status</button>
                    </form>
                </div>
                @endif

            </div>

            {{-- ✅ CASE 1: Active + not published → show Publish form --}}
            @if($examSet->status === 'active' && !$examSet->published_exam_id)
            <div class="card border-0 shadow-sm mt-3 mb-0 publish-card">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <h6 class="fw-bold mb-0 text-success">
                            <i class="bi bi-check2-circle text-theme"></i>
                            Publish as Exam
                        </h6>
                    </div>
                    <p class="text-muted small mb-3">
                        Select a course. The system will automatically create an exam
                        and copy all <strong>{{ $examSet->total_questions }} questions</strong> into it.
                    </p>
                    <form action="{{ route('admin.academic.aiExamSets.publish', $examSet) }}" method="POST" id="publishExamForm">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label fw-semibold small">Course <span class="text-danger">*</span></label>
                            <select name="course_id" class="form-select form-select-sm" required>
                                <option value="">— Select Course —</option>
                                @foreach($courseList as $course)
                                <option value="{{ $course->id }}">[{{ $course->course_code }}] - {{ $course->course_title }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-2">
                            <label class="form-label fw-semibold small">Exam Date</label>
                            <input type="date" name="exam_date" class="form-control form-control-sm" value="{{ now()->toDateString() }}">
                        </div>

                        <div class="mb-2">
                            <label class="form-label fw-semibold small">Exam Time <small class="text-muted ms-1">[Start - End]</small></label>
                            <div class="input-group">
                                <input type="time" name="start_time" class="form-control form-control-sm" value="10:00">
                                <input type="time" name="end_time" class="form-control form-control-sm" value="12:00">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Total Q. for Exam</label>
                            <input type="number" name="total_questions" class="form-control form-control-sm" min="1" max="{{ $examSet->total_questions }}">
                            <small class="text-muted">{{ $examSet->total_questions }} questions generated</small>
                        </div>

                        <button type="button" class="btn btn-success btn-sm w-100 fw-semibold" id="openPublishModal">
                            <i class="bi bi-rocket-takeoff me-1"></i> Publish Exam
                        </button>
                    </form>
                </div>
            </div>

            {{-- ✅ CASE 2: Already published → show link --}}
            @elseif($examSet->published_exam_id)
            <div class="card border-0 shadow-sm mt-3 mb-0 published-card">
                <div class="card-body text-center py-4">
                    <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#0d6efd" stroke-width="1.5" class="mb-2">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" />
                        <polyline points="22 4 12 14.01 9 11.01" />
                    </svg>
                    <p class="fw-bold text-primary mb-1">Published Successfully</p>
                    <p class="text-muted small mb-3">
                        This AI set is live in the exam system with all questions copied.
                    </p>
                    <a href="{{ route('admin.academic.exams.questionPaper', $examSet->published_exam_id) }}" class="btn btn-sm btn-primary w-100">
                        View Exam Paper →
                    </a>
                </div>
            </div>

            {{-- CASE 3: Draft → prompt to activate --}}
            @else
            <div class="card border-0 shadow-sm bg-light mt-3 mb-0">
                <div class="card-body text-center py-4">
                    <p class="text-muted small mb-0">
                        Set status to <strong>Active</strong> above to publish this exam to a course.
                    </p>
                </div>
            </div>
            @endif
        </div>









        <div class="col-lg-8">

            @php
            $editable = $examSet->status === 'active' && !$examSet->published_exam_id;

            $typeMap = [
            'mcq_4' => ['MCQ (4)', 'bi-ui-radios-grid'],
            'mcq_2' => ['MCQ (2)', 'bi-ui-radios'],
            'short_question' => ['Short Q.', 'bi-text-left'],
            'long_question' => ['Long Q.', 'bi-text-paragraph'],
            ];
            $difficultyColors = ['easy' => 'success', 'medium' => 'warning', 'hard' => 'danger'];
            $pill = fn ($color, $extra = '') => "badge rounded-pill bg-{$color}-light text-{$color} border border-{$color} {$extra}";
            $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
            @endphp

            @if($editable)
            <form id="marksForm" action="{{ route('admin.academic.aiExamSets.updateMarks', $examSet) }}" method="POST">
                @csrf
                @endif

                <div class="card mb-0">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <div class="card-header-left">
                            <h6 class="card-title p-0 m-0 fs-6">
                                <i class="bi bi-list-check text-theme me-1"></i>
                                AI-Generated Questions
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

                            <div id="question-list" class="d-flex flex-column gap-3">
                                @forelse($questions as $question)
                                @php
                                [$typeLabel, $typeIcon] = $typeMap[$question->question_type] ?? ['Question', 'bi-patch-question'];
                                $diff = $difficultyColors[$question->difficulty_level] ?? 'danger';
                                $bloom = $question->bloom_level;
                                $isMcq = in_array($question->question_type, ['mcq_2', 'mcq_4']);
                                $options = ['A' => $question->option_a, 'B' => $question->option_b, 'C' => $question->option_c, 'D' => $question->option_d];
                                $marks = (float) ($question->marks ?? 1);
                                @endphp

                                <div class="card border shadow-sm overflow-hidden mb-0 question-card" data-id="{{ $question->id }}" data-difficulty="{{ $question->difficulty_level }}" data-type="{{ $question->question_type }}">

                                    {{-- Header --}}
                                    <div class="card-header bg-body-tertiary d-flex flex-wrap align-items-center gap-2 py-2">
                                        <div class="selection-check">
                                            <div class="form-check">
                                                <input class="form-check-input q-selector" type="checkbox" name="selected_questions[]" value="{{ $question->id }}" aria-label="Select question {{ $loop->iteration }}">
                                            </div>
                                        </div>

                                        <div class="question-serial">{{ $loop->iteration }}</div>

                                        @if($editable)
                                        <div class="input-group input-group-sm w-auto">
                                            <span class="input-group-text"><i class="bi bi-award"></i></span>
                                            <input type="number" name="marks[{{ $question->id }}]" class="form-control marks-input text-end" style="width: 70px;" value="{{ $marks }}" min="0" max="100" step="0.5" data-original="{{ $marks }}" oninput="recalcTotal()" aria-label="Marks for question {{ $loop->iteration }}">
                                            <span class="input-group-text">marks</span>
                                        </div>
                                        @else
                                        <span class="badge rounded-pill bg-secondary-light border border-theme text-theme">
                                            <i class="bi bi-award me-1"></i>{{ $fmt($marks) }} mark{{ $marks != 1 ? 's' : '' }}
                                        </span>
                                        @endif

                                        @if(!empty($question->evaluation_type))
                                        <span class="badge rounded-pill bg-secondary-light border border-theme text-theme">
                                            <i class="bi {{ $question->evaluation_type === 'automatic' ? 'bi-lightning-charge' : 'bi-person-check' }} me-1"></i>{{ ucfirst($question->evaluation_type) }}
                                        </span>
                                        @endif

                                        <div class="ms-auto">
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
                                                    <a href="javascript:void(0)" class="btn btn-sm btn-outline-primary bg-primary-light border-primary" title="Replace Question with AI" aria-label="Replace Question with AI">
                                                        <i class="bi bi-star"></i>
                                                    </a>
                                                    <a href="javascript:void(0)" class="btn btn-sm btn-outline-warning bg-warning-light border-warning editQuestionBtn" data-bs-toggle="modal" data-bs-target="#aiQuestionModal" title="Edit" aria-label="Edit question">
                                                        <i class="bi bi-pencil-square"></i>
                                                    </a>
                                                    <a href="javascript:void(0)" class="btn btn-sm btn-outline-danger bg-danger-light border-danger deleteBtn" data-bs-toggle="modal" data-bs-target="#delete_modal" title="Delete" aria-label="Delete question">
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
                                                    @if($bloom)
                                                    <div class="flex-fill small">
                                                        <div class="small text-uppercase text-body-secondary fw-bold">Bloom</div>
                                                        <span class="{{ $pill($bloom, 'w-100') }}">{{ ucfirst($bloom) }}</span>
                                                    </div>
                                                    @endif
                                                </div>

                                                <span class="position-absolute bottom-0 start-0 w-100 border-bottom d-md-none"></span>
                                                <span class="position-absolute top-0 end-0 h-100 border-end d-none d-md-block"></span>
                                            </div>

                                            {{-- Content --}}
                                            <div class="col-12 col-md-9 p-3">
                                                <h6 class="fw-semibold mb-0">{!! nl2br(e($question->question_text)) !!}</h6>

                                                @if(!empty($question->question_figure))
                                                <div class="ratio ratio-16x9 w-75 mx-auto mt-3 border rounded bg-body-tertiary">
                                                    <img src="{{ asset('assets/storage/question_figure/' . $question->question_figure) }}" alt="Question figure" class="object-fit-contain p-2">
                                                </div>
                                                @endif

                                                @if($isMcq)
                                                <div class="row g-2 mt-1">
                                                    @foreach($options as $letter => $option)
                                                    @if($option !== null && $option !== '')
                                                    @php $isCorrect = $question->correct_answer === $option; @endphp
                                                    <div class="col-12 col-md-6">
                                                        <div class="d-flex align-items-baseline gap-2 rounded border px-3 py-2 small h-100 {{ $isCorrect ? 'border-success bg-success-subtle' : 'border-theme bg-body-tertiary' }}">
                                                            <span class="badge text-light {{ $isCorrect ? 'bg-success' : 'bg-theme' }}">{{ $letter }}</span>
                                                            <span class="flex-grow-1 {{ $isCorrect ? 'fw-semibold' : '' }}">{{ $option }}</span>
                                                            @if($isCorrect)
                                                            <i class="bi bi-check-circle-fill text-success" title="Correct answer"></i>
                                                            @endif
                                                        </div>
                                                    </div>
                                                    @endif
                                                    @endforeach
                                                </div>
                                                @endif
                                            </div>

                                        </div>
                                    </div>
                                </div>
                                @empty
                                <div class="card add-q-card text-center mb-0">
                                    <div class="card-body py-5 text-body-secondary">
                                        <i class="bi bi-inbox display-5 d-block mb-2"></i>
                                        <h6 class="fw-bold mb-0">No questions found in this exam set.</h6>
                                    </div>
                                </div>
                                @endforelse
                            </div>

                        </div>
                    </div>

                    @if($editable)
                    <div class="card-footer d-flex align-items-center justify-content-between">
                        <small class="text-muted">
                            <i class="bi bi-info-circle me-1"></i>
                            Adjust marks per question then save before publishing.
                        </small>
                        <button type="submit" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-floppy me-1"></i> Save Marks
                        </button>
                    </div>
                    @endif

                </div>

                @if($editable)
            </form>
            @endif
        </div>

    </div>

</section>

@include('admin.layouts.common.createExamModal')
@include('admin.layouts.common.deleteModal')
{{-- @include('admin.academic.aiExamSets.questionModal.aiQuestionModal') --}}

@endsection



@section('scripts')

<script>
    (function() {
        const state = {
            type: ''
            , difficulty: ''
        };
        const groups = {
            objective: ['mcq_4', 'mcq_2']
            , subjective: ['short_question', 'long_question']
        , };
        const buttons = document.querySelectorAll('[data-group]');

        function matchesType(cardType) {
            if (!state.type) return true;
            return (groups[state.type] || [state.type]).includes(cardType);
        }

        function applyFilters() {
            document.querySelectorAll('#question-list .question-card').forEach(card => {
                const ok = matchesType(card.dataset.type) &&
                    (!state.difficulty || card.dataset.difficulty === state.difficulty);
                card.style.display = ok ? '' : 'none';
            });

            buttons.forEach(btn => {
                const g = btn.dataset.group;
                const active = g === 'all' ?
                    !state.type && !state.difficulty :
                    state[g] === btn.dataset.value;
                btn.classList.toggle('active', active);
            });
        }

        buttons.forEach(btn => btn.addEventListener('click', () => {
            const g = btn.dataset.group;
            if (g === 'all') {
                state.type = state.difficulty = '';
            } else {
                // click again to deselect
                state[g] = state[g] === btn.dataset.value ? '' : btn.dataset.value;
            }
            applyFilters();
        }));
    })();

</script>

<script>
    // Open modal only after basic validation passes
    document.getElementById('openPublishModal').addEventListener('click', function() {
        const form = document.getElementById('publishExamForm');

        // Trigger native HTML5 validation first
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        // Open the confirmation modal
        const modal = new bootstrap.Modal(document.getElementById('createExam_modal'));
        modal.show();
    });

    // When user confirms in modal — submit the real form
    document.getElementById('confirmPublishBtn').addEventListener('click', function() {
        // Show loading state
        this.disabled = true;
        this.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Creating...';

        document.getElementById('publishExamForm').submit();
    });

</script>

<script>
    // Live total marks counter
    function recalcTotal() {
        const inputs = document.querySelectorAll('.marks-input');
        let total = 0;
        inputs.forEach(input => {
            total += parseFloat(input.value) || 0;
        });
        const el = document.getElementById('liveTotalMarks');
        if (el) el.textContent = total.toFixed(total % 1 === 0 ? 0 : 1);
    }

    // Highlight changed marks inputs
    document.querySelectorAll('.marks-input').forEach(input => {
        input.addEventListener('input', function() {
            const original = parseFloat(this.dataset.original);
            const current = parseFloat(this.value);
            this.classList.toggle('border-warning', current !== original);
            this.classList.toggle('text-warning', current !== original);
        });
    });

</script>

{{-- Select All (acts on the questions visible under the current filter) --}}
<script>
    (function() {
        const button = document.getElementById('selectAllQuestions');
        const list = document.getElementById('question-list');
        const label = button.querySelector('.select-all-label');

        const visible = () => [...list.querySelectorAll('.question-card')]
            .filter(card => card.style.display !== 'none')
            .map(card => card.querySelector('.q-selector'));

        const sync = () => {
            const boxes = visible();
            label.textContent = boxes.length && boxes.every(b => b.checked) ? 'Clear All' : 'Select All';
        };

        button.addEventListener('click', () => {
            const boxes = visible();
            const check = !boxes.every(b => b.checked);
            boxes.forEach(b => b.checked = check);
            sync();
        });

        list.addEventListener('change', sync);
        document.querySelectorAll('[data-group]').forEach(b => b.addEventListener('click', () => setTimeout(sync)));
    })();

</script>






@endsection

