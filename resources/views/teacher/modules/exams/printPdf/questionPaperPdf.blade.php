@extends('teacher.layouts.print')
@section('title', $exam->exam_title . ' - Question Paper')

@section('content')

<div class="print-panel">

    <div class="header-body">
        <div class="top-header d-flex align-items-start justify-content-between gap-2">

            <div style="width: 130px; flex-shrink: 0;">
                <div class="qp-logo" id="qpLogoLeftWrap">
                    <img id="qpLogoLeftImg" src="{{ asset('assets/admin/img/brand/icon.png') }}" alt="Left logo" style="max-width: 100%; max-height: 80px; object-fit: contain;">
                </div>
            </div>

            <div class="qp-header flex-grow-1 text-center">
                <h1 id="institute"></h1>
                <h2 id="university" class="d-none"></h2>
                <h2 id="degree" class="d-none"></h2>
                <h3 id="exam">
                    <span id="exam_name"></span><span id="semester"></span>
                </h3>
            </div>

            <div class="d-flex flex-column align-items-end text-end" style="width: 130px; flex-shrink: 0;">
                <div class="qp-logo" id="qpLogoRightWrap">
                    <img id="qpLogoRightImg" src="{{ asset('assets/admin/img/brand/logo.png') }}" alt="Right logo" style="max-width: 100%; max-height: 80px; object-fit: contain;">
                </div>
                <div id="tech_ini" class="teacher-ini fw-bold">
                    {{ $exam->course->teacher->first_name . ' ' . $exam->course->teacher->last_name }}
                </div>
            </div>

        </div>

        @php
        $duration = (int) $exam->exam_duration_min;
        $hours = intdiv($duration, 60);
        $mins = $duration % 60;

        $durationText = collect([
        $hours ? $hours . ' ' . Str::plural('hour', $hours) : null,
        $mins ? $mins . ' ' . Str::plural('min', $mins) : null,
        ])->filter()->implode(' ') ?: 'N/A';

        $totalMarks = rtrim(rtrim(number_format((float) $exam->total_marks, 2, '.', ''), '0'), '.');
        @endphp


        <div class="meta">
            <div class="duration-marks">
                <h6 id="durationRow"><strong>Duration:</strong> <span id="durationText">{{ $durationText }}</span></h6>
                <h6 id="marksRow"><strong>Full Marks:</strong> <span id="marksText">{{ $totalMarks }}</span></h6>
            </div>
            <div class="course-info">
                <h6 id="courseCodeRow"><strong>Course Code:</strong> <span id="courseCodeText">{{ $exam->course?->course_code ?? 'N/A' }}</span></h6>
                <h6 id="courseTitleRow"><strong>Course Title:</strong> <span id="courseTitleText">{{ $exam->course?->course_title ?? 'N/A' }}</span></h6>
            </div>
        </div>

        <div class="instructions">
            <p><strong>Do not write anything on the question paper.</strong></p>
            <p>There are <strong>7 (Seven)</strong> questions. Answer any <strong>5 (Five)</strong> of them.</p>
            <p>Figures in the right margin indicate marks</p>
        </div>

        @php
        $objectiveTypes = ['mcq_2', 'mcq_4'];

        $objective = $questions->whereIn('question_type', $objectiveTypes)->count();
        $structured = $questions->where('question_type', 'structured_question')->count();
        $subjective = $questions->count() - $objective - $structured;

        // For structured questions, count each part, since parts have their own level and Bloom
        $items = $questions->flatMap(fn ($q) => $q->question_type === 'structured_question'
        ? $q->parts
        : [$q]);

        $difficulty = $questions->countBy(fn ($i) => strtolower($i->difficulty_level ?? ''));
        $bloom = $questions->countBy(fn ($i) => strtolower($i->bloom_level ?? ''));
        @endphp

        <div class="question-count">
            <table>
                <tbody>
                    {{-- Question Type Count --}}
                    <tr id="qt_count" class="d-none">
                        <td colspan="2"><strong>Objective (MCQ)</strong> <strong>{{ $objective }}</strong></td>
                        <td colspan="2"><strong>Subjective (Theory)</strong> <strong>{{ $subjective }}</strong></td>
                        <td colspan="2"><strong>Structured</strong> <strong>{{ $structured }}</strong></td>
                    </tr>
                    {{-- Difficulty Count --}}
                    <tr id="diff_count" class="d-none">
                        @foreach (['easy', 'medium', 'hard'] as $level)
                        <td colspan="2"><strong>{{ ucfirst($level) }}</strong> <strong>{{ $difficulty->get($level, 0) }}</strong></td>
                        @endforeach
                    </tr>
                    {{-- Bloom Count --}}
                    <tr id="bloom_count">
                        @foreach (['remember', 'understand', 'apply', 'analyze', 'evaluate', 'create'] as $level)
                        <td><strong>{{ ucfirst($level) }}</strong> <strong>{{ $bloom->get($level, 0) }}</strong></td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="question-body">

        @foreach ($questions as $index => $question)
        @php $isStructured = $question->question_type === 'structured_question'; @endphp

        <div class="question">
            <div class="q-row">
                <div class="q-num">{{ $index + 1 }}.</div>

                <div class="q-body">
                    {{-- Structured questions without a main text get no heading line --}}
                    @if (!$isStructured || filled($question->question_text))
                    <div class="question-heading">
                        <div class="question-text">{!! nl2br(e($question->question_text)) !!}</div>
                        @unless ($isStructured)
                        <span class="marks">[ {{ rtrim(rtrim(number_format((float) $question->marks, 2, '.', ''), '0'), '.') }} ]</span>
                        @endunless
                    </div>
                    @endif

                    @if ($question->question_figure && is_file(public_path('assets/storage/question_figure/' . $question->question_figure)))
                    <img src="{{ asset('assets/storage/question_figure/' . $question->question_figure) }}" class="figure" alt="Question Figure">
                    @endif

                    @if (in_array($question->question_type, ['mcq_2', 'mcq_4']))
                    <table class="options">
                        @php $pdfOptions = collect(['i' => $question->option_a, 'ii' => $question->option_b, 'iii' => $question->option_c, 'iv' => $question->option_d])->filter(); @endphp
                        @foreach ($pdfOptions->chunk(2) as $optionRow)
                        <tr>
                            @foreach ($optionRow as $letter => $option)
                            <td><span class="option-label">{{ $letter }}.</span> {{ $option }}</td>
                            @endforeach
                        </tr>
                        @endforeach
                    </table>
                    @endif

                    @if ($isStructured && $question->parts->isNotEmpty())
                    <div class="parts">
                        @foreach ($question->parts as $part)
                        <div class="part q-row">
                            <div class="part-num">{{ chr(97 + $loop->index) }})</div>

                            <div class="q-body">
                                <div class="question-heading">
                                    <div class="question-text">{!! nl2br(e($part->question_text)) !!}</div>
                                    <span class="marks">[ {{ rtrim(rtrim(number_format((float) $part->marks, 2, '.', ''), '0'), '.') }} ]</span>
                                </div>

                                @if ($part->question_figure && is_file(public_path('assets/storage/question_figure/' . $part->question_figure)))
                                <img src="{{ asset('assets/storage/question_figure/' . $part->question_figure) }}" class="figure" alt="Part Figure">
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endif
                </div>
            </div>
        </div>
        @endforeach

    </div>

