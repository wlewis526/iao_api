<?php
namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Helpers\ApiResponseMeta;
use App\Http\Resources\ProfileResource;
use App\Models\Chatter;
use App\Models\WpUser;
use App\Services\PushNotiService;
use App\Services\WpUserRoleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

//TODO delete me and delete routes too
class TestController extends Controller
{
    public function debugLog(Request $request)
    {
        $message = $request->input('message');
        Log::channel('fromfrontend')->info($message);
        return response()->json(['success' => 1]);
    }
}
