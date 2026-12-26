@extends('layouts.portal')

@section('title', 'Student record | ReEnroll')

@section('content')
    <div class="d-flex justify-content-between align-items-start mb-4">
        <div>
            <h1 class="h3 mb-1">{{ $student->user->name }}</h1>
            <p class="text-secondary mb-0">{{ $student->admission_number }} · {{ $student->user->email }}</p>
        </div>
        <a class="btn btn-outline-primary" href="{{ route('admin.students.edit', $student) }}">Edit profile</a>
    </div>

    <div class="card mb-4">
        <div class="card-header">Student details</div>
        <dl class="row card-body mb-0">
            <dt class="col-sm-3">Program</dt><dd class="col-sm-9">{{ $student->program }}</dd>
            <dt class="col-sm-3">Department</dt><dd class="col-sm-9">{{ $student->department }}</dd>
            <dt class="col-sm-3">Phone</dt><dd class="col-sm-9">{{ $student->phone ?: 'Not provided' }}</dd>
            <dt class="col-sm-3">Date of birth</dt><dd class="col-sm-9">{{ $student->date_of_birth?->format('d M Y') ?? 'Not provided' }}</dd>
        </dl>
    </div>

    <div class="card mb-4">
        <div class="card-header">Admission history</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Session</th><th>Semester</th><th>Classification</th><th>Completion</th><th></th></tr></thead>
                <tbody>
                    @forelse ($student->admissionHistories as $history)
                        <tr>
                            <td>{{ $history->academicSession->name }}</td>
                            <td>{{ $history->semester->name }}</td>
                            <td>{{ str_replace('_', ' ', ucfirst($history->category)) }}</td>
                            <td>{{ $history->completed_at?->format('d M Y') ?? 'In progress' }}</td>
                            <td>
                                @if (! $history->completed_at)
                                    <form method="POST" action="{{ route('admin.students.admission-histories.complete', [$student, $history]) }}" class="d-flex gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input class="form-control form-control-sm" type="date" name="completed_at" aria-label="Completion date for {{ $history->semester->name }}" min="{{ $history->academicSession->starts_on->toDateString() }}" max="{{ now()->toDateString() }}" required>
                                        <button class="btn btn-sm btn-outline-primary text-nowrap" type="submit">Record completion</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-3">No admission history recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer text-secondary small">Admission records are retained. Approvals append records, and each semester's completion date can be recorded once.</div>
    </div>

    <div class="card">
        <div class="card-header">Re-enrollment applications</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Cycle</th><th>Submitted</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($student->readmissionApplications as $application)
                        <tr>
                            <td>{{ $application->admissionCycle->academicSession->name }} · {{ $application->admissionCycle->semester->name }}</td>
                            <td>{{ $application->submitted_at->format('d M Y H:i') }}</td>
                            <td>{{ ucfirst($application->status) }}</td>
                            <td><a href="{{ route('admin.applications.show', $application) }}">Review details</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary py-3">No applications submitted.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
