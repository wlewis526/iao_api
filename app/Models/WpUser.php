<?php
namespace App\Models;

use App\Exceptions\ApiException;
use App\Helpers\Debug;
use App\Services\WpUserRoleService;
use Illuminate\Support\Facades\Auth;

class WpUser extends AbstractWpModel
{
    protected $metaModel = "WpUserMeta";
    protected $metaForeignKey = "user_id";

    public static function current() : WpUser
    {
        $larUser = Auth::user();
        if ($larUser == null) {
            throw new ApiException("No user logged in.");
        }
        $wp_user_id = $larUser->wp_user_id;
        $wpUser = WpUser::find($wp_user_id);
        if (empty($wpUser)) {
            throw new ApiException('Failed to retrieve user data from IAOrtho.');
        }
        return $wpUser;
    }

    /*
    public function wpUserMetas()
    {
        return $this->hasMany(WpUserMeta::class, 'user_id');
    }

    public function getUserMeta($key, $default = null) : mixed
    {
        $meta = $this->wpUserMetas->firstWhere('meta_key', $key);
        return $meta ? $meta->meta_value : $default;
    }

    public function setUserMeta($key, $value) : WpUserMeta
    {
        if (!$this->exists()) {
            throw new ApiException("Cannot call setUserMeta() on a WpUser that does not exist in the database.");
        }
        $meta = $this->wpUserMetas->firstWhere('meta_key', $key);
        if ($meta == null) {
            $meta = new WpUserMeta([
                'user_id' => $this->ID,
                'meta_key' => $key,
            ]);
        }
        $meta->meta_value = $value;
        return $meta;
    }
    */

    public function getFullName()
    {
        $middle = $this->getMeta('middle_name');
        if (strlen($middle) === 1) {
            $middle .= ".";
        }

        $frags = collect([
            $this->getMeta('prefix'),
            $this->getMeta('first_name'),
            $middle,
            $this->getMeta('last_name'),
            $this->getMeta('suffix'),
        ])->map(function($element) {
            return trim($element);
        })->filter(function($element) {
            return !empty($element);
        })->all();
        $name = implode(" ", $frags);

        $degrees = trim($this->getMeta('degrees', ''));
        if (!empty($degrees)) {
            $name .= ", " . $degrees;
        }
        return $name;
    }

    /*
    public function getACCT()
    {
        //return $this->getMeta('role', '');
        $out = '';
        $capabilities = $this->getMeta('wp_capabilities', '');
        if (!empty($capabilities)) {
            try {
                $arr = unserialize($capabilities);
                foreach ($arr as $role => $value) {
                    if ($value) {
                        $out = $role;
                        break;
                    }
                }
            } catch (\Exception $ex) {
                //can't be unserialized, do nothing
            }
        }
        return $out;
    }
    */

    public function getMID()
    {
        return $this->user_login;
    }

    public function getFullAddress()
    {
        $commaSeparatedPart = implode(", ", collect([
                $this->getMeta('street_address', ''),
                $this->getMeta('address_two', ''),
                $this->getMeta('filter_city', ''),
                $this->getMeta('filter_state', ''),
            ])->filter(function($element) {
                return !empty($element);
            })->all()
        );
        $address = implode(" ", collect([
                $commaSeparatedPart,
                $this->getMeta('postal_code', ''),
                $this->getMeta('filter_country', ''),
            ])->filter(function($element) {
                return !empty($element);
            })->all()
        );
        return $address;
    }

    //member roles should be the return value of WpUserRoleService::getMemberRoleNames(), or just its keys
    public function scopeInRoles($query, $memberRoles)
    {
        $memberRoleKeys = $memberRoles->keys();
        if ($memberRoleKeys->count() < 1) {
            return $query->whereRaw('0');
        }
        if (is_numeric($memberRoleKeys->first())) {
            $memberInternalRoles = $memberRoles;
        } else {
            $memberInternalRoles = $memberRoleKeys;
        }

        return $query->whereHas('wpMetas', function ($roleQuery) use ($memberInternalRoles) {
            $roleQuery->where('meta_key', 'wp_capabilities')->where(function($roleOrQuery) use ($memberInternalRoles) {
                $first = true;
                foreach ($memberInternalRoles as $memberRole) {
                    if ($first) {
                        $roleOrQuery->where('meta_value', 'like', "%{$memberRole}%");
                        $first = false;
                    } else {
                        $roleOrQuery->orWhere('meta_value', 'like', "%{$memberRole}%");
                    }
                }
            });
        });
    }

