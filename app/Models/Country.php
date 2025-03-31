<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Country extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'common_name', 'formal_name', 'alpha2', 'alpha3', 'numeric'
    ];
}
