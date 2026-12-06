<?php
namespace App\Http\Middleware;

use App\Support\InterfaceResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateUserService
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        if (!is_string($token) || $token === '' || strlen($token) > 256) {
            return InterfaceResponse::make($request, 'F', 401, 'Service authentication required.');
        }
        $digest = hash('sha256', $token);
        // Restricted same-application Facility credential, derived from the existing secret key.
        foreach (['facility','booking'] as $localModule) {
            if (config('app.key') && hash_equals(hash('sha256', \App\Services\FacilityBookingClient::localToken($localModule)), $digest)) {
                $request->attributes->set('service_module', $localModule);
                return $next($request);
            }
        }

        foreach (config('user_management.user_api_clients', []) as $module => $allowedHash) {
            if (is_string($allowedHash) && preg_match('/^[a-f0-9]{64}$/', $allowedHash) && hash_equals($allowedHash, $digest)) {
                $request->attributes->set('service_module', $module);
                return $next($request);
            }
        }

        return InterfaceResponse::make($request, 'F', 401, 'Service authentication required.');
    }
}

