<?php
namespace App\Models;

use App\Exceptions\ChatException;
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

    //can't call this firstOrNew() because that's already a thing, we don't like it because it bypasses model events
    public static function assignIfNotPresent($chat_id, $chatter_id) : ChatParticipant
    {
        $participant = ChatParticipant::where('chatter_id', $chatter_id)
            ->where('chat_id', $chat_id)
            ->first();
        if ($participant == null) {
            $participant = new ChatParticipant([
                'chat_id' => $chat_id,
                'chatter_id' => $chatter_id,
            ]);
            $participant->saveOrFail();
        }
        return $participant;
    }
}
