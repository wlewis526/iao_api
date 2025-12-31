<?php
namespace App\Models;

use App\Exceptions\ChatException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ChatSection extends Model
{
    use SoftDeletes;
    const UPDATED_AT = null;

    protected $fillable = [ 'chat_id', 'section_id', ];

    public function chat() : BelongsTo
    {
        return $this->belongsTo(Chat::class);
    }

    public function section() : BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    //can't call this firstOrNew() because that's already a thing, we don't like it because it bypasses model events
    public static function assignIfNotPresent($chat_id, $section_id) : ChatSection
    {
        $chatSection = ChatSection::withTrashed()->where('section_id', $section_id)
            ->where('chat_id', $chat_id)
            ->first();
        if ($chatSection == null) {
            $chatSection = new ChatSection([
                'chat_id' => $chat_id,
                'section_id' => $section_id,
            ]);
            $chatSection->saveOrFail();
        } else if ($chatSection->{$chatSection->getDeletedAtColumn()} != null) {
            $chatSection->restore();
        }
        return $chatSection;
    }
}
