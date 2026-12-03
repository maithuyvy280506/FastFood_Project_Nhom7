<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StaffMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $sessionRole = (int) session('user_role', -1);
        $userId = session('user_id');

        if ($userId !== null) {
            $user = User::query()
                ->where('id_user', (int) $userId)
                ->first();

            if (! $user || (int) $user->status !== 1) {
                session()->flush();
                abort(403, 'Tài khoản đã bị khóa hoặc không tồn tại.');
            }

            $sessionRole = (int) $user->role;
            session(['user_role' => $sessionRole]);
        }

        if (! in_array($sessionRole, [1, 2], true)) {
            abort(403, 'Chỉ quản trị viên hoặc nhân viên mới được truy cập.');
        }

        return $next($request);
    }
}
