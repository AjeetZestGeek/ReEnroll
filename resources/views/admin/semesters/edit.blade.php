@extends('layouts.portal')

@section('title', 'Edit semester')

@section('content')
    <h1 class="h3 mb-3">Edit semester</h1>
    @include('admin.semesters.form', [
        'formAction' => route('admin.semesters.update', $semester),
        'method' => 'PUT',
    ])
@endsection
