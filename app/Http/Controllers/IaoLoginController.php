<?php
namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Helpers\ApiResponseMeta;
use App\Models\WpUser;
use App\Services\LoginService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class IaoLoginController extends Controller
{
    /*
     * Attempt password login. If the password login doesn't work, check the pin, then send back a request
     * indicating to the FE that they need to set a password.
     */
    public function login(Request $request, LoginService $service)
    {
        if (Auth::hasUser()) {
            Auth::logout();
        }
        $service->readRequest($request);

        if (!(
            $service->checkApiKey() &&
            $service->checkApiSecret() &&
                //this will copy user data from WP to Laravel whether user is authed or not
            $service->checkWpUserLoginOrCreate(-1) &&
            $service->checkUserMembership()
        )) {
            return $service->getFailResponse();
        }

        if ($service->checkPassword(-1)) {

            if ($user = $service->finalizeLogin(true)) {
                Auth::setUser($user);
                return new ApiResponse(2,
                    [ 'UserHash' => $user->user_hash, 'MID' => $user->wp_user_login ]);
            }
            return $service->getFailResponse();
        }

        $service->clearFailure();
        if ($service->checkPin(-1)) {
            if ($user = $service->finalizeLogin(false)) {
                Auth::setUser($user);
                return new ApiResponse(1);
            }
        }
        return $service->getFailResponse();
    }

    /*
     * Attempt password or pin login, and set a password.
     */
    public function setLogin(Request $request, LoginService $service)
    {
        $service->readRequest($request);

        if (!(
            $service->checkApiKey() &&
            $service->checkApiSecret() &&
            //this will copy user data from WP to Laravel whether user is authed or not
            $service->checkWpUserLoginOrCreate(-1) &&
            $service->checkUserMembership()
        )) {
            return $service->getFailResponse();
        }

        if ($service->checkPasswordOrPin()) {
            if ($user = $service->savePassword()) {
                Auth::setUser($user);
                return new ApiResponse(
                    new ApiResponseMeta(2, "pwd set and login success"),
                    [ 'UserHash' => $user->user_hash, 'MID' => $user->wp_user_login ]);
            }
        }

        return $service->getFailResponse();
    }

    public function logout()
    {
        $user = Auth::user();
        $user->user_hash = null;
        $user->device_id = null;
        $user->saveOrFail();
        Auth::logout();
        return new ApiResponse(1);
    }

    public function cancelMembership()
    {
        $wpUser = WpUser::current();
        $wpUser->setMeta('mobile_login_allowed', 0)->saveOrFail();
        $wpUser->setMeta('mobile_visible', 0)->saveOrFail();

        $user = Auth::user();
        $user->user_hash = null;
        $user->device_id = null;
        $user->saveOrFail();
        Auth::logout();

        return new ApiResponse(1);

    }
}
