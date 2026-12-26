@extends('admin.layouts.app')
@section('title', 'Exams')
@section('title2', 'Exam')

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
                                <i class="bi bi-clipboard"></i>
                                <span class="ms-1">@yield('title2')</span>
                            </h1>
                            <nav style="--bs-breadcrumb-divider: '•';">
                                <ol class="breadcrumb mb-0">
                                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i class="bi bi-house"></i></a></li>
                                    <li class="breadcrumb-item "><a href="{{ route('admin.academic.exams.index') }}">@yield('title')</a></li>
                                    <li class="breadcrumb-item active">{{ isset($exam) ? 'Edit' : 'Create' }} @yield('title2')</li>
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

<section class="section">

    <form action="{{ isset($exam) ? route('admin.academic.exams.update', $exam->id) : route('admin.academic.exams.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if(isset($exam))
        @method('PUT')
        @endif
        @php
        $isActive = old('is_active', isset($exam) ? $exam->is_active : 1);
        @endphp

        <div class="row g-3">

            <div class="col-lg-4">
                <div class="card mb-3 h-100">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h6 class="card-title p-0 m-0">
                            <i class="bi bi-sliders me-1"></i>
                            Settings
                        </h6>

                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" {{ $isActive ? 'checked' : '' }} onchange="updateLabelText(this)">
                        </div>
                    </div>

                    <div class="card-body">

                        <div class="row g-2">
                            {{-- Exam Status --}}
                            <div class="col-sm-12">
                                <label for="exam_status" class="form-label fw-bold mb-1"><small>Exam Status</small> <small class="text-danger">*</small></label>
                                <div class="input-group">
                                    <select class="form-select @error('exam_status') is-invalid @elseif(old('exam_status', $exam->exam_status ?? false)) is-valid @enderror" name="exam_status" id="exam_status" class="form-control">
                                        <option value="Draft" {{ old('exam_status', $exam->exam_status ?? '') == 'Draft' ? 'selected' : '' }}>Draft</option>
                                        <option value="Published" {{ old('exam_status', $exam->exam_status ?? '') == 'Published' ? 'selected' : '' }}>Published</option>
                                        <option value="Cancelled" {{ old('exam_status', $exam->exam_status ?? '') == 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
                                    </select>
                                </div>

                                <div class="d-flex align-items-center">
                                    @error('exam_status')
                                    <div class="invalid-feedback d-block">
                                        <i class="bi bi-exclamation-circle"></i>
                                        {{ $message }}
                                    </div>
                                    @else
                                    @if(old('exam_status', $exam->exam_status ?? false))
                                    <div class="valid-feedback d-block">
                                        <i class="bi bi-check-circle"></i>
                                        Looks good!
                                    </div>
                                    @endif
                                    @enderror
                                </div>
                            </div>

                            {{-- Exam Date --}}
                            <div class="col-sm-12">
                                <label for="exam_date" class="form-label fw-bold mb-1"><small>Exam Date</small></label>
                                <div class="input-group">
                                    <input type="date" class="form-control" id="exam_date" name="exam_date" value="{{ old('exam_date', isset($exam) ? $exam->exam_date?->format('Y-m-d') : now()->addDay()->format('Y-m-d')) }}">
                                </div>
                            </div>

                            {{-- Start Time & End Time --}}
                            <div class="col-sm-12">
                                <label for="start_time" class="form-label fw-bold mb-1"><small>Start & End Time</small></label>
                                <div class="input-group">
                                    <input type="time" class="form-control" id="start_time" name="start_time" value="{{ old('start_time', isset($exam) ? $exam->start_time?->format('H:i') : '10:00') }}">

                                    <input type="time" class="form-control" id="end_time" name="end_time" value="{{ old('end_time', isset($exam) ? $exam->end_time?->format('H:i') : '13:00') }}">
                                </div>
                            </div>

                            {{-- Duration --}}
                            <div class="col-sm-12">
                                <label for="exam_duration_min" class="form-label fw-bold mb-1"><small>Duration</small></label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="exam_duration_min" name="exam_duration_min" placeholder="Duration" value="{{ old('exam_duration_min', isset($exam) ? $exam->exam_duration_min : '180') }}">
                                    <span class="input-group-text bg-theme-light border-theme" id="exam_duration_min"><small>Minutes</small></span>
                                </div>
                            </div>

                            {{-- Total Questions --}}
                            <div class="col-sm-12">
                                <label for="total_questions" class="form-label fw-bold mb-1"><small>Total Questions</small></label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="total_questions" name="total_questions" placeholder="e.g. 10" value="{{ old('total_questions', $exam->total_questions ?? '') }}">
                                </div>
                            </div>

                            {{-- Total Marks --}}
                            <div class="col-sm-6">
                                <label for="total_marks" class="form-label fw-bold mb-1"><small>Total Marks</small></label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="total_marks" name="total_marks" placeholder="e.g. 100" value="{{ old('total_marks', $exam->total_marks ?? '') }}">
                                </div>
                            </div>

                            {{-- Passing Marks --}}
                            <div class="col-sm-6">
                                <label for="passing_marks" class="form-label fw-bold mb-1"><small>Passing Marks</small></label>
                                <div class="input-group">
                                    <input type="number" class="form-control" id="passing_marks" name="passing_marks" placeholder="e.g. 40" value="{{ old('passing_marks', $exam->passing_marks ?? '') }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card mb-0 h-100">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <h6 class="card-title p-0 m-0">
                            <i class="bi bi-journal-text me-1"></i>
                            {{-- {{ isset($exam) ? 'Edit' : 'Create' }} @yield('title2') Form --}}
                            Exam Details
                        </h6>
                    </div>

                    <div class="card-body">

                        <div class="row g-2">
                            {{-- Course ID --}}
                            <div class="col-sm-6">
                                <label for="course_id" class="form-label fw-bold mb-1"><small>Course Title</small> <small class="text-danger">*</small></label>
                                <div class="input-group">
                                    <select class="form-select @error('course_id') is-invalid @elseif(old('course_id', $exam->course_id ?? false)) is-valid @enderror" name="course_id" id="course_id" class="form-control">
                                        <option selected disabled>Select Course</option>
                                        @foreach($courseList as $course)
                                        <option value="{{ $course->id }}" {{ old('course_id', $exam->course_id ?? '') == $course->id ? 'selected' : '' }}>
                                            [{{ $course->course_code }}] - {{ $course->course_title }}
                                        </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="d-flex align-items-center">
                                    @error('course_id')
                                    <div class="invalid-feedback d-block">
                                        <i class="bi bi-exclamation-circle"></i>
                                        {{ $message }}
                                    </div>
                                    @else
                                    @if(old('course_id', $exam->course_id ?? false))
                                    <div class="valid-feedback d-block">
                                        <i class="bi bi-check-circle"></i>
                                        Looks good!
                                    </div>
                                    @endif
                                    @enderror
                                </div>
                            </div>

                            {{-- Exam Type --}}
                            <div class="col-sm-6">
                                <label for="exam_type" class="form-label fw-bold mb-1"><small>Exam Type</small></label>
                                <div class="input-group">
                                    <select class="form-select" id="exam_type" name="exam_type">
                                        <option value="" disabled {{ old('exam_type', $exam->exam_type ?? '') == '' ? 'selected' : '' }}>Select Exam Type</option>
                                        <option value="Quiz" {{ old('exam_type', $exam->exam_type ?? '') == 'Quiz' ? 'selected' : '' }}>Quiz</option>
                                        <option value="Midterm Examination" {{ old('exam_type', $exam->exam_type ?? '') == 'Midterm Examination' ? 'selected' : '' }}>Midterm Examination</option>
                                        <option value="Final Examination" {{ old('exam_type', $exam->exam_type ?? '') == 'Final Examination' ? 'selected' : '' }}>Final Examination</option>
                                        <option value="Class Test" {{ old('exam_type', $exam->exam_type ?? '') == 'Class Test' ? 'selected' : '' }}>Class Test</option>
                                        <option value="Assignment" {{ old('exam_type', $exam->exam_type ?? '') == 'Assignment' ? 'selected' : '' }}>Assignment</option>
                                        <option value="Practical Examination" {{ old('exam_type', $exam->exam_type ?? '') == 'Practical Examination' ? 'selected' : '' }}>Practical Examination</option>
                                        <option value="Viva Examination" {{ old('exam_type', $exam->exam_type ?? '') == 'Viva Examination' ? 'selected' : '' }}>Viva Examination</option>
                                        <option value="Mock Test" {{ old('exam_type', $exam->exam_type ?? '') == 'Mock Test' ? 'selected' : '' }}>Mock Test</option>
                                        <option value="Admission Test" {{ old('exam_type', $exam->exam_type ?? '') == 'Admission Test' ? 'selected' : '' }}>Admission Test</option>
                                        <option value="Recruitment Test" {{ old('exam_type', $exam->exam_type ?? '') == 'Recruitment Test' ? 'selected' : '' }}>Recruitment Test</option>
                                        <option value="Assessment Test" {{ old('exam_type', $exam->exam_type ?? '') == 'Assessment Test' ? 'selected' : '' }}>Assessment Test</option>
                                        <option value="Model Test" {{ old('exam_type', $exam->exam_type ?? '') == 'Model Test' ? 'selected' : '' }}>Model Test</option>
                                    </select>
                                </div>
                            </div>

                            {{-- Exam Title --}}
                            <div class="col-sm-8">
                                <label for="exam_title" class="form-label fw-bold mb-1"><small>Exam Title</small></label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="exam_title" name="exam_title" placeholder="e.g. 2nd Trimester Final Examination" value="{{ old('exam_title', $exam->exam_title ?? '') }}">
                                </div>
                            </div>

                            {{-- Exam Code --}}
                            <div class="col-sm-4">
                                <label for="exam_code" class="form-label fw-bold mb-1"><small>Exam Code</small></label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="exam_code" name="exam_code" placeholder="e.g. 2TFE-001" value="{{ old('exam_code', $exam->exam_code ?? '') }}">
                                </div>
                            </div>

                            {{-- Semester --}}
                            <div class="col-sm-12">
                                <label for="semester" class="form-label fw-bold mb-1"><small>Semester</small></label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="semester" name="semester" placeholder="e.g. Spring 2026" value="{{ old('semester', $exam->semester ?? '') }}">
                                </div>
                            </div>

                            {{-- Comments --}}
                            <div class="col-sm-12">
                                <label for="comments" class="form-label fw-bold mb-1"><small>Comments</small></label>
                                <div class="input-group">
                                    <textarea class="form-control" id="comments" name="comments" placeholder="e.g. Additional notes or instructions about this exam" rows="5">{{ old('comments', $exam->comments ?? '') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card-footer">
                        <div class="row d-flex align-items-center justify-content-end">
                            <button type="reset" class="btn btn-danger w-25 me-1">
                                <i class="bi bi-arrow-clockwise"></i>
                                <span class="ms-1">Reset</span>
                            </button>
                            <button type="submit" class="btn btn-outline-success w-25 ms-1">
                                <i class="bi bi-floppy"></i>
                                <span class="ms-1">{{ isset($exam) ? 'Update' : 'Save' }}</span>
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

{{-- Status: Active / Deactive --}}
<script>
    function updateLabelText(checkbox) {
        const label = document.getElementById("isActiveLabel");
        const span = label.querySelector("span"); // Get the <span> with the badge
        const icon = span.querySelector("i"); // Get the icon element

        if (checkbox.checked) {
            span.classList.remove("bg-danger"); // Remove danger class (Deactive)
            span.classList.add("bg-success"); // Add success class (Active)
            icon.classList.remove("bi-x-square"); // Remove the 'x' icon (Deactive)
            icon.classList.add("bi-check-square"); // Add the 'check' icon (Active)
            span.innerHTML = '<i class="bi bi-check-square me-1"></i> Active'; // Update the text content to Active
        } else {
            span.classList.remove("bg-success"); // Remove success class (Active)
            span.classList.add("bg-danger"); // Add danger class (Deactive)
            icon.classList.remove("bi-check-square"); // Remove the 'check' icon (Active)
            icon.classList.add("bi-x-square"); // Add the 'x' icon (Deactive)
            span.innerHTML = '<i class="bi bi-x-square me-1"></i> Deactive'; // Update the text content to Deactive
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const checkbox = document.getElementById('is_active');
        if (checkbox) {
            updateLabelText(checkbox);
        }
    });

</script>

<script>
    $(document).ready(function() {
        $('#course_id').select2();
        $('#exam_type').select2({ tags: true });
        $('#exam_status').select2();
    });

</script>


<script>

    function calculateDuration() {
        const start = document.getElementById('start_time').value;
        const end = document.getElementById('end_time').value;

        if (start && end) {
            const [startH, startM] = start.split(':').map(Number);
            const [endH, endM] = end.split(':').map(Number);

            const startTotal = startH * 60 + startM;
            const endTotal = endH * 60 + endM;
            const diff = endTotal - startTotal;

            document.getElementById('exam_duration_min').value = diff > 0 ? diff : 0;
        }
    }

    document.getElementById('start_time').addEventListener('change', calculateDuration);
    document.getElementById('end_time').addEventListener('change', calculateDuration);

</script>

@endsection

