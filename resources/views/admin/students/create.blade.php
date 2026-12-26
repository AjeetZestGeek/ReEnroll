@extends('layouts.portal')

@section('title', 'Create student profile | ReEnroll')

@section('content')
    <div class="mb-4">
        <h1 class="h3 mb-1">Create student profile</h1>
        <p class="text-secondary mb-0">Link a registered student account and record its initial admission history.</p>
    </div>

    @if ($users->isEmpty())
        <div class="alert alert-info">There are no student accounts available to link. A student must register before an administrator can create their profile.</div>
    @else
        @include('admin.students.form', ['action' => route('admin.students.store')])
    @endif
@endsection
