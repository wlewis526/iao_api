<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;


class Upload extends Model
{
    const CHUNK_SIZE = 8 * 1024 * 1024; //8 MB at a time, chosen more or less arbitrarily
    const STATUSES = [
        1 => 'pending',
        2 => 'in_progress',
        3 => 'completed',
        4 => 'failed',
    ];

    public $fillable = [
        'file_name',
        'mime_type',
        'total_size',
    ];

    public static function statusNum($str)
    {
        return array_search($str, self::STATUSES) ?? 0;
    }

    public static function statusString($num)
    {
        return self::STATUSES[$num] ?? 'unknown';
    }

}
