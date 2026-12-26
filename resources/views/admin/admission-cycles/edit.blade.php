@extends('layouts.portal')

@section('title', 'Edit re-enrollment cycle')

@section('content')
    <h1 class="h3 mb-3">Edit re-enrollment cycle</h1>
    @include('admin.admission-cycles.form', [
        'formAction' => route('admin.admission-cycles.update', $admissionCycle),
        'method' => 'PUT',
    ])
@endsection
