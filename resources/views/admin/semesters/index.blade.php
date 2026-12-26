@extends('layouts.portal')

@section('title', 'Semesters')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Semesters</h1>
        <a class="btn btn-primary" href="{{ route('admin.semesters.create') }}">Add semester</a>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-striped mb-0">
                <thead>
                    <tr><th>Sequence</th><th>Name</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($semesters as $semester)
                        <tr>
                            <td>{{ $semester->sequence }}</td>
                            <td>{{ $semester->name }}</td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.semesters.edit', $semester) }}">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="text-center py-4" colspan="3">No semesters configured.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $semesters->links() }}</div>
@endsection
