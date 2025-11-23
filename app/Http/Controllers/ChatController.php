<?php
namespace App\Http\Controllers;

/*
 * Port of old server chatController and caseController.
 */

use App\Exceptions\ChatException;
use App\Http\Requests\Chat\ChatByTypeRequest;
use App\Http\Requests\Chat\ChatCreateRequest;
use App\Http\Requests\Chat\ChatRequest;
use App\Http\Requests\Chat\ChatterGetByEmailApiRequest;
use App\Http\Requests\Chat\ChatterUpsertApiRequest;
use App\Http\Resources\Chat\ChatResource;
use App\Http\Resources\Chat\ChatterResource;
use App\Models\Chat;
use App\Models\ChatParticipant;
use App\Models\Chatter;
use App\Models\WpUser;
use App\Services\PushNotiService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ChatController extends Controller
{
    /*
     * Port of chatController.getUserChats()
     *
     * We don't even need the user_id here, but FE sends it so include it in the route.
     *
     * This is the one that has a CSV in order of member_ids and member_emails in the return value.
     */
    public function byPersonalTypes(ChatRequest $request, $user_id)
    {
        $chats = $request->getChatter()->getChatsByType('private', 'referral', 'group');
        return ChatResource::collection($chats);
    }

    /*
     * Port of chatController.getUserChatsByType
     *
     * As it happens, getUserChatsByType is only ever used to get public chat.
     */
    public function byType(ChatByTypeRequest $request)
    {
        $chats = $request->getChatter()->getChatsByType($request->input('type'));
        return ChatResource::collection($chats);
    }

    /*
     * Port of chatController.createChat()
     *
     * This method can create either cases or non-case chats. We don't care which.
     */
    public function create(ChatCreateRequest $request)
    {
        $chatter_id = $request->getChatter()->id;

        $chat = new Chat();
        $chat->title = $request->input("title");
        $chat->chat_type = $request->input("type");
        $chat->owner_chatter_id = $chatter_id;

        DB::beginTransaction();
        if (!$chat->save()) {
            throw new ChatException("Failed to create chat.", 500);
        }
        $participant = new ChatParticipant([
           'chat_id' => $chat->id,
           'chatter_id' => $chatter_id,
        ]);
        if (!$participant->save()) {
            $chat->delete();
            throw new ChatException("Failed to assign chat user to newly created chat.", 500);
        }

        return new ChatResource($chat); //TODO: This does not exactly match output of old server but I think it's close enough
    }

    /*
     * Port of chatController.deleteChat()
     *
     * Can also delete cases. TODO: compare to deleteCase() - will probably need to modify the push notification values
     */
    public function delete(ChatRequest $request, PushNotiService $pushNoti, $id)
    {
        $chat = Chat::find($id);
        if ($chat == null) {
            throw new ChatException("Chat not found.", 404);
        }
        if ($chat->owner_chatter_id != $request->getChatter()->id) {
            throw new ChatException("Unauthorized.", 403);
        }

        $chatters = $chat->chatters;

        //soft-delete
        if (!$chat->delete()) {
            throw new ChatException("Failed to delete chat.", 500);
        }

        $pushNoti->send(
            recipients: $chatters,
            title: "Ortho - Chat Deleted",
            body: "Delete Chat",
            args: [
                "type" => "delete_chat",
                "chatId" => $chat->id,
                "chat_id" => $chat->id,
            ]
        );

        //TODO: not sure about the return value, it's straight from db.execute in the old server
        return new ChatResource($chat);
    }
}
