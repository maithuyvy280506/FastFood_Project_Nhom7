<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        abort_if(
            $status !== null && (! is_string($status) || ! in_array($status, ['active', 'inactive'], true)),
            400,
            'Trạng thái nhân viên không hợp lệ.'
        );

        $usersQuery = User::query()
            ->whereIn('role', [1, 2])
            ->orderBy('name');

        if ($status === 'active') {
            $usersQuery->where('status', 1);
        } elseif ($status === 'inactive') {
            $usersQuery->where('status', 0);
        }

        $users = $usersQuery
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'activeStatus' => $status,
        ]);
    }

    public function create(): View
    {
        $nextUserCode = 'U'.str_pad((string) ((User::max('id_user') ?? 0) + 1), 3, '0', STR_PAD_LEFT);

        return view('admin.users.create', compact('nextUserCode'));
    }

    public function edit(int $id): View
    {
        $user = User::query()
            ->where('role', 2)
            ->findOrFail($id);

        return view('admin.users.edit', compact('user'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:30',
            'password' => 'required|string|min:6',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'role' => 2,
            'status' => 1,
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Thêm nhân viên thành công!');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $user = User::query()
            ->where('role', 2)
            ->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id_user, 'id_user')],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:6'],
            'status' => ['sometimes', 'required', 'in:0,1'],
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'] ?? null;

        if (! empty($validated['password'])) {
            $user->password = $validated['password'];
        }

        if (array_key_exists('status', $validated)) {
            $user->status = (int) $validated['status'];
        }

        $user->save();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Cập nhật thông tin nhân viên thành công!');
    }

    public function toggleStatus(int $id): RedirectResponse
    {
        $user = User::query()
            ->where('role', 2)
            ->findOrFail($id);

        $user->status = (int) $user->status === 1 ? 0 : 1;
        $user->save();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Cập nhật trạng thái thành công!');
    }
}
