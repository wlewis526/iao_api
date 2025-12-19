<?php
namespace App\Models;

use App\Exceptions\ApiException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

abstract class AbstractWpModel extends Model
{
    protected $connection = "iao";
    protected $primaryKey = "ID";
    public $timestamps = false;

    protected $metaModel = null;
    protected $metaForeignKey = null;


    public function wpMetas()
    {
        if (empty($this->metaModel) || empty($this->metaForeignKey)) {
            throw new ApiException(
                "Cannot load wpMetas relation on a model without metaModel and metaForeignKey set.");
        }
        return $this->hasMany("App\\Models\\" . $this->metaModel, $this->metaForeignKey, $this->primaryKey);
    }

    public function getMeta($key, $default = null) : mixed
    {
        //don't load the whole relation if we don't have to.
        //Usually if this is already loaded it's restricted to the 20 or so keys the app cares about.
        if ($this->relationLoaded('wpMetas')) {
            $meta = $this->wpMetas->firstWhere('meta_key', $key);
        } else {
            $meta = $this->wpMetas()->where('meta_key', $key)->first();
        }
        return $meta ? $meta->meta_value : $default;
    }

    public function getBoolMeta($key, bool $default = false) : bool
    {
        //Log::info("getBoolMeta called - {$key}");
        if ($this->relationLoaded('wpMetas')) {
            $meta = $this->wpMetas->firstWhere('meta_key', $key);
            //Log::info("already loaded");
        } else {
            $metaQuery = $this->wpMetas()->where('meta_key', $key);
            /*
            $bindings = array_map(function($binding) {
                return "'{$binding}'";
            }, $metaQuery->getBindings());

            $sql = Str::replaceArray('?', $bindings, $metaQuery->toSql());
            Log::info($sql);

            $results = DB::connection('iao')->select($sql);
            Log::info("results of raw query...");
            Log::info(json_encode($results));
            */
            $meta = $metaQuery->first();
        }
        if ($meta == null) {
            //Log::info("meta was null");
            return $default;
        }
        $value = trim(strtolower($meta->meta_value));
        //Log::info("value : '{$value}'");
        if (empty($value)) {
            //Log::info("empty value");
            return false;
        }
        if (is_numeric($meta->meta_value)) {
            //Log::info("numeric, intval = " . intval($meta->meta_value));
            return intval($meta->meta_value) != 0;
        }
        if ($value == 'false' || $value == 'no') {
            //Log::info("string false or no");
            return false;
        }
        //Log::info("returning true");
        return true;
    }

    public function setMeta($key, $value) : WpUserMeta
    {
        if (!$this->exists()) {
            throw new ApiException("Cannot call setMeta() on a model that does not exist in the database.");
        }
        $meta = $this->wpMetas->firstWhere('meta_key', $key);
        if ($meta == null) {
            $meta = new ("App\\Models\\" . $this->metaModel);
            $meta->{$this->metaForeignKey} = $this->{$this->primaryKey};
            $meta->meta_key = $key;
            $this->wpMetas->add($meta);
        }
        $meta->meta_value = $value;
        return $meta;
    }
}
