<?php
namespace App\Models;

use App\Exceptions\ChatException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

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

    //used to get timestamp of last message
    public function lastMessage() : HasOne
    {
        return $this->hasOne(ChatMessage::class)
            ->orderByRaw('chat_messages.created_at DESC, chat_messages.id DESC');
    }

    //used to get the "Case Description" / Patient Email message for case and referral chats
    public function firstMessage() : HasOne
    {
        return $this->hasOne(ChatMessage::class)
            ->orderByRaw('chat_messages.created_at ASC, chat_messages.id ASC');
    }


    /*
    public function getLastMessage()
    {
        return $this->messages->max('id');
    }

    public function getFirstMessage()
    {
        return $this->messages->min('id');
    }
    */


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
            Chatter::class, 'chat_participants', 'chat_id', 'chatter_id')
            ->wherePivot('deleted_at', null);
    }

    public function hasSpecialFirstMessage() : bool
    {
        return $this->chat_type == 'case' || $this->chat_type == 'referral';
    }

    public static function createChat($title, $chat_type, $owner_chatter_id)
    {
        $chat = new Chat();
        $chat->title = trim($title);
        $chat->chat_type = $chat_type;
        $chat->owner_chatter_id = $owner_chatter_id;

        if (!$chat->save()) {
            throw new \Exception("Failed to create chat.", 500);
        }
        $participant = new ChatParticipant([
            'chat_id' => $chat->id,
            'chatter_id' => $owner_chatter_id,
        ]);
        if (!$participant->save()) {
            $chat->delete();
            throw new \Exception("Failed to assign chat user to newly created chat.", 500);
        }
        return $chat;
    }
}
