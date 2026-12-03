<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CustomerMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! session()->has('user_id')) {
            return redirect()->route('login');
        }

        $sessionRole = (int) session('user_role');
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

        if ($sessionRole !== 0) {
            abort(403, 'Chỉ khách hàng mới được thao tác');
        }

        return $next($request);
    }
}
