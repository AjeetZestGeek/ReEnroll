@extends('layouts.portal')

@section('title', 'Re-enrollment cycles')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Re-enrollment cycles</h1>
        <a class="btn btn-primary" href="{{ route('admin.admission-cycles.create') }}">Add cycle</a>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead>
                    <tr>
                        <th>Academic session</th>
                        <th>Semester</th>
                        <th>Application window</th>
                        <th>Backlog rule</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cycles as $cycle)
                        <tr>
                            <td>{{ $cycle->academicSession->name }}</td>
                            <td>{{ $cycle->semester->name }}</td>
                            <td>{{ $cycle->application_starts_at->format('M j, Y H:i') }} – {{ $cycle->application_ends_at->format('M j, Y H:i') }}</td>
                            <td>
                                @if ($cycle->allows_backlog)
                                    Allowed{{ $cycle->maximum_missed_cycles === null ? ' (unlimited)' : ' (up to '.$cycle->maximum_missed_cycles.')' }}
                                @else
                                    Not allowed
                                @endif
                            </td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.admission-cycles.edit', $cycle) }}">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="text-center py-4" colspan="5">No cycles configured.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $cycles->links() }}</div>
@endsection
