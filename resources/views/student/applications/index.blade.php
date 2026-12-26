@extends('layouts.portal')

@section('title', 'My applications | ReEnroll')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1">My applications</h1>
            <p class="text-secondary mb-0">View current decisions and status history.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('student.applications.create') }}">Check eligibility</a>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Cycle</th><th>Classification</th><th>Submitted</th><th>Status</th><th>Decision / history</th></tr></thead>
                <tbody>
                    @forelse ($applications as $application)
                        <tr>
                            <td>{{ $application->admissionCycle->academicSession->name }} · {{ $application->admissionCycle->semester->name }}</td>
                            <td>{{ str_replace('_', ' ', ucfirst($application->category)) }}</td>
                            <td>{{ $application->submitted_at->format('d M Y H:i') }}</td>
                            <td><span class="badge text-bg-{{ $application->status === 'submitted' ? 'warning' : ($application->status === 'approved' ? 'success' : 'danger') }}">{{ ucfirst($application->status) }}</span></td>
                            <td>
                                @if ($application->review_remarks)<p class="mb-1">{{ $application->review_remarks }}</p>@endif
                                @foreach ($application->statusLogs as $log)
                                    <div class="small text-secondary">{{ ucfirst($log->to_status) }} · {{ $log->created_at->format('d M Y H:i') }}</div>
                                @endforeach
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-4">You have not submitted an application.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $applications->links() }}</div>
    </div>
@endsection
