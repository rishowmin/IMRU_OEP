<form method="POST" action="{{ route('admin.academic.exams.questionPaper.library', $exam->id) }}" id="libraryQuestionFormEl">
    @csrf
    <div class="modal fade" id="addQuestionFromLibraryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">

                {{-- Header --}}
                <div class="modal-header bg-theme text-white py-3">
                    <h5 class="modal-title fw-semibold">
                        <i class="bi bi-journal-bookmark-fill me-2"></i>Add From Questions Bank
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>

                @if($questionLibrary->isEmpty())

                <div class="modal-body">
                    <div class="alert alert-info d-flex align-items-center gap-2 mb-0">
                        <i class="bi bi-info-circle-fill fs-5"></i>
                        <span>No active questions found in the library.</span>
                    </div>
                </div>

                @else

                {{-- Toolbar --}}
                <div class="bg-light border-bottom px-3 py-2">
                    <div class="row g-2 align-items-center">

                        <div class="col-md-5">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-theme border-theme text-light border-end-0">
                                    <i class="bi bi-search"></i>
                                </span>
                                <input type="text" id="librarySearch" class="form-control form-control-sm" placeholder="Search by question or topic...">
                            </div>
                        </div>

                        <div class="col-md-3">
                            <select id="libraryTypeFilter" class="form-select form-select-sm">
                                <option value="">All Question Types</option>
                                <option value="mcq_4">MCQ (4 Options)</option>
                                <option value="mcq_2">MCQ (2 Options)</option>
                                <option value="short_question">Short Question</option>
                                <option value="long_question">Long Question</option>
                                <option value="structured_question">Structured Question</option>
                            </select>
                        </div>

                        <div class="col-md-4 d-flex align-items-center justify-content-end gap-2">
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" id="selectAllLibrary">
                                <label class="form-check-label small fw-semibold text-secondary" for="selectAllLibrary">
                                    Select All Visible
                                </label>
                            </div>
                            <span class="badge rounded-pill text-bg-secondary" id="selectedCount">0 selected</span>
                        </div>

                    </div>
                </div>

                {{-- Question List --}}
                <div class="modal-body p-0" style="max-height: 480px; overflow-y: auto;">

                    {{-- No Results --}}
                    <div id="libraryNoResults" class="d-none text-center py-5 text-muted">
                        <i class="bi bi-search d-block mb-2" style="font-size: 2rem;"></i>
                        <p class="mb-0 small">No questions match your search or filter.</p>
                    </div>

                    {{-- Accordion --}}
                    <div class="accordion" id="libraryAccordion">

                        @foreach($questionLibrary as $topic => $questions)
                        @php $topicId = 'topic_' . Str::slug($topic); @endphp

                        <div class="accordion-item library-topic-group" data-topic="{{ strtolower($topic) }}">

                            {{-- Accordion Header --}}
                            <h2 class="accordion-header" id="heading_{{ $topicId }}">
                                <button class="accordion-button collapsed py-2 bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $topicId }}" aria-expanded="false" aria-controls="{{ $topicId }}">

                                    <div class="d-flex align-items-center gap-2 me-3 w-100">
                                        <i class="bi bi-folder2-open text-secondary" style="font-size: 13px;"></i>
                                        <span class="fw-bold text-secondary text-uppercase" style="font-size: 11px; letter-spacing: .05em;">
                                            {{ $topic }}
                                        </span>
                                        <span class="badge text-bg-secondary rounded-pill" style="font-size: 10px;" id="totalBadge_{{ $topicId }}">
                                            {{ $questions->count() }}
                                        </span>
                                        <span class="badge rounded-pill bg-theme d-none" style="font-size: 10px;" id="selectedBadge_{{ $topicId }}">
                                        </span>
                                    </div>

                                </button>
                            </h2>

                            {{-- Accordion Body --}}
                            <div id="{{ $topicId }}" class="accordion-collapse collapse" aria-labelledby="heading_{{ $topicId }}">

                                <div class="accordion-body p-0">

                                    @php
                                        $difficultyClasses = [
                                            'easy'   => 'bg-success-light text-success border-success',
                                            'medium' => 'bg-warning-light text-warning border-warning',
                                            'hard'   => 'bg-danger-light text-danger border-danger',
                                        ];
                                        $bloomClasses = collect(['remember','understand','apply','analyze','evaluate','create'])
                                            ->mapWithKeys(fn ($b) => [$b => "bg-$b-light text-$b border-$b"])->all();
                                        $typeBadges = [
                                            'mcq_2'               => ['MCQ 2',        'primary'],
                                            'mcq_4'               => ['MCQ 4',        'primary'],
                                            'short_question'      => ['Short Q.',     'primary'],
                                            'long_question'       => ['Long Q.',      'primary'],
                                            'structured_question' => ['Structured Q.', 'primary'],
                                        ];
                                    @endphp

                                    @foreach($questions as $lib)
                                    @php
                                        $isStructured = $lib->question_type === 'structured_question';
                                        $parts        = $isStructured ? $lib->parts : collect();
                                        $partsMarks   = (float) $parts->sum('marks');
                                        $fmtMarks     = fn ($m) => rtrim(rtrim(number_format((float) $m, 2, '.', ''), '0'), '.') ?: '0';

                                        // Search covers the question and all of its parts
                                        $searchText = strtolower($lib->question_text . ' ' . $parts->pluck('question_text')->implode(' '));
                                        [$typeLabel, $typeColor] = $typeBadges[$lib->question_type] ?? [ucfirst($lib->question_type), 'secondary'];
                                        $diff  = $lib->difficulty_level ?? 'medium';
                                        $bloom = $lib->bloom_level ?? 'remember';
                                    @endphp

                                    <div class="library-question-item border-bottom"
                                        data-question-type="{{ $lib->question_type }}"
                                        data-question-text="{{ $searchText }}"
                                        data-topic="{{ strtolower($topic) }}"
                                        data-topic-id="{{ $topicId }}"
                                        data-difficulty="{{ $diff }}">

                                        <label class="d-flex align-items-start gap-3 px-3 py-3 w-100" for="lib_{{ $lib->id }}" style="cursor: pointer;">

                                            <input class="form-check-input flex-shrink-0 mt-1 library-checkbox" type="checkbox"
                                                name="library_question_ids[]" id="lib_{{ $lib->id }}" value="{{ $lib->id }}"
                                                data-topic-id="{{ $topicId }}">

                                            <div class="w-100">
                                                <p class="mb-2 fw-semibold text-dark" style="font-size: 13px; line-height: 1.5;">
                                                    {!! nl2br(e($lib->question_text)) !!}
                                                </p>

                                                {{-- Meta badges --}}
                                                <div class="d-flex flex-wrap gap-1 mb-2">
                                                    <span class="badge rounded-pill bg-{{ $typeColor }}-light text-{{ $typeColor }} border border-{{ $typeColor }}" style="font-size: 11px;">{{ $typeLabel }}</span>

                                                    <span class="badge rounded-pill border {{ $difficultyClasses[$diff] ?? $difficultyClasses['medium'] }}" style="font-size: 11px;">{{ ucfirst($diff) }}</span>
                                                    <span class="badge rounded-pill border {{ $bloomClasses[$bloom] ?? $bloomClasses['remember'] }}" style="font-size: 11px;">{{ ucfirst($bloom) }}</span>

                                                    @if($isStructured)
                                                        <span class="badge rounded-pill bg-secondary-light border border-theme text-theme" style="font-size: 11px;">
                                                            <i class="bi bi-diagram-3 me-1"></i>{{ $parts->count() }} part{{ $parts->count() != 1 ? 's' : '' }}
                                                            · {{ $fmtMarks($partsMarks) }} mark{{ $partsMarks != 1 ? 's' : '' }}
                                                        </span>
                                                    @endif

                                                    @if($lib->question_figure)
                                                        <span class="badge rounded-pill bg-warning-subtle text-warning border border-warning-subtle" style="font-size: 11px;">
                                                            <i class="bi bi-image me-1"></i>Has Figure
                                                        </span>
                                                    @endif
                                                </div>

                                                {{-- Structured parts preview --}}
                                                @if($isStructured)
                                                    @if($parts->isNotEmpty())
                                                    <div class="border rounded bg-body-tertiary mb-2">
                                                        @foreach($parts as $i => $part)
                                                        @php
                                                            $pd = $part->difficulty_level ?? 'medium';
                                                            $pb = $part->bloom_level ?? 'remember';
                                                        @endphp
                                                        <div class="d-flex align-items-start gap-2 px-2 py-2 {{ !$loop->last ? 'border-bottom' : '' }}" style="font-size: 12px;">
                                                            <span class="badge bg-theme text-light flex-shrink-0">{{ chr(97 + $i) }}</span>
                                                            <div class="flex-grow-1">
                                                                <div>{!! nl2br(e($part->question_text)) !!}</div>
                                                                <div class="d-flex flex-wrap gap-1 mt-1">
                                                                    <span class="badge rounded-pill border {{ $difficultyClasses[$pd] ?? $difficultyClasses['medium'] }}" style="font-size: 10px;">{{ ucfirst($pd) }}</span>
                                                                    <span class="badge rounded-pill border {{ $bloomClasses[$pb] ?? $bloomClasses['remember'] }}" style="font-size: 10px;">{{ ucfirst($pb) }}</span>
                                                                    @if($part->question_figure)
                                                                        <span class="badge rounded-pill bg-warning-subtle text-warning border border-warning-subtle" style="font-size: 10px;"><i class="bi bi-image me-1"></i>Figure</span>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                            <span class="badge rounded-pill bg-secondary-light border border-theme text-theme flex-shrink-0" style="font-size: 10px;">
                                                                {{ $fmtMarks($part->marks) }} mark{{ $part->marks != 1 ? 's' : '' }}
                                                            </span>
                                                        </div>
                                                        @endforeach
                                                    </div>
                                                    @else
                                                    <div class="small text-danger mb-2">
                                                        <i class="bi bi-exclamation-triangle me-1"></i>This structured question has no parts.
                                                    </div>
                                                    @endif
                                                @endif

                                                {{-- Answer / evaluation --}}
                                                @if(!$isStructured && $lib->correct_answer)
                                                    <div class="d-flex align-items-baseline gap-3 text-success" style="font-size: 12px;">
                                                        <span class="badge rounded-pill border text-bg-success" style="font-size: 11px;">
                                                            <i class="bi bi-check-circle-fill me-1"></i>Correct Answer
                                                        </span>
                                                        <span>{{ $lib->correct_answer }}</span>
                                                    </div>
                                                @else
                                                    <div class="d-flex align-items-center gap-1 text-secondary" style="font-size: 12px;">
                                                        <i class="bi bi-pencil-fill"></i>
                                                        <span>Manual Evaluation</span>
                                                    </div>
                                                @endif
                                            </div>
                                        </label>
                                    </div>
                                    @endforeach

                                </div>
                            </div>

                        </div>
                        @endforeach

                    </div>
                    {{-- end accordion --}}

                </div>
                {{-- end modal-body --}}

                {{-- Footer --}}
                <div class="modal-footer justify-content-between border-top bg-light py-2">
                    <small class="text-muted">
                        <i class="bi bi-list-ul me-1"></i>
                        <span id="visibleCount">{{ $questionLibrary->flatten()->count() }}</span> question(s) shown
                    </small>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle me-1"></i>Cancel
                        </button>
                        <button type="submit" class="btn btn-sm btn-theme" id="librarySubmitBtn" disabled>
                            <i class="bi bi-plus-circle me-1"></i>
                            Add Selected &nbsp;<span class="badge text-bg-light" id="submitCount">0</span>
                        </button>
                    </div>
                </div>

                @endif

            </div>
        </div>
    </div>

</form>

