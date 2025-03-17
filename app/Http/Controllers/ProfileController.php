<?php
namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Helpers\ApiResponseMeta;
use App\Http\Resources\ProfileResource;
use App\Models\WpUser;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    public function readProfile()
    {
        $wp_user_id = Auth::user()?->wp_user_id;
        $wpUser = WpUser::find($wp_user_id);
        if (empty($wpUser)) {
            return new ApiResponse(new ApiResponseMeta(-99, 'Failed to retrieve user data from IAOrtho.'));
        }
        return new ProfileResource($wpUser);
    }
}
