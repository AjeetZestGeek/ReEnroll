@extends('layouts.portal')

@section('title', 'Edit student profile | ReEnroll')

@section('content')
    <div class="mb-4">
        <h1 class="h3 mb-1">Edit student profile</h1>
        <p class="text-secondary mb-0">{{ $student->user->name }} · {{ $student->admission_number }}</p>
    </div>

    <form method="POST" action="{{ route('admin.students.update', $student) }}" class="card">
        @csrf
        @method('PUT')
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="program" class="form-label">Program</label>
                    <input id="program" name="program" value="{{ old('program', $student->program) }}" class="form-control" maxlength="150" required>
                </div>
                <div class="col-md-6">
                    <label for="department" class="form-label">Department</label>
                    <input id="department" name="department" value="{{ old('department', $student->department) }}" class="form-control" maxlength="150" required>
                </div>
                <div class="col-md-6">
                    <label for="phone" class="form-label">Phone</label>
                    <input id="phone" name="phone" value="{{ old('phone', $student->phone) }}" class="form-control" maxlength="30">
                </div>
                <div class="col-md-6">
                    <label for="date_of_birth" class="form-label">Date of birth</label>
                    <input id="date_of_birth" type="date" name="date_of_birth" value="{{ old('date_of_birth', $student->date_of_birth?->toDateString()) }}" class="form-control">
                </div>
            </div>
            <p class="form-text mt-3 mb-0">Admission number and academic history are preserved and cannot be edited here.</p>
        </div>
        <div class="card-footer d-flex gap-2">
            <button class="btn btn-primary" type="submit">Save profile</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.students.show', $student) }}">Cancel</a>
        </div>
    </form>
@endsection
