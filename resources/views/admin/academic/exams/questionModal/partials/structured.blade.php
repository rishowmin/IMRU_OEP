<div class="row g-3">

    <div class="col-12">
        {{-- Parts (structured only) --}}
        <div id="parts_section">

            <div class="row mb-3">
                <div class="col-12">
                    <label for="question_text" class="form-label fw-semibold small mb-1">
                        <span>Instruction</span>
                        <small class="text-muted fw-normal">(optional)</small>
                    </label>

                    <textarea class="form-control @error('question_text') is-invalid @enderror" id="question_text" name="question_text" placeholder="Shared instruction or scenario for all parts, if any" rows="2">{{ old('question_text', $question->question_text ?? '') }}</textarea>
                    @error('question_text')
                    <div class="invalid-feedback d-block"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>
                    @enderror
                </div>
            </div>


            <div class="block-title">Parts</div>
            <div class="block-help">
                Each part has its own marks, difficulty, Bloom's level and figure. The question's total marks, difficulty and Bloom's level are worked out from the parts when you save.
            </div>

            @error('parts')
            <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>
            @enderror

            <div id="partsList">
                @foreach($partItems as $i => $p)
                @php
                $tpl = !empty($p['__tpl']);
                $idx = $tpl ? '__IDX__' : $i;
                $label = $tpl ? '__LABEL__' : chr(97 + $i);
                $name = "parts[{$idx}]";
                $errKey = "parts.{$idx}";
                $diff = $p['difficulty_level'] ?? 'medium';
                $bloom = $p['bloom_level'] ?? 'understand';
                $figure = $p['existing_figure'] ?? '';
                $figShown = $figure && empty($p['remove_figure']);
                $figSrc = $figure ? $figureBase . '/' . $figure : '';
                $hasAnswer = filled($p['correct_answer'] ?? '');
                $marksVal = (float) ($p['marks'] ?? 0);
                $marksText = $marksVal > 0 ? rtrim(rtrim(number_format($marksVal, 2, '.', ''), '0'), '.') . ($marksVal === 1.0 ? ' mark' : ' marks') : 'No marks';
                $diffText = $difficultyLevels[$diff] ?? ucfirst($diff);
                $bloomText = $bloomLevels[$bloom]['label'] ?? ucfirst($bloom);
                @endphp

                {{-- The last item is an inert template; the script copies it to add a part --}}
                @if($tpl)<template id="partTemplate">@endif
                    <div class="part" {{ $tpl ? 'data-new' : '' }}>

                        {{-- Header --}}
                        <div class="part-head">
                            <div class="d-flex align-items-center gap-2">
                                <span class="part-badge">{{ $label }}</span>
                                <span class="part-chips">
                                    <span class="part-chip chip-marks bg-dark-subtle border border-dark text-dark">{{ $marksText }}</span>
                                    <span class="part-chip chip-diff chip-{{ $diff }}">{{ $diffText }}</span>
                                    <span class="part-chip chip-bloom" style="--c: var(--bloom-{{ $bloom }})">{{ $bloomText }}</span>
                                </span>
                            </div>
                            <span class="part-snippet"></span>
                            <div class="btn-group btn-group-sm" role="group" aria-label="Part actions">
                                <button type="button" class="btn btn-outline-secondary part-up" title="Move up" aria-label="Move part up"><i class="bi bi-arrow-up"></i></button>
                                <button type="button" class="btn btn-outline-secondary part-down" title="Move down" aria-label="Move part down"><i class="bi bi-arrow-down"></i></button>
                                <button type="button" class="btn btn-outline-secondary part-collapse" title="Collapse or expand" aria-label="Collapse or expand part" aria-expanded="true"><i class="bi bi-chevron-up"></i></button>
                                <button type="button" class="btn btn-outline-danger part-delete" title="Delete part" aria-label="Delete part">
                                    <span class="del-idle"><i class="bi bi-trash"></i></span>
                                    <span class="del-confirm">Delete?</span>
                                </button>
                            </div>
                        </div>

                        {{-- Body --}}
                        <div class="part-body">
                            <input type="hidden" name="{{ $name }}[id]" value="{{ $p['id'] ?? '' }}">
                            <input type="hidden" name="{{ $name }}[existing_figure]" value="{{ $figure }}">

                            <div class="row g-2">

                                {{-- Marks --}}
                                <div class="col-3">
                                    <label for="p{{ $idx }}-marks" class="form-label fw-semibold small mb-1">
                                        <span>Marks</span>
                                        <small class="text-danger">*</small>
                                    </label>

                                    <div class="input-group input-group-sm marks-stepper">
                                        <button type="button" class="btn btn-outline-secondary marks-step" data-delta="-0.5" aria-label="Decrease marks"><i class="bi bi-dash"></i></button>
                                        <input type="number" min="0.5" step="0.5" class="form-control part-marks @error($errKey . '.marks') is-invalid @enderror" id="p{{ $idx }}-marks" name="{{ $name }}[marks]" value="{{ $p['marks'] !== null && $p['marks'] !== '' ? (float) $p['marks'] : '' }}">
                                        <button type="button" class="btn btn-outline-secondary marks-step" data-delta="0.5" aria-label="Increase marks"><i class="bi bi-plus"></i></button>
                                    </div>
                                    @error($errKey . '.marks')
                                    <div class="invalid-feedback d-block"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Difficulty Level --}}
                                <div class="col-9">
                                    <label for="p{{ $idx }}-difficulty_level" class="form-label fw-semibold small mb-1">
                                        <span>Difficulty Level</span>
                                        <small class="text-danger">*</small>
                                    </label>

                                    <div class="btn-group btn-group-sm d-flex" role="group" aria-label="Difficulty level">
                                        @foreach($difficultyLevels as $value => $text)
                                        <input type="radio" class="btn-check part-diff" name="{{ $name }}[difficulty_level]" id="p{{ $idx }}-df-{{ $value }}" value="{{ $value }}" autocomplete="off" {{ $diff === $value ? 'checked' : '' }}>
                                        <label class="btn btn-outline-{{ $difficultyColors[$value] }}" for="p{{ $idx }}-df-{{ $value }}">{{ $text }}</label>
                                        @endforeach
                                    </div>
                                    @error($errKey . '.difficulty_level')
                                    <div class="invalid-feedback d-block"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Bloom's Level --}}
                                <div class="col-12">
                                    <label for="p{{ $idx }}-bloom_level" class="form-label fw-semibold small mb-1">
                                        <span>Bloom's Level</span>
                                        <small class="text-danger">*</small>
                                    </label>

                                    <div class="btn-group btn-group-sm d-flex bloom-group" role="group" aria-label="Bloom's taxonomy">
                                        @foreach($bloomLevels as $value => $meta)
                                        <input type="radio" class="btn-check part-bloom" name="{{ $name }}[bloom_level]" id="p{{ $idx }}-bl-{{ $value }}" value="{{ $value }}" autocomplete="off" {{ $bloom === $value ? 'checked' : '' }}>
                                        <label class="btn bloom-btn color-{{ $value }} border-{{ $value }}" style="--c: var(--bloom-{{ $value }})" for="p{{ $idx }}-bl-{{ $value }}" title="{{ $meta['hint'] }}">{{ $meta['label'] }}</label>
                                        @endforeach
                                    </div>
                                    @error($errKey . '.bloom_level')
                                    <div class="invalid-feedback d-block"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Question Text --}}
                                <div class="col-12">
                                    <label for="p{{ $idx }}-text" class="form-label fw-semibold small mb-1">
                                        <span>Question Text</span>
                                        <small class="text-danger">*</small>
                                    </label>

                                    <textarea class="form-control part-text @error($errKey . '.question_text') is-invalid @enderror" id="p{{ $idx }}-text" name="{{ $name }}[question_text]" placeholder="Question text" rows="2">{{ $p['question_text'] ?? '' }}</textarea>
                                    @error($errKey . '.question_text')
                                    <div class="invalid-feedback d-block"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>
                                    @enderror
                                </div>

                                {{-- Part Figure --}}
                                <div class="col-12">
                                    <label for="p{{ $idx }}-figure" class="form-label fw-semibold small mb-1">
                                        <span>Figure</span>
                                        <small class="text-muted fw-normal">(optional)</small>
                                    </label>

                                    <div class="fig {{ $figShown ? 'has-image' : '' }}" data-saved="{{ $figure ? 1 : 0 }}" data-src="{{ $figSrc }}" data-name="{{ $figure }}">
                                        <input type="file" class="fig-input visually-hidden" id="p{{ $idx }}-figure" name="{{ $name }}[question_figure]" accept="image/*">

                                        <label class="fig-drop" for="p{{ $idx }}-figure">
                                            <span class="fig-drop-icon"><i class="bi bi-image"></i></span>
                                            <span class="fig-drop-title">Add a figure</span>
                                            <span class="fig-drop-sub">Drag an image here, or <u>browse</u></span>
                                            <span class="fig-drop-meta">PNG, JPG, GIF or WebP</span>
                                        </label>

                                        <div class="fig-preview">
                                            <div class="fig-frame">
                                                <img class="fig-img" alt="Part figure preview" @if($figShown) src="{{ $figSrc }}" @endif>
                                            </div>
                                            <div class="fig-bar">
                                                <div class="fig-file">
                                                    <i class="bi bi-file-earmark-image text-muted"></i>
                                                    <span class="fig-name">{{ $figure }}</span>
                                                    <span class="fig-size"></span>
                                                </div>
                                                <div class="btn-group btn-group-sm">
                                                    <label class="btn btn-outline-secondary" for="p{{ $idx }}-figure"><i class="bi bi-arrow-repeat"></i> Replace</label>
                                                    <button type="button" class="btn btn-outline-danger fig-remove"><i class="bi bi-trash"></i> Remove</button>
                                                </div>
                                            </div>
                                        </div>

                                        <input type="hidden" class="fig-removed" name="{{ $name }}[remove_figure]" value="{{ !empty($p['remove_figure']) ? 1 : 0 }}">
                                        <div class="fig-error small text-danger mt-1" style="display:none"></div>
                                    </div>
                                    @error($errKey . '.question_figure')
                                    <div class="invalid-feedback d-block"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12">
                                    <details class="part-extra" {{ $hasAnswer ? 'open' : '' }}>
                                        <summary>Model Answer (optional)</summary>
                                        <textarea class="form-control mt-2" name="{{ $name }}[correct_answer]" rows="2" placeholder="Model answer for this part">{{ $p['correct_answer'] ?? '' }}</textarea>
                                    </details>
                                </div>

                            </div>
                        </div>
                    </div>
                    @if($tpl)</template>@endif
                @endforeach
            </div>

            @foreach($deletedPartIds as $deletedPartId)
            <input type="hidden" class="deleted-part" name="deleted_parts[]" value="{{ $deletedPartId }}">
            @endforeach

            <button type="button" class="add-part" id="addPart">
                <i class="bi bi-plus-lg"></i>
                <span id="addPartLabel">Add part</span>
            </button>
        </div>
    </div>
</div>
