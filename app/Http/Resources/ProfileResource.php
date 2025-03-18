<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends ApiResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     *
     * TODO: Most of these meta keys are also present in wp_um_metadata. Need to figure out which takes precedence.
     */
    public function toArray(Request $request): array
    {
        return [
            'ACCT'  => $this->getMeta('role', ''), //this is also in wp_capabilities
            'MID'   => $this->user_login,
            'SAL'   => $this->getMeta('prefix', ''),
            'FN'    => $this->getMeta('first_name', ''),
            'MN'    => $this->getMeta('middle_name', ''),
            'LN'    => $this->getMeta('last_name', ''),
            'SUF'   => $this->getMeta('suffix', ''),
            'DEG'   => $this->getMeta('degrees', ''),

            'EM'    => $this->user_email,
            'WB'    => $this->user_url,
            'PH'    => $this->getMeta('phone_number', ''),
            'FX'    => $this->getMeta('fax', ''),

            'CTRY'  => $this->getMeta('filter_country', ''), //this is also just 'country'
            'ADD1'  => $this->getMeta('street_address', ''),
            'ADD2'  => $this->getMeta('address_two', ''),
            'CITY'  => $this->getMeta('filter_city', ''),
            'ST'    => $this->getMeta('filter_state', ''),
            'PST'   => $this->getMeta('postal_code', ''),

            'TCA'   => $this->hasTechnique('controlled arch'),
            'TCOS'  => $this->hasTechnique('cosmetic'),
            'TEW'   => $this->hasTechnique('edgewise'),
            'TFBA'  => $this->hasTechnique('fast braces'),  //this is called 'Fast Braces' in the db, not Fast Braces/Aligners
            'TFUN'  => $this->hasTechnique('functionals'),
            'TSA'   => $this->hasTechnique('sleep apnea'),
            'TSW'   => $this->hasTechnique('straight wire'),
            'TTE'   => $this->hasTechnique('tip-edge'),
            'TTMD'  => $this->hasTechnique('tmd'),
        ];
    }
}
