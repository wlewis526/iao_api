<?php
namespace App\Http\Requests\Chat;

use App\Models\Chat;

/*
 * This has attachments, but it's not trying to upload them. It's just an array of URLs.
 * We want to remove every attachment that is not in this array of URLs.
 */
class CaseUpdateFirstMessageRequest extends ChatRequest
{
    public function additionalRules() : array
    {
        return [
            'description' => 'required|string|notEmpty|max:255',
            'attachments' => 'sometimes|array',
            'attachments.*.file_url' => 'required|string|notEmpty',
        ];
    }
}

