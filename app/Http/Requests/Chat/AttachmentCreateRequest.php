<?php

namespace App\Http\Requests\Chat;

use App\Models\Chat;

class AttachmentCreateRequest extends ChatRequest
{
    public function additionalRules(): array
    {
        return [
            //'file' => 'required|array',
            //'file.filename' => 'required|string',
            'file' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ];
    }
}
