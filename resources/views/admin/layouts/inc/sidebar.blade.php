<!-- ======= Sidebar ======= -->
<aside id="sidebar" class="sidebar">

    <ul class="sidebar-nav" id="sidebar-nav">

        {{-- Start Dashboard Nav --}}
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.dashboard') ? '' : 'collapsed' }}" href="{{ route('admin.dashboard') }}">
                <i class="bi bi-grid"></i>
                <span>Dashboard</span>
            </a>
        </li>
        {{-- End Dashboard Nav --}}

        <li class="nav-heading d-none">
            <span>Academic</span>
        </li>

        {{-- Start Academic Dashboard Nav --}}
        <li class="nav-item d-none">
            <a class="nav-link {{ request()->routeIs('admin.academic.dashboard') ? '' : 'collapsed' }}" href="{{ route('admin.academic.dashboard') }}">
                <i class="bi bi-speedometer2"></i>
                <span>Academic Dashboard</span>
            </a>
        </li>
        {{-- End Academic Dashboard Nav --}}

        {{-- Start Teachers Nav --}}
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.academic.teachers*') ? '' : 'collapsed' }}" data-bs-target="#teachers-nav" data-bs-toggle="collapse" href="#">
                <i class="bi bi-person-workspace"></i><span>Teachers</span><i class="bi bi-chevron-down ms-auto"></i>
            </a>
            <ul id="teachers-nav" class="nav-content collapse {{ request()->routeIs('admin.academic.teachers*') ? 'show' : '' }}" data-bs-parent="#sidebar-nav">
                <li>
                    <a class="{{ request()->routeIs('admin.academic.teachers.create') ? 'active' : '' }}" href="{{ route('admin.academic.teachers.create') }}">
                        <i class="bi bi-circle"></i><span>Add Teacher</span>
                    </a>
                </li>
                <li>
                    <a class="{{ request()->routeIs('admin.academic.teachers.index') ? 'active' : '' }}" href="{{ route('admin.academic.teachers.index') }}">
                        <i class="bi bi-circle"></i><span>Manage Teachers</span>
                    </a>
                </li>
            </ul>
        </li>
        {{-- End Teachers Nav --}}

        {{-- Start Students Nav --}}
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.academic.students*') ? '' : 'collapsed' }}" data-bs-target="#students-nav" data-bs-toggle="collapse" href="#">
                <i class="bi bi-people"></i><span>Students</span><i class="bi bi-chevron-down ms-auto"></i>
            </a>
            <ul id="students-nav" class="nav-content collapse {{ request()->routeIs('admin.academic.students*') ? 'show' : '' }}" data-bs-parent="#sidebar-nav">
                <li>
                    <a class="{{ request()->routeIs('admin.academic.students.create') ? 'active' : '' }}" href="{{ route('admin.academic.students.create') }}">
                        <i class="bi bi-circle"></i><span>Add Student</span>
                    </a>
                </li>
                <li>
                    <a class="{{ request()->routeIs('admin.academic.students.index') ? 'active' : '' }}" href="{{ route('admin.academic.students.index') }}">
                        <i class="bi bi-circle"></i><span>Manage Students</span>
                    </a>
                </li>
            </ul>
        </li>
        {{-- End Students Nav --}}

        {{-- Start Courses Nav --}}
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.academic.courses*') ? '' : 'collapsed' }}" data-bs-target="#courses-nav" data-bs-toggle="collapse" href="#">
                <i class="bi bi-book"></i>
                <span>Courses</span>
                <i class="bi bi-chevron-down ms-auto"></i>
            </a>
            <ul id="courses-nav"
                class="nav-content collapse {{ request()->routeIs('admin.academic.courses*') ? 'show' : '' }}" data-bs-parent="#sidebar-nav">
                <li>
                    <a class="{{ request()->routeIs('admin.academic.courses.create') ? 'active' : '' }}" href="{{ route('admin.academic.courses.create') }}">
                        <i class="bi bi-circle"></i><span>Add Course</span>
                    </a>
                </li>
                <li>
                    <a class="{{ request()->routeIs('admin.academic.courses.index') ? 'active' : '' }}" href="{{ route('admin.academic.courses.index') }}">
                        <i class="bi bi-circle"></i><span>Manage Courses</span>
                    </a>
                </li>
            </ul>
        </li>
        {{-- End Courses Nav --}}

        {{-- Start Enrollments Nav --}}
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.academic.enrollments*') ? '' : 'collapsed' }}" href="{{ route('admin.academic.enrollments.index') }}">
                <i class="bi bi-bookmark-plus"></i>
                <span>Enrollments</span>
            </a>
        </li>
        {{-- End Enrollments Nav --}}

        {{-- Start Exams Nav --}}
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.academic.exams*', 'admin.academic.examRules*', 'admin.academic.examAttempts*') ? '' : 'collapsed' }}" data-bs-target="#exam-nav" data-bs-toggle="collapse" href="#">
                <i class="bi bi-clipboard"></i>
                <span>Exams</span>
                <i class="bi bi-chevron-down ms-auto"></i>
            </a>
            <ul id="exam-nav" class="nav-content collapse {{ request()->routeIs('admin.academic.exams*', 'admin.academic.examRules*', 'admin.academic.examAttempts*') ? 'show' : '' }}" data-bs-parent="#sidebar-nav">
                <li>
                    <a class="{{ request()->routeIs('admin.academic.exams.create') ? 'active' : '' }}" href="{{ route('admin.academic.exams.create') }}">
                        <i class="bi bi-circle"></i><span>Add Exam</span>
                    </a>
                </li>
                <li>
                    <a class="{{ request()->routeIs('admin.academic.exams.index') ? 'active' : '' }}" href="{{ route('admin.academic.exams.index') }}">
                        <i class="bi bi-circle"></i><span>Manage Exams</span>
                    </a>
                </li>
                <li>
                    <a class="{{ request()->routeIs('admin.academic.examRules*') ? 'active' : '' }}" href="{{ route('admin.academic.examRules.index') }}">
                        <i class="bi bi-circle"></i><span>Exam Rules</span>
                    </a>
                </li>
                <li>
                    <a class="{{ request()->routeIs('admin.academic.examAttempts*') ? 'active' : '' }}" href="{{ route('admin.academic.examAttempts.index') }}">
                        <i class="bi bi-circle"></i><span>Exam Attempts</span>
                    </a>
                </li>
            </ul>
        </li>
        {{-- End Exams Nav --}}

        {{-- Start Exams by AI Nav --}}
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.academic.aiExamSets*', 'admin.academic.aiQuestions*') ? '' : 'collapsed' }}" data-bs-target="#ai-exams-nav" data-bs-toggle="collapse" href="#">
                <i class="bi bi-stars"></i><span>AI Exams</span><i class="bi bi-chevron-down ms-auto"></i>
            </a>
            <ul id="ai-exams-nav" class="nav-content collapse {{ request()->routeIs('admin.academic.aiExamSets*', 'admin.academic.aiQuestions*') ? 'show' : '' }}" data-bs-parent="#sidebar-nav">
                <li>
                    <a class="{{ request()->routeIs('admin.academic.aiExamSets.index') ? 'active' : '' }}" href="{{ route('admin.academic.aiExamSets.index') }}">
                        <i class="bi bi-circle"></i><span>AI Exam Sets</span>
                    </a>
                </li>
                <li>
                    <a class="{{ request()->routeIs('admin.academic.aiQuestions.index') ? 'active' : '' }}" href="{{ route('admin.academic.aiQuestions.index') }}">
                        <i class="bi bi-circle"></i><span>AI Questions</span>
                    </a>
                </li>
            </ul>
        </li>
        {{-- End Exams by AI Nav --}}

        {{-- Start Questions Nav --}}
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.academic.questions*', 'admin.academic.questions.library*') ? '' : 'collapsed' }}" data-bs-target="#questions-nav" data-bs-toggle="collapse" href="#">
                <i class="bi bi-file-earmark-text"></i><span>Questions</span><i class="bi bi-chevron-down ms-auto"></i>
            </a>
            <ul id="questions-nav" class="nav-content collapse {{ request()->routeIs('admin.academic.questions*') ? 'show' : '' }}" data-bs-parent="#sidebar-nav">
                <li>
                    <a class="{{ request()->routeIs('admin.academic.questions.create') ? 'active' : '' }}" href="{{ route('admin.academic.questions.create') }}">
                        <i class="bi bi-circle"></i><span>Add Question</span>
                    </a>
                </li>
                <li>
                    <a class="{{ request()->routeIs('admin.academic.questions.index') ? 'active' : '' }}" href="{{ route('admin.academic.questions.index') }}">
                        <i class="bi bi-circle"></i><span>Manage Questions</span>
                    </a>
                </li>
                <li>
                    <a class="{{ request()->routeIs('admin.academic.questions.library.index') ? 'active' : '' }}" href="{{ route('admin.academic.questions.library.index') }}">
                        <i class="bi bi-circle"></i><span>Question Bank</span>
                    </a>
                </li>
            </ul>
        </li>
        {{-- End Questions Nav --}}

        {{-- Start Review Answer Nav --}}
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.academic.reviewAnswer*') ? '' : 'collapsed' }}" href="{{ route('admin.academic.reviewAnswer.index') }}">
                <i class="bi bi-chat-left-text"></i>
                <span>Review Answer</span>
            </a>
        </li>
        {{-- End Review Answer Nav --}}

        {{-- Start Performance Nav --}}
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.academic.performance*') ? '' : 'collapsed' }}" href="{{ route('admin.academic.performance.index') }}">
                <i class="bi bi-graph-up"></i>
                <span>Performance</span>
            </a>
        </li>
        {{-- End Performance Nav --}}

        {{-- Start Proctoring Monitor Nav --}}
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('admin.academic.proctoring*') ? '' : 'collapsed' }}" href="{{ route('admin.academic.proctoring.index') }}">
                <i class="bi bi-shield-exclamation"></i>
                <span>Proctoring Monitor</span>
            </a>
        </li>
        {{-- End Proctoring Monitor Nav --}}

        <li class="nav-heading d-none">
            <span>Corporate</span>
        </li>

        {{-- Start Professional Dashboard Nav --}}
        <li class="nav-item d-none">
            <a class="nav-link {{ request()->routeIs('admin.professional.dashboard') ? '' : 'collapsed' }}" href="{{ route('admin.professional.dashboard') }}">
                <i class="bi bi-speedometer2"></i>
                <span>Professional Dashboard</span>
            </a>
        </li>
        {{-- End Professional Dashboard Nav --}}

    </ul>

</aside>
<!-- End Sidebar-->

