@extends('layouts.portal')

@section('title', 'User roles | ReEnroll')

@section('content')
    <div class="mb-4">
        <h1 class="h3 mb-1">User roles</h1>
        <p class="text-secondary mb-0">Assign administrator or student access to registered accounts.</p>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Name</th><th>Email</th><th>Current role</th><th>Change role</th></tr></thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ ucfirst($user->role) }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.users.role.update', $user) }}" class="d-flex gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select class="form-select form-select-sm" name="role" aria-label="Role for {{ $user->name }}">
                                        <option value="student" @selected($user->role === 'student')>Student</option>
                                        <option value="admin" @selected($user->role === 'admin')>Admin</option>
                                    </select>
                                    <button class="btn btn-sm btn-outline-primary text-nowrap" type="submit">Save</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-body">{{ $users->links() }}</div>
    </div>
@endsection
