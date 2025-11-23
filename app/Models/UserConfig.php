<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserConfig extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'private_notify',
        'group_notify',
        'public_notify',
        'referral_notify',
        'case_notify',
        'fcm_notify_private',
        'fcm_notify_group',
        'fcm_notify_public',
        'fcm_notify_referral',
        'fcm_notify_case',
    ];

    public function user() : BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
