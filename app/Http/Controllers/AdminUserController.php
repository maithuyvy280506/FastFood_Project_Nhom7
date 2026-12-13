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
        (!is_string($status) ||
        !in_array($status, ['active', 'inactive'], true)),
        400,
        'Trạng thái nhân viên không hợp lệ.'
    );

    $validated = $request->validate([
        'search' => ['nullable', 'string', 'max:100'],
    ]);

    $search = trim($validated['search'] ?? '');
    $keyword = mb_strtolower($search, 'UTF-8');

    $usersQuery = User::query()
        ->whereIn('role', [1, 2]);

    if ($keyword !== '') {

        // Tìm chính xác theo mã nhân viên
        if (preg_match('/^u([0-9]+)$/i', $keyword, $matches)) {
            $usersQuery->where(
                'id_user',
                ltrim($matches[1], '0') ?: '0'
            );
        }

        // Tìm theo số điện thoại
        elseif (preg_match('/^[0-9]+$/D', $keyword)) {
            $usersQuery->whereRaw(
                'LOCATE(?, phone) > 0',
                [$keyword]
            );
        }

        // Chỉ tìm email đầy đủ hoặc một phần email
        // khi từ khóa có ký tự @
        elseif (str_contains($keyword, '@')) {
            $usersQuery->whereRaw(
                'LOCATE(
                    CAST(? AS BINARY),
                    CAST(LOWER(email) AS BINARY)
                ) > 0',
                [$keyword]
            );
        }

        // Tìm theo vai trò Admin
        elseif ($keyword === 'admin') {
            $usersQuery->where('role', 1);
        }

        // Tìm theo vai trò Staff
        elseif ($keyword === 'staff') {
            $usersQuery->where('role', 2);
        }

        // Tìm theo họ tên hoặc tên đăng nhập
        // Không tìm trong phần tên miền email
        else {
            $usersQuery->where(function ($query) use ($keyword) {

                $query->whereRaw(
                    'LOCATE(
                        CAST(? AS BINARY),
                        CAST(LOWER(name) AS BINARY)
                    ) > 0',
                    [$keyword]
                );

                $query->orWhereRaw(
                    "LOCATE(
                        CAST(? AS BINARY),
                        CAST(
                            LOWER(SUBSTRING_INDEX(email, '@', 1))
                            AS BINARY
                        )
                    ) > 0",
                    [$keyword]
                );
            });
        }
    }

    // Lọc trạng thái
    if ($status === 'active') {
        $usersQuery->where('status', 1);
    } elseif ($status === 'inactive') {
        $usersQuery->where('status', 0);
    }

    $users = $usersQuery
        ->orderByDesc('id_user')
        ->paginate(10)
        ->withQueryString();

    return view('admin.users.index', [
        'users' => $users,
        'activeStatus' => $status,
        'search' => $search,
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
        $request->merge([
            'name' => is_string($request->input('name')) ? trim($request->input('name')) : $request->input('name'),
            'email' => is_string($request->input('email')) ? strtolower(trim($request->input('email'))) : $request->input('email'),
        ]);

        $validated = $request->validate([
            'name' => ['bail', 'required', 'string', 'max:255', 'regex:/^[\p{L}\p{M}]+(?:[ \'-]+[\p{L}\p{M}]+)*$/u'],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', 'regex:/^[a-z0-9]+(?:\.[a-z0-9]+)*@gmail\.com$/iD', Rule::unique('users', 'email')],
            'phone' => ['bail', 'required', 'string', 'regex:/^0[35789][0-9]{8}$/D'],
            'password' => ['bail', 'required', 'string', 'min:6', 'max:72'],
        ], [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'name.string' => 'Họ tên không hợp lệ.',
            'name.max' => 'Họ tên không được vượt quá 255 ký tự.',
            'name.regex' => 'Họ tên chỉ được chứa chữ cái, khoảng trắng, dấu gạch nối hoặc dấu nháy.',
            'email.required' => 'Vui lòng nhập Gmail.',
            'email.string' => 'Gmail không hợp lệ.',
            'email.email' => 'Email không đúng định dạng.',
            'email.regex' => 'Vui lòng nhập đúng địa chỉ Gmail (@gmail.com).',
            'email.max' => 'Gmail không được vượt quá 255 ký tự.',
            'email.unique' => 'Email đã được sử dụng.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.string' => 'Số điện thoại không hợp lệ.',
            'phone.regex' => 'Số điện thoại di động phải gồm 10 chữ số, bắt đầu bằng 03, 05, 07, 08 hoặc 09.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.string' => 'Mật khẩu không hợp lệ.',
            'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự.',
            'password.max' => 'Mật khẩu không được vượt quá 72 ký tự.',
        ]);

        User::create([
            'name' => mb_strtoupper($validated['name'], 'UTF-8'),
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => $validated['password'],
            'role' => 2,
            'status' => 1,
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
