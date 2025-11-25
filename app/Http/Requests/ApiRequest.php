<?php

namespace App\Http\Requests;

use App\Exceptions\ForbiddenException;
use App\Exceptions\InvalidApiKeyException;
use App\Exceptions\ValidationException;
use App\Rules\GuestApiKeyRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Facades\Log;

class ApiRequest extends FormRequest
{
    const PARAM_API_KEY = 'APIKey';
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;    //we're using LoggedInMiddleware to handle auth, so don't worry about this
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge([
            self::PARAM_API_KEY => [ 'required', new GuestApiKeyRule ],
        ], $this->additionalRules());
    }

    //override me!
    public function additionalRules(): array
    {
        return [];
    }

    public function messages(): array
    {
        return array_merge([
            (self::PARAM_API_KEY . ".required") => "API Key is required.",
        ], $this->additionalMessages());
    }

    //override me!
    public function additionalMessages() : array
    {
        return [];
    }

    protected function failedAuthorization()
    {
        throw new ForbiddenException();
    }

    protected function failedValidation(Validator $validator)
    {
        $errors = $validator->errors();
        $apiKeyError = $errors->first(self::PARAM_API_KEY);
        if ($apiKeyError != null) { //API Key errors have a special error code
            throw new InvalidApiKeyException($apiKeyError);
        } else {
            throw new ValidationException($errors->first());
        }
    }
}
