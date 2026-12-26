<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'ReEnroll')</title>
        @vite(['resources/css/portal.css', 'resources/js/portal.js'])
    </head>
    <body class="bg-light">
        <nav class="navbar navbar-expand-lg bg-white border-bottom">
            <div class="container">
                <a class="navbar-brand fw-semibold" href="{{ auth()->user()->hasRole(\App\Models\User::ROLE_ADMIN) ? route('admin.dashboard') : route('dashboard') }}">
                    ReEnroll
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#portal-navigation" aria-controls="portal-navigation" aria-expanded="false" aria-label="{{ __('Toggle navigation') }}">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="portal-navigation">
                    <ul class="navbar-nav me-auto">
                        @if (auth()->user()->hasRole(\App\Models\User::ROLE_ADMIN))
                            <li class="nav-item"><a class="nav-link" href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                            <li class="nav-item"><a class="nav-link" href="{{ route('admin.academic-sessions.index') }}">Academic sessions</a></li>
                            <li class="nav-item"><a class="nav-link" href="{{ route('admin.semesters.index') }}">Semesters</a></li>
                            <li class="nav-item"><a class="nav-link" href="{{ route('admin.admission-cycles.index') }}">Re-enrollment cycles</a></li>
                            <li class="nav-item"><a class="nav-link" href="{{ route('admin.students.index') }}">Students</a></li>
                            <li class="nav-item"><a class="nav-link" href="{{ route('admin.applications.index') }}">Applications</a></li>
                            <li class="nav-item"><a class="nav-link" href="{{ route('admin.users.index') }}">User roles</a></li>
                        @else
                            <li class="nav-item"><a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a></li>
                            <li class="nav-item"><a class="nav-link" href="{{ route('student.profile') }}">My profile</a></li>
                            <li class="nav-item"><a class="nav-link" href="{{ route('student.applications.index') }}">My applications</a></li>
                        @endif
                    </ul>
                    <div class="d-flex align-items-center gap-3">
                        <span class="text-secondary">{{ auth()->user()->name }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="btn btn-outline-secondary btn-sm" type="submit">Log out</button>
                        </form>
                    </div>
                </div>
            </div>
        </nav>

        <main class="container py-4">
            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </body>
</html>
