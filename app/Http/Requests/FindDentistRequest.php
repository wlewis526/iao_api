<?php

namespace App\Http\Requests;

use App\Rules\GuestApiKeyRule;

class FindDentistRequest extends SearchRequest
{
    public function additionalRules(): array
    {
        return [
            self::PARAM_API_KEY => [ 'required', new GuestApiKeyRule ],
            'PAGE' => 'integer|min:0',
            'LAT' => 'required|numeric|between:-90,90',
            'LNG' => 'required|numeric|between:-180,180',
            'RAD' => 'required_without:RangeNS,RangeEW|numeric|min:0',
            'RangeNS' => 'required_without:RAD|numeric|min:0',
            'RangeEW' => 'required_without:RAD|numeric|min:0',
        ];
    }

    public function additionalMessages(): array
    {
        $boundsMsg = "Must submit bounds as either radius of a circle in miles (RAD), " .
            "or a maximum north-south and east-west distance in miles (RangeNS and RangeEW).";

        return [
            (self::PARAM_API_KEY . ".required") => "API Key is required.",
            'LAT' => 'Latitude (LAT) must be a number between -90 and 90.',
            'LNG' => 'Longitude (LNG) must be a number between -180 and 180.',
            'RAD' => $boundsMsg,
            'RangeNS' => $boundsMsg,
            'RangeEW' => $boundsMsg,
        ];
    }
}
