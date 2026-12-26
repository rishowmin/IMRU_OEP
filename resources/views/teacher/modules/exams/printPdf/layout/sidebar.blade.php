<div id="sidebar" class="customize-panel sidebar">
    <h4>Question Customizer</h4>

    <div class="accordion" id="accordionCustomizePanel">
        {{-- Header --}}
        <div class="accordion-item">
            <h2 class="accordion-header" id="qHeader_accordion">
                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_qHeader_accordion" aria-expanded="true" aria-controls="collapse_qHeader_accordion">
                    Header
                </button>
            </h2>
            <div id="collapse_qHeader_accordion" class="accordion-collapse collapse show" aria-labelledby="qHeader_accordion" data-bs-parent="#accordionCustomizePanel">
                <div class="accordion-body">

                    <div class="row g-2">

                        <div class="col-12">
                            <div class="customize-fields d-flex align-items-center gap-1">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="cheackHeadingOne" checked>
                                </div>
                                <div class="form-floating w-100">
                                    <input type="text" class="form-control" id="headingOne" placeholder="Heading One" value="Institute of Information Technology">
                                    <label for="headingOne">Heading One</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="customize-fields d-flex align-items-center gap-1">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="cheackHeadingTwo">
                                </div>
                                <div class="form-floating w-100">
                                    <input type="text" class="form-control" id="headingTwo" placeholder="Heading Two" value="Jahangirnagar University" disabled>
                                    <label for="headingTwo">Heading Two</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="customize-fields d-flex align-items-center gap-1">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="cheackHeadingThree">
                                </div>
                                <div class="form-floating w-100">
                                    <input type="text" class="form-control" id="headingThree" placeholder="Heading Three" value="Professional Master's in IT" disabled>
                                    <label for="headingThree">Heading Three</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="customize-fields d-flex align-items-center gap-1">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="cheackHeadingFour" checked>
                                </div>
                                <div class="form-floating w-100">
                                    <input type="text" class="form-control" id="headingFour" placeholder="Heading Four" value="{{ $exam->exam_title.', '.$exam->semester }}">
                                    <label for="headingFour">Heading Four</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="customize-fields d-flex align-items-center gap-1">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="cheackTeacherInitial" checked>
                                </div>
                                <div class="form-floating w-100">
                                    <input type="text" class="form-control" id="teacherInitial" placeholder="Teacher Initial" value="{{ $exam->course->teacher->first_name. ' ' .$exam->course->teacher->last_name }}">
                                    <label for="teacherInitial">Teacher Initial</label>
                                </div>
                            </div>
                        </div>

                    </div>

                </div>
            </div>
        </div>

        {{-- Exam Details --}}
        <div class="accordion-item">
            <h2 class="accordion-header" id="qMeta_accordion">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_qMeta_accordion" aria-expanded="true" aria-controls="collapse_qMeta_accordion">
                    Exam Details
                </button>
            </h2>
            <div id="collapse_qMeta_accordion" class="accordion-collapse collapse" aria-labelledby="qMeta_accordion" data-bs-parent="#accordionCustomizePanel">
                <div class="accordion-body">

                    <div class="row g-2">

                        <div class="col-12">
                            <div class="customize-fields d-flex align-items-center gap-1">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="cheackCourseTitle" checked>
                                </div>
                                <div class="form-floating w-100">
                                    <input type="text" class="form-control" id="courseTitle" placeholder="Course Title" value="{{ $exam->course?->course_title }}">
                                    <label for="courseTitle">Course Title</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="customize-fields d-flex align-items-center gap-1">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="cheackCourseCode" checked>
                                </div>
                                <div class="form-floating w-100">
                                    <input type="text" class="form-control" id="courseCode" placeholder="Course Code" value="{{ $exam->course?->course_code }}">
                                    <label for="courseCode">Course Code</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="customize-fields d-flex align-items-center gap-1">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="cheackDuration" checked>
                                </div>
                                <div class="form-floating w-100">
                                    <input type="text" class="form-control" id="examDuration" placeholder="Exam Duration" value="{{ $durationText }}">
                                    <label for="examDuration">Exam Duration</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="customize-fields d-flex align-items-center gap-1">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="cheackMarks" checked>
                                </div>
                                <div class="form-floating w-100">
                                    <input type="text" class="form-control" id="total_marks" placeholder="Total Marks" value="{{ rtrim(rtrim(number_format((float) $exam->total_marks, 2, '.', ''), '0'), '.') }}">
                                    <label for="total_marks">Total Marks</label>
                                </div>
                            </div>
                        </div>

                    </div>

                </div>
            </div>
        </div>

        {{-- Instructions --}}
        <div class="accordion-item">
            <h2 class="accordion-header" id="qInstrucrion_accordion">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_qInstrucrion_accordion" aria-expanded="false" aria-controls="collapse_qInstrucrion_accordion">
                    Instructions
                </button>
            </h2>
            <div id="collapse_qInstrucrion_accordion" class="accordion-collapse collapse" aria-labelledby="qInstrucrion_accordion" data-bs-parent="#accordionCustomizePanel">
                <div class="accordion-body">

                    <div class="row g-2">

                        <div class="col-12">
                            <div class="customize-fields d-flex align-items-baseline gap-1">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="cheackInstruction" checked>
                                </div>

                                <div class="w-100">
                                    <div class="quill-editor-default">
                                        <p class="mb-0"><strong>Do not write anything on the question paper.</strong></p>
                                        <p class="mb-0">There are <strong>7 (Seven)</strong> questions. Answer any <strong>5 (Five)</strong> of them.</p>
                                        <p class="mb-0">Figures in the right margin indicate marks</p>
                                    </div>
                                </div>

                            </div>
                        </div>

                    </div>


                </div>
            </div>
        </div>

        {{-- Question Summary --}}
        <div class="accordion-item">
            <h2 class="accordion-header" id="qCounter_accordion">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_qCounter_accordion" aria-expanded="false" aria-controls="collapse_qCounter_accordion">
                    Question Summary
                </button>
            </h2>
            <div id="collapse_qCounter_accordion" class="accordion-collapse collapse" aria-labelledby="qCounter_accordion" data-bs-parent="#accordionCustomizePanel">
                <div class="accordion-body">

                    <div class="row g-2">

                        <div class="col-12">
                            <div class="customize-fields">
                                <div class="form-check d-flex align-items-center gap-2">
                                    <input class="form-check-input" type="checkbox" id="cheackQtCount">
                                    <label class="form-check-label" for="cheackQtCount">Question Type Count</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="customize-fields">
                                <div class="form-check d-flex align-items-center gap-2">
                                    <input class="form-check-input" type="checkbox" id="cheackDiffCount">
                                    <label class="form-check-label" for="cheackDiffCount">Difficulty Count</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="customize-fields">
                                <div class="form-check d-flex align-items-center gap-2">
                                    <input class="form-check-input" type="checkbox" id="cheackBloomCount" checked>
                                    <label class="form-check-label" for="cheackBloomCount">Bloom's Count</label>
                                </div>
                            </div>
                        </div>

                    </div>

                </div>
            </div>
        </div>

        {{-- Logos --}}
        <div class="accordion-item">
            <h2 class="accordion-header" id="qpLogo_accordion">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_qpLogo_accordion" aria-expanded="false" aria-controls="collapse_qpLogo_accordion">
                    Logos
                </button>
            </h2>
            <div id="collapse_qpLogo_accordion" class="accordion-collapse collapse" aria-labelledby="qpLogo_accordion" data-bs-parent="#accordionCustomizePanel">
                <div class="accordion-body">

                    <div class="row g-2">
                        @foreach (['Left', 'Right'] as $side)
                        <div class="col-12">
                            <div class="customize-fields">
                                <div class="d-flex align-items-center justify-content-between gap-1 mb-2">
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" id="cheackQpLogo{{ $side }}" checked>
                                        <label class="form-check-label" for="cheackQpLogo{{ $side }}"><strong>{{ $side }} Logo</strong></label>
                                    </div>

                                    <button type="button" class="btn btn-sm btn-outline-dark d-none" id="qpLogo{{ $side }}Reset" title="Reset logo and size">
                                        <i class="bi bi-arrow-counterclockwise"></i>
                                    </button>
                                </div>

                                <input type="file" class="form-control mb-1" id="qpLogo{{ $side }}" accept="image/png,image/jpeg,image/webp,image/gif,image/svg+xml">

                                <div class="input-group input-group-sm">
                                    <input type="number" class="form-control" id="qpLogo{{ $side }}Width" aria-label="{{ $side }} logo width" min="20" max="130" value="70">
                                    <span class="input-group-text">×</span>
                                    <input type="number" class="form-control" id="qpLogo{{ $side }}Height" aria-label="{{ $side }} logo height" min="20" max="130" value="50">
                                    <span class="input-group-text">px</span>
                                </div>

                                <div id="qpLogo{{ $side }}Error" class="text-danger small mt-1 d-none"></div>
                            </div>
                        </div>
                        @endforeach
                    </div>


                </div>
            </div>
        </div>
    </div>

</div>

