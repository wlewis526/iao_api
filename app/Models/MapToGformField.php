<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MapToGformField extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'form_slug', 'field_slug', 'wp_gf_form_id', 'meta_key'
    ];
}
