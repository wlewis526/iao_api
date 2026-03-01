<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChatMessage extends Model
{
    use SoftDeletes;
    const UPDATED_AT = null;

    protected $fillable = [
        'chat_id',
        'chatter_id',
        'message',
        'sequence_order',
        'quoted_id',
        'quoted_name',
        'quoted_text',
    ];

    public function chat() : BelongsTo
    {
        return $this->belongsTo(Chat::class);
    }

    public function chatter() : BelongsTo
    {
        return $this->belongsTo(Chatter::class);
    }

    public function attachments() : HasMany
    {
        return $this->hasMany(Attachment::class);
    }
}
