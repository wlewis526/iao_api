<?php

namespace App\Http\Middleware;

use App\Helpers\ApiResponse;
use App\Helpers\ApiResponseMetaDebug;
use App\Helpers\Debug;
use App\Models\User;
use App\Services\LoginService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class LoggedInMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $service = new LoginService($request);

        if (
            $service->checkApiKey() &&
            $service->checkWpUserLogin() &&
            $service->checkUserHash() &&
            $service->checkDeviceID() &&
            $service->checkUserMembership()
        ) {
            Auth::setUser($service->getLaravelUser());
            return $next($request);
        }

        if (Auth::hasUser()) {
            Auth::logout();
        }
        return $service->getFailResponse();
    }
}
