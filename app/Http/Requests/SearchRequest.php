<?php
namespace App\Http\Requests;

class SearchRequest extends ApiRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function additionalRules(): array
    {
        return [
            'PAGE' => 'integer|min:0'
        ];
    }

    public function explodeArg($arg) : \Illuminate\Support\Collection
    {
        $str = $this->get($arg, "");
        return collect(explode(",", $str))->map(function ($item) {
            return trim($item);
        })->reject(function ($item) {
            return empty($item);
        })->unique()
            ->values();
    }

    public function resultsPerPage() : int
    {
        return $this->has('PAGE') ? 10 : PHP_INT_MAX;
    }
}
