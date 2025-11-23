<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Chatter extends Model
{
    use SoftDeletes;

    //for once fillable is actually used as intended!
    //Leave the commented stuff commented. See ChatterController@update().
    //When we need to update name, email, user_id, or iao_member_id, we do it explicitly
    protected $fillable = [
        //'name',
        //'email',
        //'user_id',
        'firebase_token',
        //'iao_member_id',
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

    public function chats() : BelongsToMany
    {
        return $this->belongsToMany(
            Chat::class, 'chat_participants', 'chatter_id', 'chat_id');
    }

    public function messages() : HasMany
    {
        return $this->hasMany(ChatMessage::class)
            ->orderByRaw('chat_messages.created_at ASC, chat_messages.id ASC');
    }

    public function user() : BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /*
     * This pattern is repeated over and over in the old server. Just pass this into ChatResource::collection
     */
    public function getChatsByType(string... $chatTypes)
    {
        if (is_array($chatTypes[0])) {
            $types = $chatTypes[0];
        }
        return $this->chats()->whereIn('chat_type', $this->chatTypes)
            ->with(['owner', 'chatters', 'lastMessage'])
            ->withCount('messages')
            ->get();
    }
}
