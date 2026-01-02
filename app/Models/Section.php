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

class Section extends Model
{
    use SoftDeletes;

    public $fillable = ['name'];

    public function chats(): BelongsToMany
    {
        return $this->belongsToMany(
            Chat::class, 'chat_sections', 'section_id', 'chat_id')
            ->wherePivot('deleted_at', null);
    }

    public function chatSections(): HasMany
    {
        return $this->hasMany(ChatSection::class, 'section_id');
    }

    public function chatters() : HasMany
    {
        return $this->hasMany(Chatter::class, 'section_id');
    }

    public static function upsert($name) : Section|null
    {
        $name = self::sanitizeName($name);
        if (empty($name)) {
            return null;
        }
        $section = Section::withTrashed()->where('name', 'like', $name)->first();
        if ($section == null) {
            $section = new Section();
            $section->name = $name;
            $section->saveOrFail();
        } else if ($section->{$section->getDeletedAtColumn()} != null) {
            $section->restore();
        }
        return $section;
    }

    public static function sanitizeName(string|null $name) : string
    {
        return trim(str_replace(',', ' ', $name ?? ''));
    }
}
