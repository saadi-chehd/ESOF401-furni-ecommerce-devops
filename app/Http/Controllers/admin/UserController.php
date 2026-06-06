<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;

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
            compact('user','roles')
        );
    }

    public function update(Request $request, User $user)
    {
        $user->update([
            'name' => $request->name,
            'email' => $request->email,
        ]);

        $user->roles()->sync(
            $request->roles ?? []
        );

        return redirect()
            ->route('admin.users.index')
            ->with(
                'success',
                'User updated successfully.'
            );
    }

    public function destroy(User $user)
    {
        $user->delete();

        return back();
    }
}
