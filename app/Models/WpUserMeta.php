<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WpUserMeta extends Model
{
    public $connection = "iao";
    public $table = "wp_usermeta";
    public $primaryKey = "umeta_id";

    public $timestamps = false;
    public $fillable = [ 'user_id', 'meta_key', 'meta_value' ];


    public function user()
    {
        return $this->belongsTo(WpUser::class, 'user_id');
    }
}
