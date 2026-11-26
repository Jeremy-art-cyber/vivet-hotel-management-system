<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Administration: user accounts and roles. */
class UserController extends Controller
{
    public function index()
    {
        return view('admin.users.index', ['users' => User::orderBy('role')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['role' => 'staff', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $user = User::create($data + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('admin.users.index')->with('success', "Account created for {$user->name}.");
    }

    public function edit(User $user)
    {
        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate($this->rules($user));
        $active = $request->boolean('is_active');

        if ($user->is($request->user()) && (! $active || $data['role'] !== 'admin')) {
            return back()->withInput()->with('error', 'You cannot deactivate your own account or remove your own administrator role.');
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data + ['is_active' => $active]);

        return redirect()->route('admin.users.index')->with('success', "Account for {$user->name} updated.");
    }

    private function rules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }
}
