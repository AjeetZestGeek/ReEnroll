@extends('layouts.portal')

@section('title', 'Create re-enrollment cycle')

@section('content')
    <h1 class="h3 mb-3">Create re-enrollment cycle</h1>
    @include('admin.admission-cycles.form', [
        'formAction' => route('admin.admission-cycles.store'),
        'method' => 'POST',
    ])
@endsection
