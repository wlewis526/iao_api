<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChatParticipant extends Model
{
    use SoftDeletes;
    const UPDATED_AT = null;

    protected $fillable = [ 'chat_id', 'chatter_id', ];

    public function chat() : BelongsTo
    {
        return $this->belongsTo(Chat::class);
    }

    public function chatter() : BelongsTo
    {
        return $this->belongsTo(Chatter::class);
    }
}
