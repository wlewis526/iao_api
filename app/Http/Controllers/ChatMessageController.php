<?php
namespace App\Http\Controllers;

/*
 * Port of old server chatController and caseController message endpoints.
 */

use App\Exceptions\ChatException;
use App\Http\Requests\Chat\AttachmentCreateRequest;
use App\Http\Requests\Chat\CaseUpdateFirstMessageRequest;
use App\Http\Requests\Chat\ChatMessageCreateRequest;
use App\Http\Requests\Chat\ChatMessageWithAttachmentsCreateRequest;
use App\Http\Requests\Chat\ChatRequest;
use App\Http\Resources\Chat\ChatMessageResource;
use App\Models\Attachment;
use App\Models\ChatMessage;
use App\Services\AttachmentService;
use App\Services\PushNotiService;
use Illuminate\Support\Facades\Auth;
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
            'sequence_order' => $request->input('sequence_order', 0),
            'quoted_id' => $request->input('quoted_id'),
            'quoted_name' => $request->input('quoted_name'),
            'quoted_text' => $request->input('quoted_text'),
        ]);
        if (!$message->save()) {
            throw new ChatException("Failed to save message.", 500);
        }
        $message->setRelation('chat', $chat); //need this to determine if the message needs to be anonymous
        $pushNoti->notifyNewMessage($chat, $message);
        return new ChatMessageResource($message);
    }

    public function createWithAttachments(
        ChatMessageWithAttachmentsCreateRequest $request,
        AttachmentService $attachmentSvc,
        PushNotiService $pushNoti,
        $chat_id
    ) {
        $chat = $request->getParticipatingChatOrFail($chat_id);
        $text = trim($request->input('message'));
        $chatter_id = $request->getChatter()->id;
        $sequence_start  = $request->input('sequence_start', 0);
        $messages = collect();

        DB::beginTransaction();
        try {
            $files = $request->file('files');
            for ($i = 0; $i < count($files); $i++) {
                $message = new ChatMessage([
                    'chat_id' => $chat_id,
                    'chatter_id' => $chatter_id,
                    'message' => $i == count($files) - 1 ? $text : "",
                    'sequence_order' => $sequence_start + $i,
                    'quoted_id' => $i == 0 ? $request->input('quoted_id') : null,
                    'quoted_name' => $i == 0 ? $request->input('quoted_name') : null,
                    'quoted_text' => $i == 0 ? $request->input('quoted_text') : null,
                ]);
                if (!$message->save()) {
                    throw new ChatException("Failed to save message {$i}.", 500);
                }
                $url = $attachmentSvc->upload($files[$i]);
                $attachment = new Attachment([
                    'chat_message_id' => $message->id,
                    'file_url' => $url,
                ]);
                if (!$attachment->save()) {
                    throw new ChatException("Failed to save attachment {$i}.", 500);
                }
                $attachment->setRelation('message', $message);
                $message->setRelation('chat', $chat);
                $message->setRelation('attachments', collect([$attachment]));
                $messages->add($message);
            }
            DB::commit();
        } catch (\Exception $ex) {
            DB::rollBack();
            throw $ex;
        }
        $pushNoti->notifyNewMessage($chat, $messages->last());

        return ChatMessageResource::collection($messages);
    }

    public function uploadAttachment(
        AttachmentCreateRequest $request, AttachmentService $attachmentSvc, PushNotiService $pushNoti, $message_id
    ) {
        $message = $request->getOwnedMessageOrFail($message_id);
            //not used, just checking that user is still in the chat
        $chat = $request->getParticipatingChatOrFail($message->chat_id);

        $url = $attachmentSvc->upload($request->file('file'));

        $attachment = new Attachment([
            'chat_message_id' => $message_id,
                // TODO: this may fail if file->move() returns an array, which I guess it's allowed to do?
            'file_url' => $url,
        ]);
        if (!$attachment->save()) {
            throw new ChatException("Failed to add attachment to the message.", 500);
        }
        $pushNoti->notifyAttachment($chat, $message, $attachment);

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
            recipients: $chat->chatters()->where('chatters.id', '<>', Auth::user()?->chatter?->id ?? 0)->get(),
            title: "IAO - " . ucfirst($chatCaseOrPublic) . " Message Deleted",
            body: "Message deleted from " . $chat->title,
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

    public function updateSpecialFirstMessage(
        CaseUpdateFirstMessageRequest $request, PushNotiService $pushNoti, $chat_id
    ) {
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
        $pushNoti->notifyUpdateMessage($chat, $message);

        return response()->json([ 'success'=>true ]);
    }
}
