<?php

namespace App\Http\Requests\Chat;

use App\Exceptions\ChatException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/*
 * Wrapper class in case of shenanigans in chat server migration
 */
class ChatApiRequest extends FormRequest
{
    protected function failedAuthorization()
    {
        throw new ChatException("Unauthorized", 403);
    }

    protected function failedValidation(Validator $validator)
    {
        $errors = $validator->errors();
        throw new ChatException($errors->first(), 400);
    }
}
