<?php
namespace App\Models;

class WpUserMeta extends AbstractWpModel
{
    protected $table = "wp_usermeta";
    protected $primaryKey = "umeta_id";

    protected $fillable = [ 'user_id', 'meta_key', 'meta_value' ];


    public function user()
    {
        return $this->belongsTo(WpUser::class, 'user_id', 'ID');
    }
}
