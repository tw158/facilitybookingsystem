<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use App\Support\InterfaceResponse;
class FacilityApiAccess {
    public function handle(Request $r, Closure $next, string $modules) {
        if (!in_array($r->attributes->get('service_module'),explode('|',$modules),true))
            return InterfaceResponse::make($r,'F',403,'This module is not authorised.');
        $r->validate(['requestID'=>'required|uuid']);
        return $next($r);
    }
}
