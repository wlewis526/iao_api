<?php
namespace App\Models;

use App\Exceptions\ApiException;
use Illuminate\Database\Eloquent\Model;

class WpUser extends Model
{
    public $connection = "iao";
    public $primaryKey = "ID";

    public function wpUserMetas()
    {
        return $this->hasMany(WpUserMeta::class, 'user_id');
    }

    public function getUserMeta($key, $default = null) : mixed
    {
        $meta = $this->wpUserMetas->firstWhere('meta_key', $key);
        return $meta ? $meta->meta_value : $default;
    }

    public function getFullName()
    {
        $frags = collect([
            $this->getUserMeta('first_name'),   //todo: salutation, middle name, degrees
            $this->getUserMeta('last_name'),
        ])->map(function($element) {
            return trim($element);
        })->filter(function($element) {
            return !empty($element);
        })->all();
        return implode(" ", $frags);
    }

    public function setUserMeta($key, $value) : WpUserMeta
    {
        if (!$this->exists()) {
            throw new ApiException("Cannot call setMeta() on a WpUser that does not exist in the database.");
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

    public function hasTechnique($techniqueName) : bool
    {
        $nameLower = strtolower(trim($techniqueName));

        //set a limit here, this loop can't run more than 500 times
        $numTechniques = min(intval($this->getUserMeta('techniques')), 500);
        for ($i = 0; $i < $numTechniques; $i++) {
            $metaKey = "techniques_{$i}_technique";
            $meta = $this->getUserMeta($metaKey);
            if ($meta != null) {
                if (strtolower(trim($meta)) == $nameLower) {
                    return true;
                }
            }
        }
        return false;
    }

    /*
    public function getAccountType() : string|null
    {
        $str = $this->getUserMeta('wp_capabilities');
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
        $str = $this->getUserMeta('wp_capabilities');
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
        return $this->setUserMeta('wp_capabilities', serialize($arr));
    }
    */
}
