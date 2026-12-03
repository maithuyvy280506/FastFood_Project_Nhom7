<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminUserController extends Controller
{
    // ==================== DANH SÁCH NHÂN VIÊN ====================

    public function index(Request $request): View
    {
        $status = $request->query('status');

        abort_if(
            $status !== null &&
            (! is_string($status) ||
            ! in_array($status, ['active', 'inactive'], true)),
            400,
            'Trạng thái nhân viên không hợp lệ.'
        );

        $usersQuery = User::query()
            ->whereIn('role', [1, 2])
            ->orderBy('name');

        // Lọc tài khoản đang hoạt động
        if ($status === 'active') {
            $usersQuery->where('status', 1);
        }

        // Lọc tài khoản đã khóa
        elseif ($status === 'inactive') {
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

    // ==================== GIAO DIỆN THÊM NHÂN VIÊN ====================

    public function create(): View
    {
        $nextUserCode = 'U'.str_pad(
            (string) ((User::max('id_user') ?? 0) + 1),
            3,
            '0',
            STR_PAD_LEFT
        );

        return view(
            'admin.users.create',
            compact('nextUserCode')
        );
    }

    // ==================== GIAO DIỆN SỬA NHÂN VIÊN ====================

    public function edit(int $id): View
    {
        // Cho phép sửa cả quản trị viên và nhân viên
        $user = User::query()
            ->whereIn('role', [1, 2])
            ->where('id_user', $id)
            ->firstOrFail();

        return view(
            'admin.users.edit',
            compact('user')
        );
    }

    // ==================== THÊM NHÂN VIÊN ====================

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],

            'phone' => [
                'nullable',
                'string',
                'regex:/^[0-9]{10}$/',
            ],

            'password' => [
                'required',
                'string',
                'min:6',
            ],

            'role' => [
                'required',
                'integer',
                'in:1,2',
            ],

            'status' => [
                'required',
                'integer',
                'in:0,1',
            ],

        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',

            'name.max' => 'Họ tên không được vượt quá 255 ký tự.',

            'email.required' => 'Vui lòng nhập email.',

            'email.email' => 'Email không đúng định dạng.',

            'email.unique' => 'Email đã được sử dụng.',

            'phone.regex' => 'Số điện thoại phải gồm 10 chữ số.',

            'password.required' => 'Vui lòng nhập mật khẩu.',

            'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',

            'role.required' => 'Vui lòng chọn chức vụ.',

            'role.in' => 'Chức vụ không hợp lệ.',

            'status.required' => 'Vui lòng chọn trạng thái tài khoản.',

            'status.in' => 'Trạng thái tài khoản không hợp lệ.',
        ]);

        // Lưu tài khoản xuống database
        User::create([
            'name' => mb_strtoupper(
                trim($validated['name']),
                'UTF-8'
            ),

            'email' => trim($validated['email']),

            'phone' => $validated['phone'] ?? null,

            // Giữ cách xử lý mật khẩu của Model hiện tại
            'password' => $validated['password'],

            // Lấy chức vụ được chọn trên giao diện
            'role' => (int) $validated['role'],

            // Lấy trạng thái được chọn trên giao diện
            'status' => (int) $validated['status'],
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with(
                'success',
                'Thêm tài khoản thành công!'
            );
    }

    // ==================== CẬP NHẬT NHÂN VIÊN ====================

    public function update(
        Request $request,
        int $id
    ): RedirectResponse {
        // Cho phép cập nhật cả hai chức vụ
        $user = User::query()
            ->whereIn('role', [1, 2])
            ->where('id_user', $id)
            ->firstOrFail();

        // Kiểm tra dữ liệu
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')
                    ->ignore($user->id_user, 'id_user'),
            ],

            'phone' => [
                'nullable',
                'string',
                'regex:/^[0-9]{10}$/',
            ],

            'password' => [
                'nullable',
                'string',
                'min:6',
            ],

            'role' => [
                'required',
                'integer',
                'in:1,2',
            ],

            'status' => [
                'required',
                'integer',
                'in:0,1',
            ],

        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',

            'name.max' => 'Họ tên không được vượt quá 255 ký tự.',

            'email.required' => 'Vui lòng nhập email.',

            'email.email' => 'Email không đúng định dạng.',

            'email.unique' => 'Email đã được sử dụng bởi tài khoản khác.',

            'phone.regex' => 'Số điện thoại phải gồm 10 chữ số.',

            'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',

            'role.required' => 'Vui lòng chọn chức vụ.',

            'role.in' => 'Chức vụ không hợp lệ.',

            'status.required' => 'Vui lòng chọn trạng thái.',

            'status.in' => 'Trạng thái không hợp lệ.',
        ]);

        $currentUserId = $this->currentUserId();

        $newRole = (int) $validated['role'];
        $newStatus = (int) $validated['status'];

        DB::transaction(function () use (
            $id,
            $validated,
            $currentUserId,
            $newRole,
            $newStatus
        ) {
            // Khóa các bản ghi quản trị viên
            $admins = User::query()
                ->where('role', 1)
                ->orderBy('id_user')
                ->lockForUpdate()
                ->get();

            $user = User::query()
                ->whereIn('role', [1, 2])
                ->where('id_user', $id)
                ->lockForUpdate()
                ->firstOrFail();

            // Không cho tự khóa tài khoản đang đăng nhập
            if ($currentUserId === (int) $user->id_user) {

                if ($newStatus === 0) {
                    throw ValidationException::withMessages([
                        'status' => 'Không thể khóa tài khoản đang đăng nhập.',
                    ]);
                }

                // Không cho tự hạ hoặc thay đổi chức vụ
                if ($newRole !== (int) $user->role) {
                    throw ValidationException::withMessages([
                        'role' => 'Không thể thay đổi chức vụ của chính mình.',
                    ]);
                }
            }

            // Bảo vệ quản trị viên hoạt động cuối cùng
            if (
                (int) $user->role === 1
                && (int) $user->status === 1
                && ($newRole !== 1 || $newStatus !== 1)
            ) {
                $otherAdmins = $admins->filter(
                    fn ($admin) => (int) $admin->status === 1
                        && (int) $admin->id_user !==
                           (int) $user->id_user
                );

                if ($otherAdmins->isEmpty()) {
                    throw ValidationException::withMessages([
                        'role' => 'Không thể khóa hoặc hạ chức vụ quản trị viên hoạt động cuối cùng.',
                    ]);
                }
            }

            // ==================== CẬP NHẬT THÔNG TIN ====================

            $user->name = mb_strtoupper(
                trim($validated['name']),
                'UTF-8'
            );

            $user->email = trim($validated['email']);

            $user->phone = $validated['phone'] ?? null;

            $user->role = $newRole;

            $user->status = $newStatus;

            // Chỉ đổi mật khẩu nếu nhập mật khẩu mới
            if (
                isset($validated['password'])
                && $validated['password'] !== ''
            ) {
                $user->password = $validated['password'];
            }

            // Không cập nhật id_user
            $user->save();
        });

        return redirect()
            ->route('admin.users.index')
            ->with(
                'success',
                'Cập nhật thông tin nhân viên thành công!'
            );
    }

    // ==================== KHÓA / MỞ KHÓA TÀI KHOẢN ====================

    public function toggleStatus(int $id): RedirectResponse
    {
        $currentUserId = $this->currentUserId();

        $newStatus = DB::transaction(function () use (
            $id,
            $currentUserId
        ) {
            $admins = User::query()
                ->where('role', 1)
                ->orderBy('id_user')
                ->lockForUpdate()
                ->get();

            // Cho phép quản lý cả Admin và Staff
            $user = User::query()
                ->whereIn('role', [1, 2])
                ->where('id_user', $id)
                ->lockForUpdate()
                ->firstOrFail();

            // Không cho tự khóa tài khoản
            if ($currentUserId === (int) $user->id_user) {
                throw ValidationException::withMessages([
                    'status' => 'Không thể khóa hoặc mở khóa tài khoản đang đăng nhập tại đây.',
                ]);
            }

            $newStatus = (int) $user->status === 1
                ? 0
                : 1;

            // Không khóa quản trị viên hoạt động cuối cùng
            if (
                (int) $user->role === 1
                && $newStatus === 0
            ) {
                $otherAdmins = $admins->filter(
                    fn ($admin) => (int) $admin->status === 1
                        && (int) $admin->id_user !==
                           (int) $user->id_user
                );

                if ($otherAdmins->isEmpty()) {
                    throw ValidationException::withMessages([
                        'status' => 'Không thể khóa quản trị viên hoạt động cuối cùng.',
                    ]);
                }
            }

            $user->status = $newStatus;

            $user->save();

            return $newStatus;
        });

        $message = $newStatus === 1
            ? 'Mở khóa tài khoản thành công!'
            : 'Khóa tài khoản thành công!';

        return redirect()
            ->route('admin.users.index')
            ->with('success', $message);
    }

    // ==================== TÀI KHOẢN ĐANG ĐĂNG NHẬP ====================

    private function currentUserId(): int
    {
        $id = session('user_id') ?? auth()->id();

        if (! is_numeric($id) || (int) $id <= 0) {
            if ((int) session('user_role', -1) === 1) {
                return -1;
            }

            abort(
                403,
                'Không xác định được tài khoản đang đăng nhập.'
            );
        }

        abort_if(
            $id !== null &&
            ! User::query()
                ->where('id_user', (int) $id)
                ->where('role', 1)
                ->where('status', 1)
                ->exists(),
            403,
            'Bạn không có quyền quản lý nhân viên.'
        );

        return (int) $id;
    }
}
