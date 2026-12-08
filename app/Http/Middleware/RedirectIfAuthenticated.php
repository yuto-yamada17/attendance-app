<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                $user = Auth::guard($guard)->user();

                // ユーザー種別に応じて遷移先を変更
                if ($user->role === 'admin') {
                    return redirect()->route('admin.attendance.list');
                }

                return redirect()->route('attendance.index');
            }
        }

        return $next($request);
    }
}
