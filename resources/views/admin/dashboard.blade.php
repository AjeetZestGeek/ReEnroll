@extends('layouts.portal')

@section('title', 'Admin dashboard | ReEnroll')

@section('content')
    <div class="mb-4">
        <h1 class="h3 mb-1">Admin dashboard</h1>
        <p class="text-secondary mb-0">Manage academic configuration, student records, and re-enrollment decisions.</p>
    </div>

    <div class="row g-3 mb-4">
        @foreach ([
            ['Total students', $totalStudents],
            ['Approved regular re-admissions', $regularReadmissions],
            ['Backlog / ex-regular students', $backlogStudents],
            ['Pending applications', $pendingApplications],
            ['Approved applications', $approvedApplications],
            ['Rejected applications', $rejectedApplications],
        ] as [$label, $value])
            <div class="col-sm-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-body">
                        <p class="text-secondary mb-1">{{ $label }}</p>
                        <p class="display-6 mb-0">{{ $value }}</p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3">
        @foreach ([
            ['Academic sessions', route('admin.academic-sessions.index'), 'Configure academic-year dates.'],
            ['Semesters', route('admin.semesters.index'), 'Maintain the ordered semester catalog.'],
            ['Re-enrollment cycles', route('admin.admission-cycles.index'), 'Set application windows and backlog rules.'],
            ['Students', route('admin.students.index'), 'Manage profiles and initial admission history.'],
            ['Applications', route('admin.applications.index'), 'Review submitted applications and preserve decisions.'],
            ['User roles', route('admin.users.index'), 'Assign administrator and student access.'],
        ] as [$title, $url, $description])
            <div class="col-md-6 col-xl-4">
                <a class="card h-100 text-decoration-none text-dark" href="{{ $url }}">
                    <div class="card-body">
                        <h2 class="h5">{{ $title }}</h2>
                        <p class="text-secondary mb-0">{{ $description }}</p>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
@endsection
