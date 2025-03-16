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
        return $this->withMeta([
            'ACCT'  => $this->getUserMeta('role', ''), //this is also in wp_capabilities
            'MID'   => $this->user_login,
            'SAL'   => '',                              //TODO: Salutation
            'FN'    => $this->getUserMeta('first_name', ''),
            'MN'    => '',                              //TODO: Middle Name
            'LN'    => $this->getUserMeta('last_name', ''),
            'SUF'   => '',                              //TODO: Suffix
            'DEG'   => $this->getUserMeta('degrees', ''),

            'EM'    => $this->user_email,
            'WB'    => $this->user_url,
            'PH'    => $this->getUserMeta('phone_number', ''),
            'FX'    => $this->getUserMeta('fax', ''),

            'CTRY'  => $this->getUserMeta('filter_country', ''), //this is also just 'country'
            'ADD1'  => $this->getUserMeta('street_address', ''),
            'ADD2'  => $this->getUserMeta('address_two', ''),
            'CITY'  => $this->getUserMeta('filter_city', ''),
            'ST'    => $this->getUserMeta('filter_state', ''),
            'PST'   => $this->getUserMeta('postal_code', ''),

            'TCA'   => $this->hasTechnique('controlled arch'),
            'TCOS'  => $this->hasTechnique('cosmetic'),
            'TEW'   => $this->hasTechnique('edgewise'),
            'TFBA'  => $this->hasTechnique('fast braces'),  //this is called 'Fast Braces' in the db, not Fast Braces/Aligners
            'TFUN'  => $this->hasTechnique('functionals'),
            'TSA'   => $this->hasTechnique('sleep apnea'),
            'TSW'   => $this->hasTechnique('straight wire'),
            'TTE'   => $this->hasTechnique('tip-edge'),
            'TTMD'  => $this->hasTechnique('tmd'),
        ]);
    }
}
