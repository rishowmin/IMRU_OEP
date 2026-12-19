@extends('admin.layouts.app')
@section('title', 'Question Bank')
@section('title2', 'Question')

@section('content')

@if(session('success') || session('status') || session('error'))
@include('admin.layouts.common.status')
@endif

@php
    $question = $questionLib ?? null;

    $bloomLevels = [
        'remember'   => ['label' => 'Remember',   'hint' => 'Recall facts and terms'],
        'understand' => ['label' => 'Understand', 'hint' => 'Explain ideas in your own words'],
        'apply'      => ['label' => 'Apply',      'hint' => 'Use knowledge in a new situation'],
        'analyze'    => ['label' => 'Analyze',    'hint' => 'Break down and compare'],
        'evaluate'   => ['label' => 'Evaluate',   'hint' => 'Justify a choice or judgement'],
        'create'     => ['label' => 'Create',     'hint' => 'Design or produce something new'],
    ];
    $difficultyLevels = ['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'];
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

    $figureBase        = asset('assets/storage/question_figure/library');
    $figureFile        = isset($question) ? ($question->question_figure ?? '') : '';

    // Parts: old input after a failed validation, otherwise the saved parts.
    $initialParts = old('parts');
    if ($initialParts === null) {
        $initialParts = (isset($question) && method_exists($question, 'parts'))
            ? $question->parts->map(fn ($p) => [
                'id'               => $p->id,
                'question_text'    => $p->question_text,
                'marks'            => $p->marks,
                'difficulty_level' => $p->difficulty_level,
                'bloom_level'      => $p->bloom_level,
                'correct_answer'   => $p->correct_answer,
                'existing_figure'  => $p->question_figure,
            ])->values()->all()
            : [];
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

<div class="pagetitle mb-0">
    <section class="section">
        <div class="row">
            <div class="col-lg-12">
                <div class="card mb-3">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <div class="card-header-left">
                            <h1>
                                <i class="bi bi-file-earmark-text"></i>
                                <span class="ms-1">@yield('title')</span>
                            </h1>
                            <nav style="--bs-breadcrumb-divider: '•';">
                                <ol class="breadcrumb mb-0">
                                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i class="bi bi-house"></i></a></li>
                                    <li class="breadcrumb-item "><a href="{{ route('admin.academic.questions.library.index') }}">@yield('title')</a></li>
                                    <li class="breadcrumb-item active">{{ isset($questionLib) ? 'Edit' : 'Create' }} @yield('title2')</li>
                                </ol>
                            </nav>
                        </div>
                        <div class="card-header-right">
                            <a href="{{ route('admin.academic.questions.library.index') }}" class="btn btn-outline-theme btn-sm">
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

    <form id="questionLibForm" action="{{ isset($questionLib) ? route('admin.academic.questions.library.update', $questionLib->id) : route('admin.academic.questions.library.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if(isset($questionLib))
        @method('PUT')
        @endif

        <div class="row g-3">

            {{-- ───────────── Settings ───────────── --}}
            <div class="col-lg-4">
                <div class="setup-sticky">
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

                            {{-- Topic --}}
                            <div class="setup-section">
                                <div class="setup-title"><i class="bi bi-journal-text"></i> Topic</div>

                                <select class="form-select @error('topic') is-invalid @elseif(old('topic', $questionLib->topic ?? false)) is-valid @enderror" name="topic" id="topic">
                                    <option disabled selected>Select Topic</option>
                                    @foreach($topicList as $topic)
                                    <option value="{{ $topic }}" {{ old('topic', $questionLib->topic ?? '') == $topic ? 'selected' : '' }}>
                                        {{ $topic }}
                                    </option>
                                    @endforeach
                                </select>
                                @error('topic')
                                <div class="invalid-feedback d-block"><i class="bi bi-exclamation-circle"></i> {{ $message }}</div>
                                @enderror
                            </div>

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
            </div>

            {{-- ───────────── Builder ───────────── --}}
            <div class="col-lg-8">
                <div class="card mb-0">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h6 class="card-title p-0 m-0">
                            <i class="bi bi-pencil-square me-1"></i>
                            {{ isset($question) ? 'Edit' : 'Create' }} @yield('title2')
                        </h6>
                        <span class="type-badge" id="typeBadge"><i class="bi {{ $questionTypes[$currentType]['icon'] ?? 'bi-ui-radios-grid' }}"></i> <span>{{ $questionTypes[$currentType]['label'] ?? '' }}</span></span>
                    </div>

                    <div class="card-body pt-3">

                        {{-- Only the panel for the chosen type is put on the page; the script moves it in from its template --}}
                        <div id="panelHost"></div>

                        <template id="tpl-objective">
                            <div>@include('admin.academic.questionsLibrary.partials.objective')</div>
                        </template>

                        <template id="tpl-subjective">
                            <div>@include('admin.academic.questionsLibrary.partials.subjective')</div>
                        </template>

                        <template id="tpl-structured">
                            <div>@include('admin.academic.questionsLibrary.partials.structured')</div>
                        </template>

                        <div id="clientError" class="alert alert-danger d-none py-2 mt-3 mb-0 small" role="alert"></div>
                    </div>

                    <div class="card-footer">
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
                    </div>
                </div>
            </div>

        </div>

    </form>

</section>

@endsection


@section('scripts')

<script>
    $(function() {
        const MAX_PARTS = 10;

        // Each partial uses the same field names, so only one may be in the document at a time.
        // A detached panel keeps whatever was typed or picked in it.
        const panels = {};
        ['objective', 'subjective', 'structured'].forEach(function(key) {
            panels[key] = document.getElementById('tpl-' + key).content.firstElementChild;
        });
        const panelFor = t => isMcq(t) ? 'objective' : (t === 'structured_question' ? 'structured' : 'subjective');
        let activePanel = null;
        let lastSingle = null; // last non-structured panel, the source for marks, levels and figure

        const partTemplate = panels.structured.querySelector('#partTemplate').innerHTML;
        let nextIdx = {{ count($renderParts) }};

        const currentType = () => $('input[name="question_type"]:checked').val();
        const isMcq = t => t === 'mcq_2' || t === 'mcq_4';
        const letter = i => String.fromCharCode(97 + i);
        const $parts = () => $('#partsList .part');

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
            $('#addPart').prop('disabled', n >= MAX_PARTS);
            $('#addPartLabel').text(n >= MAX_PARTS ? 'Maximum of ' + MAX_PARTS + ' parts' : 'Add part ' + letter(n));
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

        $(panels.structured).find('#addPart').on('click', function() {
            if ($parts().length >= MAX_PARTS) return;

            const html = partTemplate
                .replace(/__IDX__/g, nextIdx++)
                .replace(/__LABEL__/g, letter($parts().length));

            const $p = $(html.trim());
            $('#partTemplate').before($p);
            renumber();
        });

        $(panels.structured).find('#partsList')
            .on('click', '.part-up', function() { movePart($(this).closest('.part'), -1); })
            .on('click', '.part-down', function() { movePart($(this).closest('.part'), 1); })
            .on('click', '.part-collapse', function() {
                const $p = $(this).closest('.part');
                $p.toggleClass('is-collapsed');
                $(this).attr('aria-expanded', String(!$p.hasClass('is-collapsed')));
                setSnippet($p);
            })
            // Delete asks for a second click so a part is not lost by accident
            .on('click', '.part-delete', function() {
                const $btn = $(this);
                if (!$btn.hasClass('is-confirm')) {
                    $btn.addClass('is-confirm');
                    setTimeout(function() { $btn.removeClass('is-confirm'); }, 3000);
                    return;
                }
                const $p = $btn.closest('.part');
                const id = $p.find('input[name$="[id]"]').val();
                if (id) $('<input type="hidden" class="deleted-part" name="deleted_parts[]">').val(id).appendTo('#parts_section');
                $p.remove();
                renumber();
            })
            .on('input change', '.part-marks, .part-diff, .part-bloom', function() {
                updateChips($(this).closest('.part'));
            })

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

        $('#questionLibForm').on('submit', function(e) {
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

        /* ───────── Init ───────── */

        $('#topic').select2({ tags: true });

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

@endsection

