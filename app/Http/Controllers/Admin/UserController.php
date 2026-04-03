<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    protected function allowedRoleKeys(): array
    {
        return array_keys(User::assignableRoles());
    }

    protected function allowedRoles(): string
    {
        return implode(',', $this->allowedRoleKeys());
    }

    protected function internalUsersQuery()
    {
        return User::query()->whereIn('role', $this->allowedRoleKeys());
    }

    protected function ensureManageableUser(User $user): User
    {
        abort_unless(in_array($user->role, $this->allowedRoleKeys(), true), 404);

        return $user;
    }

    public function index()
    {
        $users = $this->internalUsersQuery()
            ->latest()
            ->paginate(15);

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|max:100',
            'email' => ['required', 'string', 'max:150', 'regex:/^[A-Za-z0-9._-]+(?:@[A-Za-z0-9.-]+\.[A-Za-z]{2,})?$/', 'unique:users,email'],
            'recovery_email' => 'nullable|email|max:150|unique:users,recovery_email',
            'password' => 'required|min:6|confirmed',
            'role' => 'required|in:' . $this->allowedRoles(),
        ]);

        $validated['email'] = trim(mb_strtolower((string) $validated['email']));
        $validated['recovery_email'] = filled($validated['recovery_email'] ?? null)
            ? trim(mb_strtolower((string) $validated['recovery_email']))
            : null;
        $validated['password'] = Hash::make($validated['password']);

        User::create($validated);

        return redirect()->route('admin.users.index')
            ->with('swal_success', 'Người dùng đã được tạo thành công.');
    }

    public function edit(User $user)
    {
        $this->ensureManageableUser($user);

        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $this->ensureManageableUser($user);

        $validated = $request->validate([
            'name' => 'required|max:100',
            'email' => ['required', 'string', 'max:150', 'regex:/^[A-Za-z0-9._-]+(?:@[A-Za-z0-9.-]+\.[A-Za-z]{2,})?$/', 'unique:users,email,' . $user->id],
            'recovery_email' => 'nullable|email|max:150|unique:users,recovery_email,' . $user->id,
            'password' => 'nullable|min:6|confirmed',
            'role' => 'required|in:' . $this->allowedRoles(),
        ]);

        $validated['email'] = trim(mb_strtolower((string) $validated['email']));
        $validated['recovery_email'] = filled($validated['recovery_email'] ?? null)
            ? trim(mb_strtolower((string) $validated['recovery_email']))
            : null;

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()->route('admin.users.index')
            ->with('swal_success', 'Người dùng đã được cập nhật thành công.');
    }

    public function destroy(User $user)
    {
        $this->ensureManageableUser($user);

        if ((int) auth()->id() === (int) $user->id) {
            return redirect()->route('admin.users.index')
                ->with('swal_error', 'Không thể xóa chính tài khoản đang đăng nhập.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('swal_success', 'Người dùng đã được xóa thành công.');
    }
}
