<?php

namespace App\Http\Resources;

use App\Services\WpUserRoleService;
use Illuminate\Http\Request;

class MemberResource extends ApiResource
{
    protected $roleService = null;

    public static function getRequiredUserMetas() : array
    {
        return [
            'prefix', 'first_name', 'middle_name', 'last_name', 'suffix', 'degrees', 'wp_capabilities', 'company',
            'street_address', 'address_two', 'filter_city', 'filter_state', 'filter_country', 'postal_code',
            'phone_number', 'fax',
        ];
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        if ($this->roleService == null) {
            $this->roleService = new WpUserRoleService();
        }



        return [
            'MID'   => $this->getMID(),
            'Name'  => $this->getFullName(),
            'Type'  => $this->roleService->getUserAccountType($this->resource),
                //not sure about this one. There's a field to enter it in wp-admin but I don't see it displayed on the site
            'PR'    => $this->getMeta('company', ''),
            'City'  => $this->getMeta('filter_city', ''),
            'State' => $this->getMeta('filter_state', ''),
            'Ctry'  => $this->getMeta('filter_country', ''),
            'Phone' => $this->getMeta('phone_number', ''),
            'Addr'  => $this->getFullAddress(),
            'Fax'   => $this->getMeta('fax', ''),
            'EM'    => $this->user_email,
            'Web'   => $this->user_url,
        ];
    }
}
