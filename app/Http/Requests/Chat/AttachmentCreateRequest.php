<?php

namespace App\Http\Requests\Chat;

use Illuminate\Validation\Rules\File as FileRules;

class AttachmentCreateRequest extends ChatRequest
{
    public function additionalRules(): array
    {
        /*
         * Working formats tested in android app:
         * jpg
         * jpeg
         * webp (static or animated)
         * gif (animated, didn't test a static gif)
         * png
         *
         * Non-working formats:
         * svg
         */
        return [
            //'file' => 'required|image|mimes:jpg,jpeg,png,gif,webp|max:4096',
            'file' => [
                'required',
                FileRules::types(self::ATTACHMENT_TYPES)->max(self::ATTACHMENT_MAX_SIZE_STRING),
            ],
        ];
    }
}