</div>

@endsection



@section('scripts')

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const bindTextOption = (checkboxId, inputId, targetId) => {
            const checkbox = document.getElementById(checkboxId);
            const input = document.getElementById(inputId);
            const target = document.getElementById(targetId);

            if (!checkbox || !input || !target) return;

            const update = () => {
                target.textContent = input.value;
            };

            const sync = () => {
                input.disabled = !checkbox.checked;
                target.classList.toggle('d-none', !checkbox.checked);
                if (checkbox.checked) update();
            };

            checkbox.addEventListener('change', sync);
            input.addEventListener('input', update);
            sync();
        };

        const bindMetaOption = (checkboxId, inputId, rowId, textId) => {
            const checkbox = document.getElementById(checkboxId);
            const input = document.getElementById(inputId);
            const row = document.getElementById(rowId);
            const text = document.getElementById(textId);

            if (!checkbox || !input || !row || !text) return;

            const sync = () => {
                input.disabled = !checkbox.checked;
                row.classList.toggle('d-none', !checkbox.checked);
                text.textContent = input.value;
            };

            checkbox.addEventListener('change', sync);
            input.addEventListener('input', sync);
            sync();
        };


        const bindLogoOption = (side) => {
            const get = (suffix = '') => document.getElementById(`qpLogo${side}${suffix}`);

            const checkbox = document.getElementById(`cheackQpLogo${side}`);
            const input = get()
                , wrap = get('Wrap')
                , img = get('Img')
                , error = get('Error')
                , reset = get('Reset')
                , width = get('Width')
                , height = get('Height');

            if (!checkbox || !input || !wrap || !img || !error || !reset || !width || !height) return;

            const defaultLogo = img.getAttribute('src');
            const allowedTypes = ['image/png', 'image/jpeg', 'image/webp', 'image/gif', 'image/svg+xml'];
            const maxSize = 2 * 1024 * 1024; // 2 MB

            const showError = (message) => {
                error.textContent = message;
                error.classList.toggle('d-none', !message);
            };

            // Empty field falls back to the default; values are kept within 20–130 px
            const toSize = (field) =>
                Math.min(130, Math.max(20, parseInt(field.value, 10) || Number(field.defaultValue)));

            const applySize = () => {
                img.style.width = `${toSize(width)}px`;
                img.style.height = `${toSize(height)}px`;
                img.style.maxHeight = 'none';
                img.style.objectFit = 'contain'; // never stretches the logo
            };

            const sync = () => {
                [input, width, height, reset].forEach((el) => el.disabled = !checkbox.checked);
                wrap.classList.toggle('d-none', !checkbox.checked);
            };

            [width, height].forEach((field) => {
                field.addEventListener('input', () => {
                    applySize();
                    reset.classList.remove('d-none');
                });
                // Correct the typed number once editing is finished
                field.addEventListener('change', () => field.value = toSize(field));
            });

            input.addEventListener('change', () => {
                const file = input.files[0];
                if (!file) return;

                if (!allowedTypes.includes(file.type) || file.size > maxSize) {
                    showError('Choose a PNG, JPG, WebP, GIF or SVG image up to 2 MB.');
                    input.value = '';
                    return;
                }

                const reader = new FileReader();
                reader.onload = () => {
                    img.src = reader.result;
                    reset.classList.remove('d-none');
                    showError('');
                };
                reader.onerror = () => showError('Could not read that file.');
                reader.readAsDataURL(file);
            });

            reset.addEventListener('click', () => {
                img.src = defaultLogo;
                input.value = '';
                width.value = width.defaultValue;
                height.value = height.defaultValue;
                applySize();
                reset.classList.add('d-none');
                showError('');
            });

            checkbox.addEventListener('change', sync);
            applySize();
            sync();
        };


        bindTextOption('cheackHeadingOne', 'headingOne', 'institute');
        bindTextOption('cheackHeadingTwo', 'headingTwo', 'university');
        bindTextOption('cheackHeadingThree', 'headingThree', 'degree');
        bindTextOption('cheackTeacherInitial', 'teacherInitial', 'tech_ini');

        bindMetaOption('cheackCourseTitle', 'courseTitle', 'courseTitleRow', 'courseTitleText');
        bindMetaOption('cheackCourseCode', 'courseCode', 'courseCodeRow', 'courseCodeText');
        bindMetaOption('cheackDuration', 'examDuration', 'durationRow', 'durationText');
        bindMetaOption('cheackMarks', 'total_marks', 'marksRow', 'marksText');

        bindLogoOption('Left');
        bindLogoOption('Right');

        const headingFourCheckbox = document.getElementById('cheackHeadingFour');
        const headingFourInput = document.getElementById('headingFour');
        const examHeading = document.getElementById('exam');
        const examName = document.getElementById('exam_name');
        const semester = document.getElementById('semester');

        const updateHeadingFour = () => {
            const value = headingFourInput.value.trim();
            const commaIndex = value.indexOf(',');

            if (commaIndex >= 0) {
                examName.textContent = value.slice(0, commaIndex).trim();
                semester.textContent = ', ' + value.slice(commaIndex + 1).trim();
                semester.classList.remove('d-none');
            } else {
                examName.textContent = value;
                semester.textContent = '';
                semester.classList.add('d-none');
            }
        };

        if (headingFourCheckbox && headingFourInput && examHeading && examName && semester) {
            const syncHeadingFour = () => {
                headingFourInput.disabled = !headingFourCheckbox.checked;
                examHeading.classList.toggle('d-none', !headingFourCheckbox.checked);
                if (headingFourCheckbox.checked) updateHeadingFour();
            };

            headingFourCheckbox.addEventListener('change', syncHeadingFour);
            headingFourInput.addEventListener('input', updateHeadingFour);
            syncHeadingFour();
        }

        const instructionCheckbox = document.getElementById('cheackInstruction');
        const instructionEditorElement = document.querySelector('.quill-editor-default');
        const instructionsOutput = document.querySelector('.instructions');

        if (instructionEditorElement && instructionsOutput && window.Quill) {
            const instructionEditor = new Quill(instructionEditorElement, {
                theme: 'snow'
                , modules: {
                    toolbar: [
                        ['bold', 'italic', 'underline']
                        , [{
                            list: 'ordered'
                        }, {
                            list: 'bullet'
                        }]
                    ]
                }
            });

            instructionEditor.on('text-change', function() {
                if (instructionCheckbox && instructionCheckbox.checked) {
                    instructionsOutput.innerHTML = instructionEditor.root.innerHTML;
                }
            });

            if (instructionCheckbox) {
                const syncInstructions = () => {
                    instructionsOutput.classList.toggle('d-none', !instructionCheckbox.checked);
                };

                instructionCheckbox.addEventListener('change', syncInstructions);
                syncInstructions();
            }
        } else if (instructionCheckbox && instructionsOutput) {
            instructionCheckbox.addEventListener('change', function() {
                instructionsOutput.classList.toggle('d-none', !instructionCheckbox.checked);
            });
        }

        const bindCountOption = (checkboxId, rowId) => {
            const checkbox = document.getElementById(checkboxId);
            const row = document.getElementById(rowId);

            if (!checkbox || !row) return;

            const sync = () => row.classList.toggle('d-none', !checkbox.checked);
            checkbox.addEventListener('change', sync);
            sync();
        };

        bindCountOption('cheackQtCount', 'qt_count');
        bindCountOption('cheackDiffCount', 'diff_count');
        bindCountOption('cheackBloomCount', 'bloom_count');

        const customizeButton = document.querySelector('.toggle-sidebar-btn');
        if (customizeButton) {
            customizeButton.addEventListener('click', function() {
                const isCollapsed = document.body.classList.contains('toggle-sidebar');
                customizeButton.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
            });
        }
    });

</script>

@endsection

