<?php
namespace App\Http\Controllers;

/*
 * Port of old server chatController and caseController message endpoints.
 */

use App\Exceptions\ChatException;
use App\Http\Requests\Chat\AttachmentCreateRequest;
use App\Http\Requests\Chat\CaseUpdateFirstMessageRequest;
use App\Http\Requests\Chat\ChatMessageCreateRequest;
use App\Http\Requests\Chat\ChatRequest;
use App\Http\Resources\Chat\ChatMessageResource;
use App\Models\Attachment;
use App\Models\ChatMessage;
use App\Services\PushNotiService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ChatMessageController extends Controller
{
    public function index(ChatRequest $request, $chat_id)
    {
        $chat = $request->getParticipatingChatOrFail($chat_id);
        $messages = $chat->messages()->with('chatter')->with('attachments')->get();
        foreach ($messages as $message) {
            $message->setRelation('chat', $chat);   //need this to determine if the message needs to be anonymous
        }
        return ChatMessageResource::collection($messages);
    }

    public function create(ChatMessageCreateRequest $request, PushNotiService $pushNoti, $chat_id)
    {
        $chat = $request->getParticipatingChatOrFail($chat_id);
        $text = trim($request->input('message'));
        $message = new ChatMessage([
            'chat_id' => $chat_id,
            'chatter_id' => $request->getChatter()->id,
            'message' => $text,
        ]);
        if (!$message->save()) {
            throw new ChatException("Failed to save message.", 500);
        }

        $recipients = $chat->chatters()->get();

        if ($chat->chat_type == "case") {
            $pushNoti->send(
                recipients: $recipients,
                title: "Ortho - New Message Received",
                body: $chat->title,
                notiType: "new_case_message",
                args: [
                    'caseId' => $message->chat_id,
                    'case_id' => $message->chat_id,
                    'case_title' => $chat->title,
                ]
            );
        } else {
            $pushNoti->send(
                recipients: $recipients,
                title: $chat->chat_type == "public" ? "Ortho - Public Message" : "Ortho - Chat Message",
                body: $text,
                notiType: $chat->chat_type == "public" ? "new_public_message" : "new_chat_message",
                args: [
                    'chatId' => $message->chat_id,
                    'chat_id' => $message->chat_id,
                    'chat_type' => $chat->chat_type,
                    'chat_title' => $chat->title,
                ]
            );
        }
        $message->setRelation('chat', $chat); //need this to determine if the message needs to be anonymous
        return new ChatMessageResource($message);
    }

    public function uploadAttachment(AttachmentCreateRequest $request, $message_id)
    {
        $message = $request->getOwnedMessageOrFail($message_id);
            //not used, just checking that user is still in the chat
        $chat = $request->getParticipatingChatOrFail($message->chat_id);

        $file = $request->file('file');

        /*
        Log::info("here's the file data we supposedly uploaded (type = " . gettype($file) . ")");
        Log::info(json_encode($file));
        if (!is_array($file && !is_null($file))) {
            Log::info("class: " . get_class($file));
        }
        */

        $newName = "" . time() . "_" . rand(1000000, 9999999) . "." . $file->getClientOriginalExtension();
        $uploadToDir = public_path('uploads');
        //Log::info("uploadToDir = {$uploadToDir}");
        $file->move($uploadToDir, $newName);

        $url = url("uploads/{$newName}");

        $attachment = new Attachment([
            'chat_message_id' => $message_id,
                // TODO: this may fail if file->move() returns an array, which I guess it's allowed to do?
            'file_url' => $url,
        ]);
        if (!$attachment->save()) {
            throw new ChatException("Failed to add attachment to the message.", 500);
        }

        return response()->json([ 'url' => $url ]);
    }

    public function delete(ChatRequest $request, PushNotiService $pushNoti, $chat_id, $message_id)
    {
        $chat = $request->getParticipatingChatOrFail($chat_id);
        $message = $request->getOwnedMessageOrFail($message_id, $chat_id);

        if ($chat->hasSpecialFirstMessage() && $message->id == $chat->firstMessage?->id) {
            throw new ChatException(
                "Deleting the first message of a Case or Referral chat is not allowed.", 400);
        }

        if (!$message->delete()) { //soft-delete
            throw new ChatException('Failed to delete message.', 500);
        }

        $chatOrCase = $chat->chat_type == "case" ? "case" : "chat";
        $chatCaseOrPublic = $chat->chat_type == "public" ? "public" : $chatOrCase;
        $pushNoti->send(
            recipients: $chat->chatters()->get(),
            title: "Ortho - " . ucfirst($chatCaseOrPublic) . " Message Deleted",
            body: "Delete " . ucfirst($chatCaseOrPublic) . " Message",
            notiType: "delete_{$chatCaseOrPublic}_message",
            args: [
                "{$chatOrCase}Id" => $message->chat_id,
                "{$chatOrCase}_id" => $message->chat_id,
                'messageId' => $message->id,
                'message_id' => $message->id,
            ]
        );

        $message->setRelation('chat', $chat); //need this to determine if the message needs to be anonymous
        return new ChatMessageResource($message);
    }

    public function updateSpecialFirstMessage(CaseUpdateFirstMessageRequest $request, $chat_id)
    {
        $chat = $request->getOwnedChatOrFail($chat_id);
        if (!$chat->hasSpecialFirstMessage()) {
            throw new ChatException("This feature is only available for Case and Referral chats.", 409);
        }
        $message = $chat->firstMessage;
        if ($message == null) {
            throw new ChatException("No messages found in chat", 404);
        }
        $message->message = trim($request->input('description'));
        //this is the rare case where you could potentially take ownership of someone else's message.
        //This should be impossible during normal use of the app though.
        $message->chatter_id = $request->getChatter()->id;

        $attachmentsToKeep = collect($request->input('attachments'))->pluck('file_url')->values();
        $attachmentsDeleteQuery = $message->attachments();
        if (!$attachmentsToKeep->isEmpty()) {
            $attachmentsDeleteQuery->whereNotIn('file_url', $attachmentsToKeep);
        }

        DB::beginTransaction();
        try {
            $message->saveOrFail();
            $attachmentsDeleteQuery->delete();
            DB::commit();
        } catch (\Exception $ex) {
            DB::rollBack();
            throw new ChatException("Failed to update first message.", 500, $ex);
        }

        return response()->json([ 'success'=>true ]);
    }
}
