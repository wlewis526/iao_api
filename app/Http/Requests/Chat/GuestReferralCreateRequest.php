<?php
namespace App\Http\Requests\Chat;

//like ChatCreateRequest, but we don't require a type because it's always 'case'
class GuestReferralCreateRequest extends ChatRequest
{
    public function authorize(): bool
    {
        return true;    //allowed without login
    }
    public function additionalRules() : array
    {
        return [
            'title' => 'required|string|min:1|max:255',
            'description' => 'required|string|min:1|max:255',
            'is_anonymous' => 'boolean',
            'refer_to_email' => 'required|email',
        ];
    }
}

