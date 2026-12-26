@extends('layouts.portal')

@section('title', 'Review application | ReEnroll')

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.applications.index') }}" class="text-decoration-none">← Applications</a>
        <h1 class="h3 mt-3 mb-1">Application #{{ $application->id }}</h1>
        <p class="text-secondary mb-0">{{ $application->student->user->name }} · {{ $application->student->admission_number }}</p>
    </div>

    <div class="card mb-4">
        <dl class="row card-body mb-0">
            <dt class="col-sm-3">Academic cycle</dt>
            <dd class="col-sm-9">{{ $application->admissionCycle->academicSession->name }} · {{ $application->admissionCycle->semester->name }}</dd>
            <dt class="col-sm-3">Classification</dt>
            <dd class="col-sm-9">{{ str_replace('_', ' ', ucfirst($application->category)) }}</dd>
            <dt class="col-sm-3">Status</dt>
            <dd class="col-sm-9">{{ ucfirst($application->status) }}</dd>
            <dt class="col-sm-3">Submitted</dt>
            <dd class="col-sm-9">{{ $application->submitted_at->format('d M Y H:i') }}</dd>
            @if ($application->reviewed_at)
                <dt class="col-sm-3">Reviewed</dt>
                <dd class="col-sm-9">{{ $application->reviewed_at->format('d M Y H:i') }} by {{ $application->reviewer->name }}</dd>
                <dt class="col-sm-3">Review remarks</dt>
                <dd class="col-sm-9">{{ $application->review_remarks ?: 'None' }}</dd>
            @endif
        </dl>
    </div>

    @if ($application->status === \App\Models\ReadmissionApplication::STATUS_SUBMITTED)
        <div class="card mb-4">
            <div class="card-header">Record review decision</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.applications.review', $application) }}">
                    @csrf
                    @method('PATCH')
                    <div class="mb-3">
                        <label for="status" class="form-label">Decision</label>
                        <select id="status" name="status" class="form-select" required>
                            <option value="">Choose a decision</option>
                            <option value="approved" @selected(old('status') === 'approved')>Approve</option>
                            <option value="rejected" @selected(old('status') === 'rejected')>Reject</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="remarks" class="form-label">Remarks (required for rejection)</label>
                        <textarea id="remarks" name="remarks" rows="3" maxlength="2000" class="form-control">{{ old('remarks') }}</textarea>
                    </div>
                    <button class="btn btn-primary" type="submit">Save decision</button>
                </form>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-header">Status history</div>
        <ul class="list-group list-group-flush">
            @forelse ($application->statusLogs->sortBy('created_at') as $log)
                <li class="list-group-item">
                    <strong>{{ $log->from_status ? ucfirst($log->from_status).' → ' : '' }}{{ ucfirst($log->to_status) }}</strong>
                    <span class="text-secondary"> · {{ $log->actor?->name ?? 'Student' }} · {{ $log->created_at->format('d M Y H:i') }}</span>
                    @if ($log->remarks)<p class="mb-0 mt-1">{{ $log->remarks }}</p>@endif
                </li>
            @empty
                <li class="list-group-item text-secondary">No status events recorded.</li>
            @endforelse
        </ul>
    </div>
@endsection
