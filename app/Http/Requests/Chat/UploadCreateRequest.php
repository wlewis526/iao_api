<?php
namespace App\Http\Requests\Chat;

class UploadCreateRequest extends ChatRequest
{
    public function additionalRules(): array
    {
        return [
            'file_name' => 'required|string|min:1|max:127',
            'mime_type' => 'required|string|min:1|max:127',
            'total_size' => 'required|integer|min:1',
        ];
    }
}
