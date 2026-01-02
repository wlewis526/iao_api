<?php

namespace App\Http\Resources;

use App\Models\Section;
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
            'phone_number', 'fax', 'paidthru', 'section', 'mobile_visible', 'mobile_login_allowed',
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

        $accountType = self::$roleService->getUserAccountType($this->resource);
        //$visible = self::$roleService->getMemberRoleNames()->contains($accountType) && $this->isPaymentCurrent();
        $visible = $this->isVisible(); // && $this->isPaymentCurrent();

        $out = [
            'MID'       => $this->getMID(),
            'Name'      => $this->getFullName(),
            'FN'        => $this->getMeta('first_name', ''),
            'LN'        => $this->getMeta('last_name', ''),
            'Type'      => $accountType,
                //not sure about this one. There's a field to enter it in wp-admin but I don't see it displayed on the site
            'PR'        => $visible ? $this->getMeta('company', '') : '',
            'City'      => $visible ? $this->getMeta('filter_city', '') : '',
            'State'     => $visible ? $this->getMeta('filter_state', '') : '',
            'Ctry'      => $visible ? $this->getMeta('filter_country', '') : '',
            'Section'   => $visible ? Section::sanitizeName($this->getMeta('section', '')) : '',
            'Zip'       => $visible ? $this->getMeta('postal_code', '') : '',
            'Phone'     => $visible ? $this->getMeta('phone_number', '') : '',
            'Addr'      => $visible ? $this->getFullAddress() : '',
            'Fax'       => $visible ? $this->getMeta('fax', '') : '',
            'EM'        => $this->user_email,
            'Web'       => $visible ? $this->user_url : '',
            'PaidThru'  => $visible ? $this->getMeta('paidthru', '') : '',
            'Visible'   => $visible,
        ];
        //do a whenLoaded() kind of thing for office_lat and office_lng
        $lat = $this->getMeta('office_lat', false);
        $lng = $this->getMeta('office_lng', false);
        if ($lat !== false && $lng !== false) {
            $out['LAT'] = $visible ? $lat : '';
            $out['LNG'] = $visible ? $lng : '';
        }
        return $out;
    }
}
