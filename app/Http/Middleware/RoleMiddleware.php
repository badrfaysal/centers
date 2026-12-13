<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = auth()->user();

        if (!$user) {
            return redirect()->route('login');
        }

        if (!empty($roles)) {
            if (!in_array($user->role, $roles, true)) {
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json(['message' => 'غير مصرح لك بهذا الإجراء.'], 403);
                }
                abort(403, 'غير مصرح لك بالدخول لهذه الصفحة.');
            }
            return $next($request);
        }

        // Fallback safety checks when middleware is applied without explicit roles
        $routeName = $request->route() ? (string) $request->route()->getName() : '';

        if ($user->role === 'viewer') {
            if (!in_array($routeName, ['dashboard', 'reports.index', 'logout', 'login'], true)) {
                abort(403, 'غير مصرح لك بالدخول. حسابك مشاهد للتقارير فقط.');
            }
        }

        if ($user->role === 'user') {
            if (str_starts_with($routeName, 'reports.') || str_starts_with($routeName, 'logs.') || str_starts_with($routeName, 'users.') || str_starts_with($routeName, 'settings.')) {
                abort(403, 'غير مصرح لك بالدخول لهذه الصفحة.');
            }
        }

        return $next($request);
    }
}
