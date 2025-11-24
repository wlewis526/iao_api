<?php
namespace App\Http\Controllers;

/*
 * Port of old server chatController and caseController, minus the three message endpoints.
 */

use App\Exceptions\ChatException;
use App\Http\Requests\Chat\ChatAddChatterRequest;
use App\Http\Requests\Chat\ChatAddChattersByEmailRequest;
use App\Http\Requests\Chat\ChatByTypeRequest;
use App\Http\Requests\Chat\ChatCreateRequest;
use App\Http\Requests\Chat\ChatRequest;
use App\Http\Resources\Chat\ChatResource;
use App\Models\Chat;
use App\Models\ChatParticipant;
use App\Models\Chatter;
use App\Models\WpUser;
use App\Services\PushNotiService;
use App\Services\WpUserRoleService;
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
    public function getPersonalTypes(ChatRequest $request, $user_id)
    {
        $chats = $request->getChatter()->getChatsByType('private', 'referral', 'group');
        return ChatResource::collection($chats);
    }

    public function getCases(ChatRequest $request, $user_id)
    {
        $chats = $request->getChatter()->getChatsByType('case');
        return ChatResource::collection($chats);
    }

    /*
     * Port of chatController.getUserChatsByType
     *
     * As it happens, getUserChatsByType is only ever used to get public chat.
     */
    public function getByType(ChatByTypeRequest $request)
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
        try {
            $chat = Chat::createChat(
                title: $request->input("title"),
                chat_type: $request->input("type"),
                owner_chatter_id: $request->getChatter()->id,
            );
        } catch (\Exception $ex) {
            throw new ChatException($ex->getMessage(), $ex->getCode(), $ex);
        }

        return new ChatResource($chat); //TODO: This does not exactly match output of old server but I think it's close enough
    }

    public function createCase(ChatCreateRequest $request)
    {
        try {
            $chat = Chat::createChat(
                title: $request->input("title"),
                chat_type: 'case',
                owner_chatter_id: $request->getChatter()->id,
            );
        } catch (\Exception $ex) {
            throw new ChatException($ex->getMessage(), $ex->getCode(), $ex);
        }

        return new ChatResource($chat); //TODO: This does not exactly match output of old server but I think it's close enough
    }

    /*
     * Port of chatController.deleteChat()
     *
     * Can also delete cases.
     */
    public function delete(ChatRequest $request, PushNotiService $pushNoti, $id)
    {
        $chat = $request->getOwnedChatOrFail($id);
        $chatters = $chat->chatters;

        //soft-delete
        if (!$chat->delete()) {
            throw new ChatException("Failed to delete chat.", 500);
        }

        $chatOrCase = $chat->chat_type == "case" ? "case" : "chat";
        $pushNoti->send(
            recipients: $chatters,
            title: "Ortho - ". ucfirst($chatOrCase) ." Deleted",
            body: "Delete " . ucfirst($chatOrCase),
            notiType: "delete_{$chatOrCase}",
            args: [
                "{$chatOrCase}Id" => $chat->id,
                "{$chatOrCase}_id" => $chat->id,
            ]
        );

        //TODO: not sure about the return value, it's straight from db.execute in the old server
        return new ChatResource($chat);
    }

    /*
     * Port of chatController.addMember()
     *
     * This one's easy. The hard work of making sure the chatter exists and getting its id are handled in a previous
     * call to userController.getUserByEmail(), now ChatterController@getByEmail() .
     *
     * Additions to this: now it's going to check to make sure we don't duplicate entries.
     */
    public function addChatter(ChatAddChatterRequest $request, PushNotiService $pushNoti)
    {
        $chat = $request->getOwnedChatOrFail();
        $chatter_id = $request->input('userId');
        try {
            ChatParticipant::assignIfNotAlready(chat_id: $chat->id, chatter_id: $chatter_id);
        } catch (\Exception $ex) {
            throw new ChatException("Failed to add member to chat. | " . $ex->getMessage(), 500, $ex);
        }

        $recipients = Chatter::where('id', $chatter_id)->get(); //yes we do want 1 result wrapped in a collection here

        //Old server didn't send notifications for this. Probably an oversight, because it did for bulk adds.
        $chatOrCase = $chat->chat_type == "case" ? "case" : "chat";
        $pushNoti->send(
            recipients: $recipients,
            title: "Ortho - New " . ucfirst($chatOrCase),
            body: "Added to {$chatOrCase}",
            notiType: "new_{$chatOrCase}",
            args: [
                "{$chatOrCase}Id" => $chat->id,
                "{$chatOrCase}_id" => $chat->id,
            ]
        );

        return response()->json(['message' => 'User added to chat.']);
    }


    /*
     * Port of old server chatController.addMembers()
     *
     * This removes a lot of data from the response that would be annoying to calculate and wasn't in use.
     */
    public function setChattersByEmail(
        ChatAddChattersByEmailRequest $request, WpUserRoleService $roles, PushNotiService $pushNoti)
    {
        $chat = $request->getOwnedChatOrFail();

        $userEmails = collect($request->input('users'))->pluck('email')->map(function ($email) {
                return strtolower(trim($email));
            })->values();
        $wpUsers = WpUser::whereIn('user_email', $userEmails)->inRoles($roles->getAppPermittedRoleNames())->get();

        $chattersAdded = collect();
        try {
            foreach ($wpUsers as $wpUser) {
                $chatter = Chatter::firstOrCreateFor($wpUser);
                if ($chatter != null) {
                    ChatParticipant::assignIfNotAlready(chat_id: $chat->id, chatter_id: $chatter->id);
                    $chattersAdded->push($chatter);
                }
            }
        } catch (\Exception $ex) {
            throw new ChatException("Failed to add at least one member to chat. | " . $ex->getMessage(), 500, $ex);
        }

        $participantsToRemoveQuery = ChatParticipant::with('chatter')
            ->where('chat_id', $chat->id)
            ->where('chatter_id', '<>', $chat->owner_chatter_id);
        if ($chattersAdded->count() > 0) {
            $participantsToRemoveQuery->whereNotIn('chatter_id', $chattersAdded->pluck('id')->values());
        }
        $participantsToRemove = $participantsToRemoveQuery->get();
        foreach ($participantsToRemove as $participant) {
            if (!$participant->delete()) {  //soft delete
                throw new ChatException("Failed to remove at least one member from chat.", 500);
            }
        }

        $chatOrCase = $chat->chat_type == "case" ? "case" : "chat";
        $pushNoti->send(
            recipients: $chattersAdded,
            title: "Ortho - New " . ucfirst($chatOrCase),
            body: "Added to {$chatOrCase}",
            notiType: "new_{$chatOrCase}",
            args: [
                "{$chatOrCase}Id" => $chat->id,
                "{$chatOrCase}_id" => $chat->id,
            ]
        );

        $pushNoti->send(
            recipients: $participantsToRemove->pluck('chatter')->values(),
            title: "Ortho - Removed from " . ucfirst($chatOrCase),
            body: "Removed from {$chatOrCase}",
            notiType: "delete_{$chatOrCase}",
            args: [
                "{$chatOrCase}Id" => $chat->id,
                "{$chatOrCase}_id" => $chat->id,
            ]
        );

        return response()->json(['message' => 'Chat members updated.']);
    }
}
