<?php
namespace App\Models;

class WpPostMeta extends AbstractWpModel
{
    protected $table = "wp_postmeta";
    protected $primaryKey = "meta_id";

    protected $fillable = [ 'post_id', 'meta_key', 'meta_value' ];


    public function post()
    {
        return $this->belongsTo(WpPost::class, 'post_id', 'ID');
    }
}
