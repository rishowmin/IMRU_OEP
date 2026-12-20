@extends('admin.layouts.app')
@section('title', 'Question Bank')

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
                                <i class="bi bi-file-earmark-text"></i>
                                <span class="ms-1">@yield('title')</span>
                            </h1>
                            <nav style="--bs-breadcrumb-divider: '•';">
                                <ol class="breadcrumb mb-0">
                                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i class="bi bi-house"></i></a></li>
                                    <li class="breadcrumb-item active">@yield('title')</li>
                                </ol>
                            </nav>
                        </div>
                        <div class="card-header-right">
                            <a href="{{ route('admin.academic.questions.library.create') }}" class="btn btn-sm btn-outline-theme">
                                <i class="bi bi-plus-lg"></i>
                                <span class="ms-1">Add Question</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<section class="section">
    <div class="row">
        <div class="col-lg-12">

            <div class="accordion mb-3" id="accordionAcademicquestions">
                <div class="accordion-item">
                    <h2 class="accordion-header" id="headingquestion">
                        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapsequestion" aria-expanded="true" aria-controls="collapsequestion">
                            <h6 class="card-title p-0 m-0">
                                <i class="bi bi-table"></i>
                                @yield('title') List
                            </h6>
                        </button>
                    </h2>
                    <div id="collapsequestion" class="accordion-collapse collapse show" aria-labelledby="headingquestion" data-bs-parent="#accordionAcademicquestions">
                        <div class="accordion-body px-0">

                            <table class="table table-sm small" id="questionLibTable">
                                <thead>
                                    <tr>
                                        <th width="8%">#</th>
                                        <th width="10%">Topic</th>
                                        <th width="20%">Question</th>
                                        <th width="10%">Type</th>
                                        <th width="10%">Difficulty</th>
                                        <th width="10%">Bloom</th>
                                        <th width="10%">Marks</th>
                                        <th width="10%">Status</th>
                                        <th width="12%">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($questionList as $question)

                                    <tr>
                                        <th class="text-end">
                                            <div class="d-flex align-items-center justify-content-between">
                                                <a href="javascript:void(0)" class="toggle-icon me-1">
                                                    <i class="bi bi-plus-square"></i>
                                                </a>
                                                <span>{{ $serialNo++ }}</span>
                                            </div>
                                        </th>
                                        <td>{{ $question->topic ?? 'N/A' }}</td>
                                        <td>
                                            @if($question->question_type === 'structured_question')
                                                @if(filled($question->question_text))
                                                    <p class="mb-0">{{ $question->question_text }}</p>
                                                @else
                                                    <p class="mb-0 text-muted">Structured Question</p>
                                                @endif
                                                <small class="text-muted">{{ $question->parts->count() }} {{ $question->parts->count() === 1 ? 'part' : 'parts' }}</small>
                                            @else
                                                <p class="mb-0">{{ $question->question_text ?? 'N/A' }}</p>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if($question->question_type == 'mcq_2')
                                            <span class="badge bg-dark">MCQ (2)</span>
                                            @elseif($question->question_type == 'mcq_4')
                                            <span class="badge bg-dark">MCQ (4)</span>
                                            @elseif ($question->question_type == 'short_question')
                                            <span class="badge bg-dark">Short Q.</span>
                                            @elseif ($question->question_type == 'long_question')
                                            <span class="badge bg-dark">Long Q.</span>
                                            @elseif ($question->question_type == 'structured_question')
                                            <span class="badge bg-dark">Structured Q.</span>
                                            @else
                                            <span class="badge bg-light text-dark border">N/A</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if($question->difficulty_level == 'easy')
                                            <span class="badge rounded-pill bg-success">Easy</span>
                                            @elseif($question->difficulty_level == 'medium')
                                            <span class="badge rounded-pill bg-warning">Medium</span>
                                            @else
                                            <span class="badge rounded-pill bg-danger">Hard</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if($question->bloom_level == 'remember')
                                            <span class="badge rounded-pill bg-remember">Remember</span>
                                            @elseif($question->bloom_level == 'understand')
                                            <span class="badge rounded-pill bg-understand">Understand</span>
                                            @elseif($question->bloom_level == 'apply')
                                            <span class="badge rounded-pill bg-apply">Apply</span>
                                            @elseif($question->bloom_level == 'analyze')
                                            <span class="badge rounded-pill bg-analyze">Analyze</span>
                                            @elseif($question->bloom_level == 'evaluate')
                                            <span class="badge rounded-pill bg-evaluate">Evaluate</span>
                                            @elseif($question->bloom_level == 'create')
                                            <span class="badge rounded-pill bg-create">Create</span>
                                            @else
                                            <span class="badge rounded-pill bg-secondary">N/A</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            {{ (float) $question->marks == (int) $question->marks
                                                ? (int) $question->marks
                                                : number_format((float) $question->marks, 2, '.', '') }}
                                        </td>
                                        <td>
                                            @if($question->is_active == '1')
                                            <h6 class="mb-0"><span class="badge border-success border-1 text-success"><i class="bi bi-check-circle me-1"></i> ACTIVE</span></h6>
                                            @else
                                            <h6 class="mb-0"><span class="badge border-danger border-1 text-danger"><i class="bi bi-x-circle me-1"></i> DEACTIVE</span></h6>
                                            @endif
                                        </td>
                                        <td>
                                            <span data-bs-toggle="tooltip" data-bs-placement="top" data-bs-original-title="Edit">
                                                <a href="{{ route('admin.academic.questions.library.edit', $question->id) }}" class="btn btn-sm btn-outline-warning">
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>
                                            </span>

                                            <span data-bs-toggle="tooltip" data-bs-placement="top" data-bs-original-title="Delete">
                                                <a href="javascript:void(0)" class="btn btn-sm btn-outline-danger deleteBtn" data-id="{{ $question->id }}" data-bs-toggle="modal" data-bs-target="#delete_modal">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                                @include('admin.layouts.common.deleteModal')
                                            </span>
                                        </td>

                                        <!-- hidden child content -->
                                        <template class="child-template">
                                            <table class="table table-sm table-bordered border-primary mb-0 w-100 small">
                                                <thead>
                                                    @if($question->question_type === 'structured_question')
                                                    <tr>
                                                        <th class="bg-primary-subtle text-center" width="5%">#</th>
                                                        <th class="bg-primary-subtle text-center" width="15%">Evaluation</th>
                                                        <th class="bg-primary-subtle text-center" width="40%">Question Text</th>
                                                        <th class="bg-primary-subtle text-center" width="15%">Difficulty</th>
                                                        <th class="bg-primary-subtle text-center" width="15%">Bloom's Level</th>
                                                        <th class="bg-primary-subtle text-center" width="10%">Marks</th>
                                                    </tr>
                                                    @endif
                                                    @if($question->question_type === 'mcq_2')
                                                    <tr>
                                                        <th class="bg-primary-subtle text-center" width="15%">Evaluation</th>
                                                        <th class="bg-primary-subtle text-center" width="30%">Option A</th>
                                                        <th class="bg-primary-subtle text-center" width="30%">Option B</th>
                                                        <th class="bg-primary-subtle text-center" width="25%">Correct Option</th>
                                                    </tr>
                                                    @endif
                                                    @if($question->question_type === 'mcq_4')
                                                    <tr>
                                                        <th class="bg-primary-subtle text-center" width="15%">Evaluation</th>
                                                        <th class="bg-primary-subtle text-center" width="15%">Option A</th>
                                                        <th class="bg-primary-subtle text-center" width="15%">Option B</th>
                                                        <th class="bg-primary-subtle text-center" width="15%">Option C</th>
                                                        <th class="bg-primary-subtle text-center" width="15%">Option D</th>
                                                        <th class="bg-primary-subtle text-center" width="25%">Correct Option</th>
                                                    </tr>
                                                    @endif
                                                    @if($question->question_type === 'short_question' || $question->question_type === 'long_question')
                                                    <tr>
                                                        <th class="bg-primary-subtle text-center" width="15%">Evaluation</th>
                                                        <th class="bg-primary-subtle text-center" width="85%">Correct Answer</th>
                                                    </tr>
                                                    @endif
                                                </thead>
                                                <tbody>
                                                    @if($question->question_type === 'structured_question')
                                                    @forelse($question->parts as $partIndex => $part)
                                                    <tr>
                                                        <th class="text-center">{{ lcfirst(chr(65 + $partIndex)) }}</th>
                                                        <td class="text-center">{{ ucfirst($question->evaluation_type ?? 'N/A') }}</td>
                                                        <td>{{ $part->question_text ?? 'N/A' }}</td>
                                                        <td class="text-center">
                                                            @if($part->difficulty_level == 'easy')
                                                            <span class="badge rounded-pill bg-success-subtle border border-success text-success">Easy</span>
                                                            @elseif($part->difficulty_level == 'medium')
                                                            <span class="badge rounded-pill bg-warning-subtle border border-warning text-warning">Medium</span>
                                                            @else
                                                            <span class="badge rounded-pill bg-danger-subtle border border-danger text-danger">Hard</span>
                                                            @endif
                                                        </td>
                                                        <td class="text-center">
                                                            @if($part->bloom_level == 'remember')
                                                            <span class="badge rounded-pill bg-remember-light border border-remember text-remember">Remember</span>
                                                            @elseif($part->bloom_level == 'understand')
                                                            <span class="badge rounded-pill bg-understand-light border border-understand text-understand">Understand</span>
                                                            @elseif($part->bloom_level == 'apply')
                                                            <span class="badge rounded-pill bg-apply-light border border-apply text-apply">Apply</span>
                                                            @elseif($part->bloom_level == 'analyze')
                                                            <span class="badge rounded-pill bg-analyze-light border border-analyze text-analyze">Analyze</span>
                                                            @elseif($part->bloom_level == 'evaluate')
                                                            <span class="badge rounded-pill bg-evaluate-light border border-evaluate text-evaluate">Evaluate</span>
                                                            @else
                                                            <span class="badge rounded-pill bg-create-light border border-create text-create">Create</span>
                                                            @endif
                                                        </td>
                                                        <td class="text-center">
                                                            {{ (float) $part->marks == (int) $part->marks
                                                                ? (int) $part->marks
                                                                : number_format((float) $part->marks, 2, '.', '') }}
                                                        </td>
                                                    </tr>
                                                    @empty
                                                    <tr>
                                                        <td colspan="6" class="text-center text-muted">No structured parts available.</td>
                                                    </tr>
                                                    @endforelse
                                                    @elseif($question->question_type === 'mcq_2')
                                                    <tr>
                                                        <td class="text-center">{{ ucfirst($question->evaluation_type ?? 'N/A') }}</td>
                                                        <td class="text-center">{{ $question->option_a ?? 'N/A' }}</td>
                                                        <td class="text-center">{{ $question->option_b ?? 'N/A' }}</td>
                                                        <td class="text-center">{{ $question->correct_answer ?? 'N/A' }}</td>
                                                    </tr>
                                                    @elseif($question->question_type === 'mcq_4')
                                                    <tr>
                                                        <td class="text-center">{{ ucfirst($question->evaluation_type ?? 'N/A') }}</td>
                                                        <td class="text-center">{{ $question->option_a ?? 'N/A' }}</td>
                                                        <td class="text-center">{{ $question->option_b ?? 'N/A' }}</td>
                                                        <td class="text-center">{{ $question->option_c ?? 'N/A' }}</td>
                                                        <td class="text-center">{{ $question->option_d ?? 'N/A' }}</td>
                                                        <td class="text-center">{{ $question->correct_answer ?? 'N/A' }}</td>
                                                    </tr>
                                                    @elseif(in_array($question->question_type, ['short_question', 'long_question']))
                                                    <tr>
                                                        <td class="text-center">{{ ucfirst($question->evaluation_type ?? 'N/A') }}</td>
                                                        <td class="text-center">{{ $question->correct_answer ?? 'N/A' }}</td>
                                                    </tr>
                                                    @else
                                                    <tr>
                                                        <td colspan="2" class="text-center text-muted">N/A</td>
                                                    </tr>
                                                    @endif
                                                </tbody>
                                            </table>
                                        </template>
                                    </tr>


                                    @empty

                                    <tr>
                                        <td colspan="9" class="text-center">
                                            <strong>
                                                <i class="bi bi-exclamation-triangle me-1"></i>
                                                <span>No @yield('title') Available</span>
                                                <i class="bi bi-exclamation-triangle ms-1"></i>
                                            </strong>
                                        </td>
                                    </tr>

                                    @endforelse
                                </tbody>
                            </table>

                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

</section>

@endsection




@section('scripts')

{{-- DataTable Script --}}
@if ($questionList->count())
<script>
    const table = new DataTable('#questionLibTable', {
        paging: true,
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100, 200],
        lengthChange: true,
        scrollX: true,
    });

</script>
@endif

{{-- Toggle Child Row Script --}}
<script>
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.toggle-icon');
        if (!btn) return;

        const tr = btn.closest('tr');
        const row = table.row(tr);
        const icon = btn.querySelector('i');

        if (row.child.isShown()) {
            row.child.hide();
            icon.classList.replace('bi-dash-square', 'bi-plus-square');
        } else {
            const template = tr.querySelector('.child-template');
            row.child(template.innerHTML).show();
            icon.classList.replace('bi-plus-square', 'bi-dash-square');
        }
    });

</script>

{{-- Delete Modal Script --}}
<script>
    $(document).on("click", ".deleteBtn", function() {
        let questionLib = $(this).data("id");
        let deleteRoute = "{{ route('admin.academic.questions.library.destroy', ['questionLib' => ':id']) }}";
        $("#deleteForm").attr("action", deleteRoute.replace(':id', questionLib));
    });

</script>

@endsection
