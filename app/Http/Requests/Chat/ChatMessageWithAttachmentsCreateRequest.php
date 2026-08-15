<?php
namespace App\Http\Requests\Chat;

use App\Models\Chat;
use Illuminate\Validation\Rules\File as FileRules;

class ChatMessageWithAttachmentsCreateRequest extends ChatRequest
{
    //old server has a sender_id. We don't care. It's always the current user.
    public function additionalRules() : array
    {
        return [
            'message' => 'required|string|min:1|max:255',
            'sequence_order' => 'nullable|integer|min:0',
            'quoted_name' => 'required_with:quoted_text|nullable|string|max:255',
            'quoted_text' => 'required_with:quoted_name|nullable|string|max:255',
            'files' => 'required|array',
            'files.*' => [
                'required',
                FileRules::types(self::ATTACHMENT_TYPES)->max(self::ATTACHMENT_MAX_SIZE_STRING),
            ],
        ];
    }
}
