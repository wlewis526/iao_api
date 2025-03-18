<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseSubject extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'category', 'name', 'code'
    ];
}
