<?php
namespace App\Models;

use App\Exceptions\ApiException;
use Illuminate\Database\Eloquent\Model;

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
        $meta = $this->wpMetas->firstWhere('meta_key', $key);
        return $meta ? $meta->meta_value : $default;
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
