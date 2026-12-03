<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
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

        if ($sessionRole !== 1) {
            abort(403, 'Chỉ quản trị viên mới được truy cập.');
        }

        return $next($request);
    }
}
