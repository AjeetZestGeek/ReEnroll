@extends('layouts.portal')

@section('title', 'Apply for re-enrollment | ReEnroll')

@section('content')
    <div class="mb-4">
        <h1 class="h3 mb-1">Check eligibility</h1>
        <p class="text-secondary mb-0">Eligibility is checked again by the server when you submit.</p>
    </div>

    @forelse ($cycles as $entry)
        @php($cycle = $entry['cycle'])
        @php($decision = $entry['decision'])
        <div class="card mb-3">
            <div class="card-body d-flex flex-column flex-md-row justify-content-between gap-3">
                <div>
                    <h2 class="h5 mb-1">{{ $cycle->academicSession->name }} · {{ $cycle->semester->name }}</h2>
                    <p class="text-secondary mb-1">Application window: {{ $cycle->application_starts_at->format('d M Y') }} – {{ $cycle->application_ends_at->format('d M Y') }}</p>
                    <p class="mb-0 {{ $decision->eligible ? 'text-success' : 'text-secondary' }}">{{ $decision->message }}</p>
                </div>
                @if ($decision->eligible)
                    <form method="POST" action="{{ route('student.applications.store') }}" class="align-self-md-center">
                        @csrf
                        <input type="hidden" name="admission_cycle_id" value="{{ $cycle->id }}">
                        <button class="btn btn-primary" type="submit">Submit application</button>
                    </form>
                @else
                    <span class="badge text-bg-secondary align-self-md-center">Not eligible</span>
                @endif
            </div>
        </div>
    @empty
        <div class="alert alert-info">There are no open re-enrollment cycles at this time.</div>
    @endforelse
@endsection
