<?php
namespace App\Http\Controllers;

/*
 * Port of old server chatController and caseController, minus the three message endpoints.
 */

use App\Exceptions\ApiException;
use App\Exceptions\ChatException;
use App\Http\Requests\Chat\CaseCreateRequest;
use App\Http\Requests\Chat\ChatAddChatterRequest;
use App\Http\Requests\Chat\ChatSetChattersByEmailRequest;
use App\Http\Requests\Chat\ChatByTypeRequest;
use App\Http\Requests\Chat\ChatCreateRequest;
use App\Http\Requests\Chat\ChatRequest;
use App\Http\Requests\Chat\GuestReferralCreateRequest;
use App\Http\Resources\Chat\ChatResource;
use App\Models\Chat;
use App\Models\ChatMessage;
use App\Models\ChatParticipant;
use App\Models\Chatter;
use App\Models\WpUser;
use App\Services\PushNotiService;
use App\Services\WpUserRoleService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ChatController extends Controller
{
    /*
     * Port of chatController.getUserChats()
     *
     * We don't even need the user_id here, but FE sends it so include it in the route.
     *
     * This is the one that has a CSV in order of member_ids and member_emails in the return value.
     */
    public function getChats(ChatRequest $request, $user_id)
    {
        $chats = $request->getChatter()->getChatsByType('private', 'referral', 'group', 'public');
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
     * This method can create either cases or non-case chats. We don't care which, but there is a separate method
     * createCase()
     */
    public function create(ChatCreateRequest $request)
    {
        try {
            $chat = Chat::createChat(
                title: $request->input("title"),
                chat_type: $request->input("type"),
                owner_chatter_id: $request->getChatter()->id,
                is_anonymous: boolval($request->input("is_anonymous", false)),
            );

            if ($chat->hasSpecialFirstMessage()) {
                $firstMessage = new ChatMessage();
                $firstMessage->chat_id = $chat->id;
                $firstMessage->chatter_id = $chat->owner_chatter_id;
                $firstMessage->message = trim($request->input("description", ''));;
                $firstMessage->saveOrFail();
            }

        } catch (\Exception $ex) {
            throw new ChatException($ex->getMessage(), $ex->getCode(), $ex);
        }

        return new ChatResource($chat);
    }

    public function createCase(CaseCreateRequest $request)
    {
        try {
            $chat = Chat::createChat(
                title: $request->input("title"),
                chat_type: 'case',
                owner_chatter_id: $request->getChatter()->id,
                is_anonymous: boolval($request->input("is_anonymous", false)),
            );

            //create the first message (intended to be a description of the case)
            $firstMessage = new ChatMessage();
            $firstMessage->chat_id = $chat->id;
            $firstMessage->chatter_id = $chat->owner_chatter_id;
            $firstMessage->message = trim($request->input("description", ''));
            $firstMessage->saveOrFail();

        } catch (\Exception $ex) {
            throw new ChatException($ex->getMessage(), $ex->getCode(), $ex);
        }

        //TODO: This does not exactly match output of old server but I think it's close enough
        return new ChatResource($chat);
    }

    /*
     * Referrals to a single user are allowed to be created without login from the Find A Dentist screen.
     * We have to do everything in a single endpoint because the user might not be logged in in which case
     * they won't have permission to edit the chat later.
     * Note that it is possible to create one of these referrals while logged in, it's just not required.
     */
    public function createGuestReferral(GuestReferralCreateRequest $request)
    {
        try {
            $ownerChatter = $request->getChatter();
            $isAnonymous = boolval($request->input("is_anonymous", false));
            if ($ownerChatter == null) {
                $isAnonymous = true;
            }

            $chat = Chat::createChat(
                title: $request->input("title"),
                chat_type: 'referral',
                owner_chatter_id: $ownerChatter?->id,
                is_anonymous: $isAnonymous,
            );

            //create the first message (intended to be a description of the case)
            $firstMessage = new ChatMessage();
            $firstMessage->chat_id = $chat->id;
            $firstMessage->chatter_id = $chat->owner_chatter_id;
            $firstMessage->message = trim($request->input("description", ''));
            $firstMessage->saveOrFail();

            $referToWpUser = WpUser::where('user_email', $request->input('refer_to_email', ''))
                ->chatAllowed()->first();

            $referToChatter = Chatter::firstOrCreateFor($referToWpUser);
            if ($referToChatter != null) {
                ChatParticipant::assignIfNotPresent(
                    chat_id: $chat->id,
                    chatter_id: $referToChatter->id,
                    intentional: true
                );
            }

        } catch (\Exception $ex) {
            throw new ChatException($ex->getMessage(), $ex->getCode(), $ex);
        }

        return new ChatResource($chat);
    }

    /*
     * Port of chatController.deleteChat()
     *
     * Can also delete cases.
     */
    public function delete(ChatRequest $request, PushNotiService $pushNoti, $id)
    {
        $chat = $request->getOwnedChatOrFail($id);
        $chatters = $chat->chatters()->get();

        //soft-delete
        if (!$chat->delete()) {
            throw new ChatException("Failed to delete chat.", 500);
        }

        $chatOrCase = $chat->chat_type == "case" ? "case" : "chat";
        $pushNoti->send(
            recipients: $chatters,
            title: "IAO - ". ucfirst($chatOrCase) ." Deleted",
            body: "" . $chat->title . " has been deleted",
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

        //check if chatter is already a participant so we can decide whether to notify them.
        // Note that this has different conditions than the check in assignIfNotPresent()
        $needsNoti = !(
            ChatParticipant::where('chatter_id', $chatter_id)->where('chat_id', $chat->id)->exists()
        );

        try {
            ChatParticipant::assignIfNotPresent(chat_id: $chat->id, chatter_id: $chatter_id, intentional: true);
        } catch (\Exception $ex) {
            throw new ChatException("Failed to add member to chat. | " . $ex->getMessage(), 500, $ex);
        }

        if ($needsNoti) {
            //yes we do want 1 result wrapped in a collection here
            $recipients = Chatter::where('id', $chatter_id)->get();

            //Old server didn't send notifications for this. Probably an oversight, because it did for bulk adds.
            $chatOrCase = $chat->chat_type == "case" ? "case" : "chat";
            $pushNoti->send(
                recipients: $recipients,
                title: "IAO - New " . ucfirst($chatOrCase),
                body: $chat->title,
                notiType: "new_{$chatOrCase}",
                args: $pushNoti->chatArgs($chat),
            );
        }

        return response()->json(['message' => 'User added to chat.']);
    }

    /*
     * Port of old server chatController.addMembers()
     *
     * This removes a lot of data from the response that would be annoying to calculate and wasn't in use.
     */
    public function setChattersByEmail(ChatSetChattersByEmailRequest $request, PushNotiService $pushNoti)
    {
        $chat = $request->getOwnedChatOrFail();

        DB::beginTransaction();
        try {
            $chat->title = $request->input('title');
            $chat->saveOrFail();

            if ($request->has('firstMessage')) {
                $firstMessageText = trim($request->input('firstMessage', ''));
                if (!$chat->hasSpecialFirstMessage()) {
                    throw new ChatException(
                        "First message can only be updated here for Case and Referral chats.", 409);
                }
                if (!is_string($firstMessageText) || empty($firstMessageText)) {
                    throw new ChatException("First message is required.", 409);
                }

                $firstMessage = $chat->firstMessage;
                if ($firstMessage == null) {
                    throw new ChatException("No first message found for chat.", 500);
                }
                $firstMessage->message = $firstMessageText;
                $firstMessage->saveOrFail();

            } else if ($chat->hasSpecialFirstMessage()) {
                throw new ChatException("First message is required for Case and Referral Chats.", 409);
            }

            DB::commit();
        } catch (ChatException $ex) {
            DB::rollBack();
            throw $ex;
        } catch (\Exception $ex) {
            DB::rollBack();
            throw new ChatException('Failed to save chat fields.', 500, $ex);
        }

        //do sections before individual chatters, so individual chatter choices can override section choices
        $chat->saveSectionsByName($request->input('sections'));

        $userEmails = collect($request->input('users'))->pluck('email')->map(function ($email) {
                return strtolower(trim($email));
            })->values();
        $wpUsers = WpUser::whereIn('user_email', $userEmails)->chatAllowed()->get();

        $chattersAdded = collect();
        try {
            foreach ($wpUsers as $wpUser) {
                $chatter = Chatter::firstOrCreateFor($wpUser);
                if ($chatter != null) {
                    ChatParticipant::assignIfNotPresent(
                        chat_id: $chat->id,
                        chatter_id: $chatter->id,
                        intentional: $wpUser->isVisible()
                    );
                    $chattersAdded->push($chatter);
                }
            }
        } catch (\Exception $ex) {
            throw new ChatException("Failed to add at least one member to chat. | " . $ex->getMessage(),
                500, $ex);
        }

        $participantsToRemoveQuery = ChatParticipant::with('chatter')
            ->where('chat_id', $chat->id)
            ->where('chatter_id', '<>', $chat->owner_chatter_id);
        if ($chattersAdded->count() > 0) {
            $participantsToRemoveQuery->whereNotIn('chatter_id', $chattersAdded->pluck('id')->values());
        }
        $participantsToRemove = $participantsToRemoveQuery->get();

        //we need to go from chatters to wpUsers by way of iao_member_id, so we can find out which members
        //aren't flagged visible.
        $memberIdsToRemove = collect();
        foreach ($participantsToRemove as $participant) {
            $member_id = $participant->chatter?->iao_member_id;
            if (!empty($member_id)) {
                $memberIdsToRemove->push($participant->chatter?->iao_member_id);
            }
        }
        $wpUsersToRemove = collect();
        if ($memberIdsToRemove->count() > 0) {
            $wpUsersToRemove = WpUser::whereIn('user_login', $memberIdsToRemove)->chatAllowed()->get();
        }
        foreach ($participantsToRemove as $participant) {
            //If a member isn't flagged visible, don't interpret its absence in the submission as intent to delete it.
            $member_id = $participant->chatter?->iao_member_id;
            if (!empty($member_id)) {
                $wpUser = $wpUsersToRemove->firstWhere('user_login', $member_id);
                if ($wpUser != null && !$wpUser->isVisible()) {
                    continue;
                }
            }

            if (!$participant->intentionalDelete()) {  //soft delete
                throw new ChatException("Failed to remove at least one member from chat.", 500);
            }
        }

        $chatOrCase = $chat->chat_type == "case" ? "case" : "chat";
        $pushNoti->send(
            recipients: $chattersAdded,
            title: "IAO - New " . ucfirst($chatOrCase),
            body: "You have been added to " . $chat->title,
            notiType: "new_{$chatOrCase}",
            args: $pushNoti->chatArgs($chat),
        );

        $recipientsRemoved = $participantsToRemove->pluck('chatter')->values();
        $pushNoti->send(
            recipients: $recipientsRemoved,
            title: "IAO - Removed from " . ucfirst($chatOrCase),
            body: "You have been removed from " . $chat->title,
            notiType: "delete_{$chatOrCase}",
            args: $pushNoti->chatArgs($chat),
        );

        return response()->json(['message' => 'Chat members updated.']);
    }

    /*
     * New endpoint to handle the Leave Chat button
     */
    public function removeChatter(ChatRequest $request, PushNotiService $pushNoti, $chat_id, $chatter_id)
    {
        if ($chatter_id == $request->getChatter()->id) {
            $chat = $request->getParticipatingChatOrFail($chat_id);
            if ($chat->owner_chatter_id == $chatter_id) {
                throw new ChatException("You cannot remove yourself from a chat you created.", 409);
            }
        } else {
            $chat = $request->getOwnedChatOrFail($chat_id);
        }

        // This endpoint supports the "leave chat" button.
        // No one can leave public chat and no one can remove members from a private chat
        $allowedChatTypes = [ 'group', 'referral', 'case' ];
        if (!in_array($chat->chat_type, $allowedChatTypes)) {
            throw new ChatException("Users cannot be individually removed from chats of that type.", 400);
        }

        $participant = ChatParticipant::with('chatter')
            ->where('chatter_id', $chatter_id)
            ->where('chat_id', $chat_id)
            ->first();
        if ($participant === null) {
            //We already know there's nothing to do,
            // but let's just make sure user exists and throw a potentially helpful error if not.
            if (Chatter::find($chatter_id) === null) {
                throw new ChatException("User not found.", 404);
            }
        } else {
            if (!$participant->intentionalDelete()) {
                throw new \Exception("Failed to remove user from chat.");
            };

            $chatOrCase = $chat->chat_type == "case" ? "case" : "chat";
            $pushNoti->send(
                recipients: collect([$participant->chatter]),
                title: "IAO - Removed from " . ucfirst($chatOrCase),
                body: "You have been removed from " . $chat->title,
                notiType: "delete_{$chatOrCase}",
                args: [
                    "{$chatOrCase}Id" => $chat->id,
                    "{$chatOrCase}_id" => $chat->id,
                ]
            );
        }

        //to be consistent with other endpoints, it counts as success if the user was already not in chat
        return response()->json([
                'message' => $participant === null ? 'User was already not in chat.' : 'User removed from chat.'
            ]);
    }
}
