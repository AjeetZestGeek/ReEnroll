@extends('layouts.portal')

@section('title', 'Create academic session')

@section('content')
    <h1 class="h3 mb-3">Create academic session</h1>
    @include('admin.academic-sessions.form', [
        'formAction' => route('admin.academic-sessions.store'),
        'method' => 'POST',
    ])
@endsection
