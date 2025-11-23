<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Chat extends Model
{
    use SoftDeletes;
    const UPDATED_AT = null;

    const CHAT_TYPES = ['public', 'private', 'group', 'referral', 'case'];

    protected $fillable = [ 'title', 'chat_type', 'owner_chatter_id', ];

    public function owner() : BelongsTo
    {
        return $this->belongsTo(Chatter::class, 'owner_chatter_id');
    }

    public function messages() : HasMany
    {
        return $this->hasMany(ChatMessage::class)
            ->orderByRaw('chat_messages.created_at ASC, chat_messages.id ASC');
    }

    public function lastMessage() : HasOne
    {
        return $this->hasOne(ChatMessage::class)
            ->orderByRaw('chat_messages.created_at DESC, chat_messages.id DESC ');
    }

    /*
     * This is the pivot table. Use chatters() instead unless you're trying to do save data in a non-Laravel-cult way.
     */
    public function participants() : HasMany
    {
        return $this->hasMany(ChatParticipant::class);
    }

    public function chatters() : BelongsToMany
    {
        return $this->belongsToMany(
            Chatter::class, 'chat_participants', 'chat_id', 'chatter_id');
    }
}
