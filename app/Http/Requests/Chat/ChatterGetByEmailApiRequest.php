<?php
namespace App\Http\Requests\Chat;

class ChatterGetByEmailApiRequest extends ChatApiRequest
{
    public function rules(): array
    {
        return [
            'email' => 'required',
        ];
    }
}
