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
        return new ProfileResource(WpUser::current());
    }
}
