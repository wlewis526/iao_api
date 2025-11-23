<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attachment extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [ 'chat_message_id', 'file_url', ];

    public function message() : BelongsTo
    {
        return $this->belongsTo(ChatMessage::class);
    }
}
