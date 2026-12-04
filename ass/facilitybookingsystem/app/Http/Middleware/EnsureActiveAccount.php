<?php
namespace App\Http\Middleware;

use App\Services\Permissions\RoleAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user() || !app(RoleAccess::class)->allows($request->user(), 'manage-profile')) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['email' => 'Your account is unavailable. Contact an administrator.']);
        }

        return $next($request);
    }
}

