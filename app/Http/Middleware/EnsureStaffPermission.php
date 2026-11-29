<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffPermission
{
    public function handle(Request $request, Closure $next, string $permissions): Response
    {
        $staff = Auth::guard('staff')->user();

        if (! $staff) {
            return redirect()->route('staff.login');
        }

        $allowed = collect(explode('|', $permissions))
            ->contains(fn (string $perm) => $staff->hasPermission(trim($perm)));

        if (! $allowed) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized for your staff role.'], 403);
            }

            return redirect()
                ->route('staff.dashboard')
                ->with('error', "Access denied: '{$staff->role}' role does not have permission for that action.");
        }

        return $next($request);
    }
}