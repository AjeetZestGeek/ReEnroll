@extends('layouts.portal')

@section('title', 'Applications | ReEnroll')

@section('content')
    <div class="mb-4">
        <h1 class="h3 mb-1">Re-enrollment applications</h1>
        <p class="text-secondary mb-0">Review each application and retain its status history.</p>
    </div>

    <form method="GET" action="{{ route('admin.applications.index') }}" class="card card-body mb-3">
        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label" for="academic_session_id">Academic session</label>
                <select class="form-select" id="academic_session_id" name="academic_session_id">
                    <option value="">All sessions</option>
                    @foreach ($academicSessions as $session)
                        <option value="{{ $session->id }}" @selected(($filters['academic_session_id'] ?? '') == $session->id)>{{ $session->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="semester_id">Semester</label>
                <select class="form-select" id="semester_id" name="semester_id">
                    <option value="">All semesters</option>
                    @foreach ($semesters as $semester)
                        <option value="{{ $semester->id }}" @selected(($filters['semester_id'] ?? '') == $semester->id)>{{ $semester->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="category">Classification</label>
                <select class="form-select" id="category" name="category">
                    <option value="">All classifications</option>
                    <option value="regular" @selected(($filters['category'] ?? '') === 'regular')>Regular</option>
                    <option value="backlog_ex_regular" @selected(($filters['category'] ?? '') === 'backlog_ex_regular')>Backlog / Ex-Regular</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="status">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="">All statuses</option>
                    @foreach (['submitted', 'approved', 'rejected'] as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary" type="submit">Filter</button>
                <a class="btn btn-outline-secondary" href="{{ route('admin.applications.index') }}">Reset</a>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Student</th><th>Cycle</th><th>Classification</th><th>Submitted</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($applications as $application)
                        <tr>
                            <td>{{ $application->student->user->name }}<br><span class="text-secondary small">{{ $application->student->admission_number }}</span></td>
                            <td>{{ $application->admissionCycle->academicSession->name }}<br>{{ $application->admissionCycle->semester->name }}</td>
                            <td>{{ str_replace('_', ' ', ucfirst($application->category)) }}</td>
                            <td>{{ $application->submitted_at->format('d M Y H:i') }}</td>
                            <td><span class="badge text-bg-{{ $application->status === 'submitted' ? 'warning' : ($application->status === 'approved' ? 'success' : 'danger') }}">{{ ucfirst($application->status) }}</span></td>
                            <td><a href="{{ route('admin.applications.show', $application) }}">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">No applications have been submitted.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $applications->links() }}</div>
    </div>
@endsection
