@extends('layouts.portal')

@section('title', 'Academic sessions')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Academic sessions</h1>
        <a class="btn btn-primary" href="{{ route('admin.academic-sessions.create') }}">Add session</a>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Starts</th>
                        <th>Ends</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($academicSessions as $academicSession)
                        <tr>
                            <td>{{ $academicSession->name }}</td>
                            <td>{{ $academicSession->starts_on->format('M j, Y') }}</td>
                            <td>{{ $academicSession->ends_on->format('M j, Y') }}</td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.academic-sessions.edit', $academicSession) }}">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="text-center py-4" colspan="4">No academic sessions configured.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $academicSessions->links() }}</div>
@endsection
