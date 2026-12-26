<div class="row g-3">

    {{-- Marks --}}
    <div class="col-3">
        <label for="marks" class="form-label fw-semibold small mb-1">
            <span>Marks</span>
            <small class="text-danger">*</small>
        </label>

        <div class="input-group input-group-sm marks-stepper">
            <button type="button" class="btn btn-outline-secondary marks-step" data-delta="-0.5" aria-label="Decrease marks"><i class="bi bi-dash"></i></button>
            <input type="number" min="0.5" step="0.5" class="form-control @error('marks') is-invalid @enderror" id="marks" name="marks" value="{{ $currentMarks !== null && $currentMarks !== '' ? (float) $currentMarks : '' }}" placeholder="0">
            <button type="button" class="btn btn-outline-secondary marks-step" data-delta="0.5" aria-label="Increase marks"><i class="bi bi-plus"></i></button>
        </div>
        @error('marks')
        <div class="invalid-feedback d-block"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>
        @enderror
    </div>

    {{-- Difficulty Level --}}
    <div class="col-9">
        <label for="difficulty_level" class="form-label fw-semibold small mb-1">
            <span>Difficulty Level</span>
            <small class="text-danger">*</small>
        </label>

        <div class="btn-group btn-group-sm d-flex" role="group" aria-label="Difficulty level">
            @foreach($difficultyLevels as $value => $text)
            <input type="radio" class="btn-check" name="difficulty_level" id="df-{{ $value }}" value="{{ $value }}" autocomplete="off" {{ $currentDifficulty === $value ? 'checked' : '' }}>
            <label class="btn btn-outline-{{ $difficultyColors[$value] }}" for="df-{{ $value }}">{{ $text }}</label>
            @endforeach
        </div>
        @error('difficulty_level')
        <div class="invalid-feedback d-block"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>
        @enderror
    </div>

    {{-- Bloom's Level --}}
    <div class="col-12">
        <label for="bloom_level" class="form-label fw-semibold small mb-1">
            <span>Bloom's Level</span>
            <small class="text-danger">*</small>
        </label>

        <div class="btn-group btn-group-sm d-flex bloom-group" role="group" aria-label="Bloom's taxonomy">
            @foreach($bloomLevels as $value => $meta)
            <input type="radio" class="btn-check" name="bloom_level" id="bl-{{ $value }}" value="{{ $value }}" autocomplete="off" {{ $currentBloom === $value ? 'checked' : '' }}>
            <label class="btn bloom-btn color-{{ $value }} border-{{ $value }}" style="--c: var(--bloom-{{ $value }})" for="bl-{{ $value }}" title="{{ $meta['hint'] }}">{{ $meta['label'] }}</label>
            @endforeach
        </div>
        @error('bloom_level')
        <div class="invalid-feedback d-block"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>
        @enderror
    </div>

    {{-- Question Text --}}
    <div class="col-12">
        <label for="question_text" class="form-label fw-semibold small mb-1">
            <span id="question_text_label">Question Text</span>
            <small class="text-danger" id="question_text_req">*</small>
        </label>

        <textarea class="form-control @error('question_text') is-invalid @enderror" id="question_text" name="question_text" placeholder="Question text" rows="2">{{ old('question_text', $question->question_text ?? '') }}</textarea>
        @error('question_text')
        <div class="invalid-feedback d-block"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>
        @enderror
    </div>

    {{-- Options (MCQ only) --}}
    <div class="col-12" id="option_row">
        <label class="form-label fw-semibold small mb-1">
            <span>Options</span> <br>
            <small class="text-muted fw-normal">(Write the choices, then mark the correct one.)</small>
        </label>

        <div class="vstack gap-2">
            @foreach(['a', 'b', 'c', 'd'] as $k)
            <div class="option-item" id="option_col_{{ $k }}">
                <span class="option-letter">{{ strtoupper($k) }}</span>
                <input type="text" class="form-control form-control-sm" id="option_{{ $k }}" name="option_{{ $k }}" placeholder="Option {{ strtoupper($k) }}" aria-label="Option {{ strtoupper($k) }}" value="{{ old('option_' . $k, $question->{'option_' . $k} ?? '') }}">
                <input type="radio" class="btn-check" name="correct_option" id="correct_{{ $k }}" value="{{ $k }}" autocomplete="off" {{ $correctOption === $k ? 'checked' : '' }}>
                <label class="btn btn-sm btn-outline-success correct-pick" for="correct_{{ $k }}"><i class="bi bi-check-lg"></i> Correct</label>
            </div>
            @endforeach
        </div>
        <input type="hidden" id="correct_answer_mcq" name="correct_answer">
        @foreach(['option_a', 'option_b', 'option_c', 'option_d', 'correct_option', 'correct_answer'] as $field)
        @error($field)
        <div class="invalid-feedback d-block"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>
        @enderror
        @endforeach
    </div>

    {{-- Question Figure --}}
    <div class="col-12">
        <label for="question_figure" class="form-label fw-semibold small mb-1">
            <span>Figure</span>
            <small class="text-muted fw-normal">(optional)</small>
        </label>

        <div class="fig {{ $figureFile && !$removeFigure ? 'has-image' : '' }}" data-saved="{{ $figureFile ? 1 : 0 }}" data-src="{{ $figureFile ? $figureBase . '/' . $figureFile : '' }}" data-name="{{ $figureFile }}">
            <input type="file" class="fig-input visually-hidden" id="question_figure" name="question_figure" accept="image/*">

            <label class="fig-drop" for="question_figure">
                <span class="fig-drop-icon"><i class="bi bi-image"></i></span>
                <span class="fig-drop-title">Add a figure</span>
                <span class="fig-drop-sub">Drag an image here, or <u>browse</u></span>
                <span class="fig-drop-meta">PNG, JPG, GIF or WebP</span>
            </label>

            <div class="fig-preview">
                <div class="fig-frame">
                    <img class="fig-img" alt="Question figure preview" @if($figureFile) src="{{ $figureBase . '/' . $figureFile }}" @endif>
                </div>
                <div class="fig-bar">
                    <div class="fig-file">
                        <i class="bi bi-file-earmark-image text-muted"></i>
                        <span class="fig-name">{{ $figureFile }}</span>
                        <span class="fig-size"></span>
                    </div>
                    <div class="btn-group btn-group-sm">
                        <label class="btn btn-outline-secondary" for="question_figure"><i class="bi bi-arrow-repeat"></i> Replace</label>
                        <button type="button" class="btn btn-outline-danger fig-remove"><i class="bi bi-trash"></i> Remove</button>
                    </div>
                </div>
            </div>

            <input type="hidden" class="fig-removed" name="remove_figure" value="{{ $removeFigure ? 1 : 0 }}">
            <div class="fig-error small text-danger mt-1" style="display:none"></div>
        </div>
        @error('question_figure')
        <div class="invalid-feedback d-block"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>
        @enderror
    </div>

</div>
