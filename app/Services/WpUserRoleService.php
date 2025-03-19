<?php
namespace App\Services;

use App\Helpers\Debug;
use App\Models\WpUser;
use Illuminate\Support\Facades\DB;
class WpUserRoleService
{
    protected $rolesData = null;

    protected function loadRolesData() : void
    {
        $rows = DB::connection('iao')->select(
            "select * from wp_options where option_name = 'wp_user_roles';");
        if (empty($rows)) {
            throw new \Exception("Roles not found in WordPress database.");
        }
        $serializedRoles = data_get($rows, "0.option_value");
        $this->rolesData = unserialize($serializedRoles);
    }

    protected function lazyLoadRoles()
    {
        if ($this->rolesData === null) {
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
            $roleName = data_get($this->rolesData, "{$rawRole}.name", null);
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
}
