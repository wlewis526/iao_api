<?php
namespace App\Http\Controllers;

use App\Helpers\ApiResponseMeta;
use App\Http\Resources\ProfileResource;
use App\Models\WpUser;

class ProfileController extends Controller
{
    public function readProfile()
    {
        $wpUser = WpUser::find(1907);   //TODO this needs to be auth::user
        if (empty($wpUser)) {
            return new ApiResponseMeta('Failed to retrieve user data from IAOrtho.', -99);
        }
        return new ProfileResource($wpUser);
    }
}
