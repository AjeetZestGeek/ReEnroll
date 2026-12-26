<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserRoleController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::query()
                ->orderBy('name')
                ->paginate(20),
        ]);
    }

    public function update(UpdateUserRoleRequest $request, User $user): RedirectResponse
    {
        $role = $request->validated('role');

        DB::transaction(function () use ($request, $user, $role) {
            $target = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($target->is($request->user()) && $role !== User::ROLE_ADMIN) {
                throw ValidationException::withMessages([
                    'role' => 'You cannot remove your own administrator access.',
                ]);
            }

            if (
                $target->role === User::ROLE_ADMIN
                && $role !== User::ROLE_ADMIN
                && User::query()->where('role', User::ROLE_ADMIN)->count() <= 1
            ) {
                throw ValidationException::withMessages([
                    'role' => 'The last administrator cannot be demoted.',
                ]);
            }

            $target->update(['role' => $role]);
        });

        return to_route('admin.users.index')->with('status', 'User role updated.');
    }
}
