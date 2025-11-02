<?php

namespace App\Http\Resources;

use App\Services\WpUserRoleService;
use Illuminate\Http\Request;

class MemberResource extends ApiResource
{
    protected static $roleService = null;

    public static function getRequiredUserMetas() : array
    {
        return [
            'prefix', 'first_name', 'middle_name', 'last_name', 'suffix', 'degrees', 'wp_capabilities', 'company',
            'street_address', 'address_two', 'filter_city', 'filter_state', 'filter_country', 'postal_code',
            'phone_number', 'fax', 'paidthru', 'section',
        ];
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        if (self::$roleService == null) {
            self::$roleService = new WpUserRoleService();
        }

        $out = [
            'MID'       => $this->getMID(),
            'Name'      => $this->getFullName(),
            'Type'      => self::$roleService->getUserAccountType($this->resource),
                //not sure about this one. There's a field to enter it in wp-admin but I don't see it displayed on the site
            'PR'        => $this->getMeta('company', ''),
            'City'      => $this->getMeta('filter_city', ''),
            'State'     => $this->getMeta('filter_state', ''),
            'Ctry'      => $this->getMeta('filter_country', ''),
            'Section'   => $this->getMeta('section', ''),
            'Phone'     => $this->getMeta('phone_number', ''),
            'Addr'      => $this->getFullAddress(),
            'Fax'       => $this->getMeta('fax', ''),
            'EM'        => $this->user_email,
            'Web'       => $this->user_url,
            'PaidThru'  => $this->getMeta('paidthru', ''),
        ];
        //do a whenLoaded() kind of thing for office_lat and office_lng
        $lat = $this->getMeta('office_lat', false);
        $lng = $this->getMeta('office_lng', false);
        if ($lat !== false && $lng !== false) {
            $out['LAT'] = $lat;
            $out['LNG'] = $lng;
        }
        return $out;
    }
}
