<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    // List users with search & pagination
    public function index(Request $request)
    {
        $query = User::query()->with('roles');

        if ($search = $request->get('search')) {
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Optionally filter by role
        if ($role = $request->get('role')) {
            $query->whereHas('roles', fn($q) => $q->where('name', $role));
        }

        $users = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();

        // get list of roles to show in dropdown
        $roles = \Spatie\Permission\Models\Role::pluck('name');

        return view('admin.users.index', compact('users', 'roles'));
    }

    // Show edit form (not required but included)
    public function edit(User $user)
    {
        $roles = \Spatie\Permission\Models\Role::pluck('name');
        return view('admin.users.edit', compact('user', 'roles'));
    }

    // Update user (role change)
    public function update(Request $request, User $user)
    {
        $request->validate([
            'role' => ['nullable', 'string', 'exists:roles,name'],
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255'],
        ]);

        if ($request->filled('name')) {
            $user->name = $request->input('name');
            $user->save();
        }

        if ($request->filled('email')) {
            $user->email = $request->input('email');
            $user->save();
        }

        if ($role = $request->input('role')) {
            // Replace roles with selected single role:
            $user->syncRoles([$role]);
        }

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    }

    // Delete user
    public function destroy(User $user)
    {
        // Prevent deleting yourself accidentally (optional)
        if (auth()->id() === $user->id) {
            return redirect()->route('admin.users.index')->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted.');
    }
}
