<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * Usage in routes/api.php:
     *   Route::middleware(['auth:sanctum', 'role:admin'])
     *   Route::middleware(['auth:sanctum', 'role:admin,vip'])   ← multiple allowed roles
     *
     * @param  string  $roles  Comma-separated list of allowed roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Must be authenticated (Sanctum middleware runs before this, but just in case)
        if (!$user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        // Check if user's role is in the allowed list
        if (!in_array($user->role, $roles)) {
            return response()->json([
                'message' => 'Forbidden. You do not have the required role.',
                'your_role'    => $user->role,
                'allowed_roles' => $roles,
            ], 403);
        }

        return $next($request);
    }
}