    public function hasTechnique($techniqueName) : bool
    {
        $nameLower = strtolower(trim($techniqueName));

        //set a limit here, this loop can't run more than 500 times
        $numTechniques = min(intval($this->getMeta('techniques')), 500);
        for ($i = 0; $i < $numTechniques; $i++) {
            $metaKey = "techniques_{$i}_technique";
            $meta = $this->getMeta($metaKey);
            if ($meta != null) {
                if (strtolower(trim($meta)) == $nameLower) {
                    return true;
                }
            }
        }
        return false;
    }

    /*
     * Return true iff the user has a valid 'paidthru' meta value representing a calendar year,
     * and the current date is before October 1 of that year.
     *
     * This logic is copied from plugins/iao-custom-features/includes/gform.php.
     */
    public function isPaymentCurrent() : bool
    {
        $paidThruYear = $this->getMeta('paidthru', '');
        $isCurrent = false;
        if (strlen($paidThruYear) == 4) {
            $intThruYear = intval($paidThruYear);
            if ($intThruYear > 999 && $intThruYear < 10000) {	//valid value, we got a 4-digit year
                //this is a logic change compared to iaortho.org. Members are "paid up" through the end of the calendar year
                //even though the iaortho.org profile page shows their payment lapsed on October 1
                $lastDay = "{$paidThruYear}-12-31";
                $today = date("Y-m-d");
                if ($today < $lastDay) {
                    $isCurrent = true;
                }
            }
        }
        return $isCurrent;
    }

    public function scopeMobileVisible($query)
    {
        return $query->whereHas('wpMetas', function($metaQuery) {
           return $metaQuery->where('meta_key', 'mobile_visible')
                ->where('meta_value', 1);
        });
    }

    public function scopeMobileLoginEnabled($query)
    {
        return $query->whereHas('wpMetas', function($metaQuery) {
            return $metaQuery->where('meta_key', 'mobile_login_enabled')
                ->where('meta_value', 1);
        });
    }

    public function scopeValidPushRecipient($query)
    {
        return $query->mobileLoginEnabled();
    }

    public function isValidPushRecipient()
    {
        return $this->getBoolMeta('mobile_login_enabled');
    }

    /*
     * Users can be listed for adding to chat, or returned by member directory, if any of the following are true:
     *  - They are in an app permitted role
     *  - They are flagged mobile_visible
     *  - They are flagged mobile_login_enabled
     *
     * Users with mobile_visible = false are checked for in MemberResource. They get returned with a lot of their data
     * blanked out and won't be displayed in lists by the FE.
     */
    public function scopeChatAllowed($query)
    {
        return $query->where(function($chatAllowedQuery) {
            $roleService = new WpUserRoleService;
            return $chatAllowedQuery->inRoles($roleService->getAppPermittedRoleNames())
                ->orWhereHas('wpMetas', function($metaQuery) {
                    return $metaQuery->whereIn('meta_key', ['mobile_visible', 'mobile_login_enabled'])
                        ->where('meta_value', 1);
                });
        });
    }

    /*
    public function getAccountType() : string|null
    {
        $str = $this->getMeta('wp_capabilities');
        $arr = $str === null ? [] : unserialize($str);
        foreach ($arr as $role) {
            if (!str_starts_with($role, "bbp_")) {
                return $role;
            }
        }
        return null;
    }

    public function setAccountType(string $value) : WpUserMeta
    {
        $str = $this->getMeta('wp_capabilities');
        $arr = $str === null ? [] : unserialize($str);

        $didSet = false;
        for ($i = 0; $i < count($arr); $i++) {
            if (!str_starts_with($arr[$i], "bbp_")) {
                $arr[$i] = $value;
                $didSet = true;
                break;
            }
        }
        if (!$didSet) {
            $arr[] = $value;
        }
        return $this->setMeta('wp_capabilities', serialize($arr));
    }
    */
}
