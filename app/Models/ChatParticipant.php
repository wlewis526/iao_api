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

    protected $fillable = [ 'chat_id', 'chatter_id', 'intentional', ];

    public function chat() : BelongsTo
    {
        return $this->belongsTo(Chat::class);
    }

    public function chatter() : BelongsTo
    {
        return $this->belongsTo(Chatter::class);
    }

    public function intentionalDelete()
    {
        $this->{$this->getDeletedAtColumn()} = date("Y-m-d H:i:s");
        $this->intentional = true;
        return $this->save();
    }

    public function unintentionalDelete()
    {
        if ($this->intentional) {
            return null;
        }
        $this->{$this->getDeletedAtColumn()} = date("Y-m-d H:i:s");
        $this->intentional = false;
        return $this->save();
    }

    //can't call this firstOrNew() because that's already a thing, we don't like it because it bypasses model events
    public static function assignIfNotPresent($chat_id, $chatter_id, bool $intentional) : ChatParticipant|null
    {
        $participant = ChatParticipant::withTrashed()
            ->where('chatter_id', $chatter_id)
            ->where('chat_id', $chat_id)
            ->orderBy('id', 'desc')
            ->first();
        if ($participant == null) {
            $participant = new ChatParticipant([
                'chat_id' => $chat_id,
                'chatter_id' => $chatter_id,
                'intentional' => $intentional,
            ]);
            $participant->saveOrFail();
        } else {
            if ($participant->intentional && !$intentional) {
                $participant = null; //don't implicitly re-add an explicitly removed ChatParticipant
            } else {
                //restore participant if deleted
                $participant->{$participant->getDeletedAtColumn()} = null;

                if (!$participant->intentional && $intentional) {
                    //update participant's intentional state if explicitly added when previously implicitly added
                    $participant->intentional = true;
                }
                $participant->saveOrFail();
            }
        }
        return $participant;
    }
}
