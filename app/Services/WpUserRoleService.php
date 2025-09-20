<?php
namespace App\Services;

use App\Helpers\Debug;
use App\Models\WpUser;
use Illuminate\Support\Facades\DB;
class WpUserRoleService
{
    protected static $ROLES_DATA = null;

    //Users with these roles appear in member search
    const MEMBER_ROLES = [
        'Member - Associate',
        'Member - Active',
        'Member - Diplomate',
        'Member - Fellow',
        'Member - Lifetime',
        'Member - Lifetime Active',
        'Member - Lifetime Diplomate',
        'Member - Lifetime Fellow',
    ];

    //users with these roles can log into the app
    const APP_PERMITTED_ROLES = [
        'Member - Associate',
        'Member - Active',
        'Member - Diplomate',
        'Member - Fellow',
        'Member - Lifetime',
        'Member - Lifetime Active',
        'Member - Lifetime Diplomate',
        'Member - Lifetime Fellow',
        'Administrator',
        'Journal - Complimentary',
        'Journal - Online Only',
        'Journal - Subscriber',
        'Member - Board Eligible',
        'Member - Dental Auxiliary',
        'Member - Event',
        'Member - Honorary',
        'Member - Student',
        'Member - Vendor',
        'Non-member/Staff/Advisor',
    ];

    protected function loadRolesData() : void
    {
        $rows = DB::connection('iao')->select(
            "select * from wp_options where option_name = 'wp_user_roles';");
        if (empty($rows)) {
            throw new \Exception("Roles not found in WordPress database.");
        }
        $serializedRoles = data_get($rows, "0.option_value");
        self::$ROLES_DATA = unserialize($serializedRoles);
    }

    protected function lazyLoadRoles()
    {
        if (self::$ROLES_DATA === null) {
            $this->loadRolesData();
        }
    }

    protected function getUserRoleNames(WpUser $wpUser)
    {
        $capabilities = $wpUser->getMeta('wp_capabilities', '');

        $rawRoles = [];
        if (!empty($capabilities)) {
            try {
                $arr = unserialize($capabilities);
                foreach ($arr as $role => $value) {
                    if ($value) {
                        $rawRoles[] = $role;
                        break;
                    }
                }
            } catch (\Exception $ex) {
                //can't be unserialized, do nothing
            }
        }

        if (empty($rawRoles)) {
            return [];
        }
        $this->lazyLoadRoles();
        $roleNames = [];

        foreach ($rawRoles as $rawRole) {
            $roleName = data_get(self::$ROLES_DATA, "{$rawRole}.name", null);
            if ($roleName != null) {
                $roleNames[] = $roleName;
            }
        }
        return $roleNames;
    }

    public function getUserAccountType(WpUser $wpUser)
    {
        $roleNames = $this->getUserRoleNames($wpUser);
        return empty($roleNames) ? '' : $roleNames[0];
    }

    public function getRoleNames() : \Illuminate\Support\Collection
    {
        $out = collect();
        $this->lazyLoadRoles();
        foreach (self::$ROLES_DATA as $rawName => $roleData) {
            $out->put($rawName, $roleData['name']);
        }
        return $out;
    }

    public function getMemberRoleNames() : \Illuminate\Support\Collection
    {
        return $this->getRoleNames()->filter(function ($friendlyRoleName) {
           return in_array($friendlyRoleName, self::MEMBER_ROLES);
        });
    }

    public function getAppPermittedRoleNames() : \Illuminate\Support\Collection
    {
        return $this->getRoleNames()->filter(function ($friendlyRoleName) {
            return in_array($friendlyRoleName, self::APP_PERMITTED_ROLES);
        });
    }
}
