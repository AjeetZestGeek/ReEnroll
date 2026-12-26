@extends('layouts.portal')

@section('title', 'Student dashboard | ReEnroll')

@section('content')
    <div class="mb-4">
        <h1 class="h3 mb-1">Welcome, {{ auth()->user()->name }}</h1>
        <p class="text-secondary mb-0">Review your academic progress, current eligibility, and application status.</p>
    </div>

    @if (! $student)
        <div class="alert alert-info">
            Your account is registered, but an administrator must create your student profile and initial admission history before you can apply.
        </div>
        <a class="btn btn-outline-primary" href="{{ route('student.profile') }}">View profile status</a>
    @else
        <div class="d-flex flex-wrap gap-2 mb-4">
            <a class="btn btn-primary" href="{{ route('student.applications.create') }}">Check eligibility and apply</a>
            <a class="btn btn-outline-primary" href="{{ route('student.applications.index') }}">My applications</a>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6 col-xl-3">
                <div class="card h-100"><div class="card-body">
                    <p class="text-secondary mb-1">Student number</p>
                    <p class="h5 mb-0">{{ $student->admission_number }}</p>
                </div></div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="card h-100"><div class="card-body">
                    <p class="text-secondary mb-1">Program / department</p>
                    <p class="h5 mb-0">{{ $student->program }} / {{ $student->department }}</p>
                </div></div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="card h-100"><div class="card-body">
                    <p class="text-secondary mb-1">Current academic session</p>
                    <p class="h5 mb-0">{{ $currentCycle?->academicSession->name ?? $latestHistory?->academicSession->name ?? 'Not recorded' }}</p>
                </div></div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="card h-100"><div class="card-body">
                    <p class="text-secondary mb-1">Latest recorded semester</p>
                    <p class="h5 mb-0">{{ $latestHistory?->semester->name ?? 'Not recorded' }}</p>
                </div></div>
            </div>
        </div>

        <section class="card mb-4">
            <div class="card-header">Current eligibility and available cycles</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Cycle</th><th>Pending semester</th><th>Eligibility</th><th>Category</th></tr></thead>
                    <tbody>
                        @forelse ($openCycles as $item)
                            <tr>
                                <td>{{ $item['cycle']->academicSession->name }} · {{ $item['cycle']->semester->name }}</td>
                                <td>{{ $item['decision']->requiredSemester?->name ?? '-' }}</td>
                                <td>
                                    <span class="badge text-bg-{{ $item['decision']->eligible ? 'success' : 'secondary' }}">
                                        {{ $item['decision']->eligible ? 'Eligible' : 'Not eligible' }}
                                    </span>
                                    <div class="small text-secondary mt-1">{{ $item['decision']->message }}</div>
                                </td>
                                <td>{{ $item['decision']->category ? str_replace('_', ' ', ucfirst($item['decision']->category)) : '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-secondary py-3">There are no open application cycles right now.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card mb-4">
            <div class="card-header">Recent application status</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Cycle</th><th>Submitted</th><th>Category</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($applications as $application)
                            <tr>
                                <td>{{ $application->admissionCycle->academicSession->name }} · {{ $application->admissionCycle->semester->name }}</td>
                                <td>{{ $application->submitted_at->format('d M Y H:i') }}</td>
                                <td>{{ str_replace('_', ' ', ucfirst($application->category)) }}</td>
                                <td>{{ ucfirst($application->status) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-secondary py-3">No applications submitted.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <div>Admission history</div>
                <div class="small text-secondary">
                    Last completed cycle:
                    @if ($lastCompletedHistory)
                        {{ $lastCompletedHistory->academicSession->name }} · {{ $lastCompletedHistory->semester->name }}
                        ({{ $lastCompletedHistory->completed_at->format('d M Y') }})
                    @else
                        None recorded
                    @endif
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Academic session</th><th>Semester</th><th>Status</th><th>Classification</th></tr></thead>
                    <tbody>
                        @forelse ($history as $record)
                            <tr>
                                <td>{{ $record->academicSession->name }}</td>
                                <td>{{ $record->semester->name }}</td>
                                <td>{{ $record->completed_at ? 'Completed '.$record->completed_at->format('d M Y') : 'In progress' }}</td>
                                <td>{{ str_replace('_', ' ', ucfirst($record->category)) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-secondary py-3">No admission history is recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
@endsection
