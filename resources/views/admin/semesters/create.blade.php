@extends('layouts.portal')

@section('title', 'Create semester')

@section('content')
    <h1 class="h3 mb-3">Create semester</h1>
    @include('admin.semesters.form', [
        'formAction' => route('admin.semesters.store'),
        'method' => 'POST',
    ])
@endsection
