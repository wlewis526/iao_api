<?php

namespace App\Http\Requests;

use App\Models\Country;
use Illuminate\Database\Eloquent\Model;

class MemberSearchRequest extends SearchRequest
{
    public function additionalRules(): array
    {
        return [
            'DDCtry' => 'string|size:2|exists:countries,alpha2',
            'PAGE' => 'integer|min:0',
        ];
    }

    public function country() : array|null
    {
        $filterCountry = $this->get('DDCtry', null);
        if (empty($filterCountry)) {
            return null;
        }
        $country = Country::where('alpha2', $filterCountry)->first();
        if ($country == null) {
            return null;
        }
        return [
            $country->common_name,
            $country->formal_name,
            $country->alpha2,
            $country->alpha3,
        ];
    }

    public function additionalMessages(): array
    {
        //only doing the ones users are likely to see here
        return [
            'DDCtry' => 'The requested country was not found in the database.',
        ];
    }
}
