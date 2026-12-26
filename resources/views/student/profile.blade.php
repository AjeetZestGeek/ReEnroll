@extends('layouts.portal')

@section('title', 'My profile | ReEnroll')

@section('content')
    <div class="mb-4">
        <h1 class="h3 mb-1">My student profile</h1>
        <p class="text-secondary mb-0">Academic identity and admission history are maintained by the administration.</p>
    </div>

    @if (! $student)
        <div class="alert alert-info">
            No student profile is linked to this login yet. Contact the administration to have your account linked to your admission number and initial academic history.
        </div>
    @else
        <div class="card mb-4">
            <dl class="row card-body mb-0">
                <dt class="col-sm-3">Name</dt><dd class="col-sm-9">{{ $student->user->name }}</dd>
                <dt class="col-sm-3">Admission number</dt><dd class="col-sm-9">{{ $student->admission_number }}</dd>
                <dt class="col-sm-3">Email</dt><dd class="col-sm-9">{{ $student->user->email }}</dd>
                <dt class="col-sm-3">Program</dt><dd class="col-sm-9">{{ $student->program }}</dd>
                <dt class="col-sm-3">Department</dt><dd class="col-sm-9">{{ $student->department }}</dd>
                <dt class="col-sm-3">Phone</dt><dd class="col-sm-9">{{ $student->phone ?: 'Not provided' }}</dd>
            </dl>
        </div>

        <div class="card">
            <div class="card-header">Admission history</div>
            <ul class="list-group list-group-flush">
                @forelse ($student->admissionHistories->sortBy('id') as $record)
                    <li class="list-group-item">
                        <strong>{{ $record->academicSession->name }} · {{ $record->semester->name }}</strong>
                        <span class="text-secondary"> · {{ $record->completed_at ? 'Completed '.$record->completed_at->format('d M Y') : 'In progress' }}</span>
                    </li>
                @empty
                    <li class="list-group-item text-secondary">No admission history is recorded.</li>
                @endforelse
            </ul>
        </div>
    @endif
@endsection
