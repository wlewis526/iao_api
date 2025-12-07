<?php
namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Helpers\ApiResponseMeta;
use App\Http\Resources\ProfileResource;
use App\Models\Chatter;
use App\Models\WpUser;
use App\Services\PushNotiService;
use App\Services\WpUserRoleService;
use Illuminate\Support\Facades\Auth;

//TODO delete me
class TestController extends Controller
{
    public function test()
    {
        $notiSvc = new PushNotiService();
        //Jennifer Andressen Narr has a firebase token, Babics does not
        $recipients = Chatter::whereIn('email', ['Drjenny@PRDental.com', 'drbabics@sbcglobal.net' ])->get();
        //return response()->json($recipients);
        $counts = $notiSvc->send($recipients, "New Chat Test", "Test - New Chat (Body)", "new_chat", [
                'chatId' => 12345,  //this is not a real chat
                'chat_id' => 12345,
            ]);
        return response()->json($counts);
    }
}
