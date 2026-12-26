@extends('layouts.portal')

@section('title', 'Edit academic session')

@section('content')
    <h1 class="h3 mb-3">Edit academic session</h1>
    @include('admin.academic-sessions.form', [
        'formAction' => route('admin.academic-sessions.update', $academicSession),
        'method' => 'PUT',
    ])
@endsection
