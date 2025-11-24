<?php
namespace App\Http\Requests\Chat;

use App\Models\Chat;

//like ChatCreateRequest, but we don't require a type because it's always 'case'
class CaseCreateRequest extends ChatRequest
{
    public function additionalRules() : array
    {
        return [
            'title' => 'required|string|notEmpty|max:255',
        ];
    }
}

