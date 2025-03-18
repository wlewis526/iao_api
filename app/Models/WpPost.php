<?php

namespace App\Models;
class WpPost extends AbstractWpModel
{
    protected $metaModel = "WpPostMeta";
    protected $metaForeignKey = "post_id";

    public function scopePublished($query)
    {
        return $query->where('post_status', 'publish');
    }
}
