<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('roles')->latest()->get();

        return view(
            'admin.users.index',
            compact('users')
        );
    }

    public function show(User $user)
    {
        $user->load('roles');

        return view(
            'admin.users.show',
            compact('user')
        );
    }

    public function edit(User $user)
    {
        $roles = Role::all();

        return view(
            'admin.users.edit',
            compact('user', 'roles')
        );
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        $user->roles()->sync($validated['roles'] ?? []);

        Log::info('admin.user.updated', [
            'target_user_id' => $user->id,
            'admin_user_id' => auth()->id(),
            'role_count' => count($validated['roles'] ?? []),
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with(
                'success',
                'User updated successfully.'
            );
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            Log::warning('admin.user.self_delete_blocked', [
                'admin_user_id' => auth()->id(),
            ]);

            return back()->with(
                'error',
                'You cannot delete your own administrator account.'
            );
        }

        $targetUserId = $user->id;
        $user->delete();

        Log::info('admin.user.deleted', [
            'target_user_id' => $targetUserId,
            'admin_user_id' => auth()->id(),
        ]);

        return back()->with(
            'success',
            'User deleted successfully.'
        );
    }
}
