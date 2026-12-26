@extends('layouts.portal')

@section('title', 'Students | ReEnroll')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-1">Students</h1>
            <p class="text-secondary mb-0">Student profiles and preserved admission history.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('admin.students.create') }}">Add student profile</a>
    </div>

    <form method="GET" action="{{ route('admin.students.index') }}" class="card card-body mb-3">
        <div class="row g-3 align-items-end">
            <div class="col-sm-6 col-md-4">
                <label class="form-label" for="category">Current admission category</label>
                <select class="form-select" id="category" name="category">
                    <option value="">All categories</option>
                    <option value="regular" @selected($category === 'regular')>Regular</option>
                    <option value="backlog_ex_regular" @selected($category === 'backlog_ex_regular')>Backlog / Ex-Regular</option>
                </select>
            </div>
            <div class="col-auto d-flex gap-2">
                <button class="btn btn-primary" type="submit">Filter</button>
                <a class="btn btn-outline-secondary" href="{{ route('admin.students.index') }}">Reset</a>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Admission no.</th><th>Student</th><th>Program</th><th>Current category</th><th>History records</th><th></th></tr></thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr>
                            <td>{{ $student->admission_number }}</td>
                            <td>{{ $student->user->name }}<br><span class="text-secondary small">{{ $student->user->email }}</span></td>
                            <td>{{ $student->program }}<br><span class="text-secondary small">{{ $student->department }}</span></td>
                            <td>{{ $student->latestAdmissionHistory ? str_replace('_', ' ', ucfirst($student->latestAdmissionHistory->category)) : 'Not recorded' }}</td>
                            <td>{{ $student->admission_histories_count }}</td>
                            <td><a href="{{ route('admin.students.show', $student) }}">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-4">No student profiles match this category.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $students->links() }}</div>
    </div>
@endsection
