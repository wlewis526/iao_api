<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Chat extends Model
{
    use SoftDeletes;
    const UPDATED_AT = null;

    const CHAT_TYPES = ['public', 'private', 'group', 'referral', 'case'];

    protected $fillable = [ 'title', 'chat_type', ];

    public function messages() : HasMany
    {
        return $this->hasMany(ChatMessage::class)
            ->orderByRaw('chat_messages.created_at ASC, chat_messages.id ASC');
    }

    public function members() : HasMany
    {
        return $this->hasMany(ChatMember::class);
    }

    public function users() : BelongsToMany
    {
        return $this->belongsToMany(User::class, 'chat_members', 'chat_id', 'user_id', )
            ->withPivot(['iao_member_id', 'deleted_at',]);
    }
}
