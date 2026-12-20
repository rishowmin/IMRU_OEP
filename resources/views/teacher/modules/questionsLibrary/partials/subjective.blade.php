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

    {{-- Correct Answer (short / long only) --}}
    <div class="col-12" id="correct_answer_wrap">
        <label for="correct_answer" class="form-label fw-semibold small mb-1">
            <span>Correct Answer</span>
            <small class="text-muted fw-normal">(optional)</small><br>
            <small class="text-muted fw-normal" id="answer_help">The expected answer, used as the marking reference.</small>
        </label>

        <textarea class="form-control @error('correct_answer') is-invalid @enderror" id="correct_answer" name="correct_answer" placeholder="Correct answer" rows="2">{{ old('correct_answer', $question->correct_answer ?? '') }}</textarea>
        @error('correct_answer')
        <div class="invalid-feedback d-block"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>
        @enderror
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
