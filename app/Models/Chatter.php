<?php
namespace App\Models;

use App\Exceptions\ChatException;
use App\Services\WpUserRoleService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Chatter extends Model
{
    const ANONYMOUS_CHATTER_EMAIL = "anonymous@iaortho.org";

    use SoftDeletes;

    //for once fillable is actually used as intended!
    //Leave the commented stuff commented. See ChatterController@update().
    //When we need to update name, email, user_id, or iao_member_id, we do it explicitly
    protected $fillable = [
        //'name',
        //'email',
        //'user_id',
        //'firebase_token',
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
            Chat::class, 'chat_participants', 'chatter_id', 'chat_id')
            ->wherePivot('deleted_at', null)
            ->withPivot(['intentional']);
    }

    public function participants() : HasMany
    {
        return $this->hasMany(ChatParticipant::class, 'chatter_id');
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
            $chatTypes = $chatTypes[0];
        }
        if (empty($chatTypes)) {
            return collect();
        }
        return $this->chats()->whereIn('chat_type', $chatTypes)
            ->with(['owner', 'chatters', 'lastMessage', 'sections'])
            ->withCount('messages')
            ->get();
    }

    public static function firstOrNewFor(WpUser|null $wpUser) : Chatter|null
    {
        if ($wpUser == null) {
            return null;
        }
        $chatter = Chatter::where('iao_member_id', $wpUser->user_login)->first();
        if ($chatter == null) {
            $chatter = new Chatter();
            $chatter->iao_member_id = $wpUser->user_login;
            $chatter->email = $wpUser->user_email;
            $chatter->name = $wpUser->getFullName();
        }
        //even if we got an existing record, update chatter->user relation if none was set already
        if ($chatter->user_id < 1) {
            $appUser = User::where('wp_user_id', $wpUser->ID)->first();
            if ($appUser != null) {
                $chatter->user_id = $appUser->id;
            }
        }
        return $chatter;
    }

    public static function firstOrCreateFor(WpUser|null $wpUser) : Chatter|null
    {
        $chatter = self::firstOrNewFor($wpUser);
        if ($chatter == null) {
            return null;
        }
        $assignToPublicChat = !$chatter->exists;

        $chatter->saveOrFail();

        if ($assignToPublicChat) {
            DB::beginTransaction();
            try {
                foreach (Chat::where('chat_type', 'public')->get() as $publicChat) {
                    $participant = new ChatParticipant([
                        'chat_id' => $publicChat->id,
                        'chatter_id' => $chatter->id,
                        'intentional' => false,
                    ]);
                    $participant->saveOrFail();
                }
                DB::commit();
            } catch (\Exception $ex) {
                DB::rollBack();
                $chatter->forceDelete();
                throw $ex;
            }
        }
        //create section, assign section, and update chat access based on section
        $chatter->saveSectionByName($wpUser?->getMeta('section'));

        return $chatter;
    }

    public function isAnonymous() : bool
    {
        $memberId = $this->iao_member_id;
        return empty($memberId);
    }

    public function saveFirebaseToken(string|null $firebase_token) : Chatter
    {
        if (empty($firebase_token)) {
            $firebase_token = null;
        }
        //ok, finally, update the firebase token, the one thing we trust from the frontend
        $this->firebase_token = $firebase_token;

        $othersWithToken = $firebase_token == null
            ? collect()
            : Chatter::where('firebase_token', $firebase_token)->where('id', '<>', $this->id)->get();

        DB::beginTransaction();
        try {
            //set token to null for any other records that have the same token
            $othersWithToken->each(function (Chatter $other) {
                $other->firebase_token = null;
                $other->saveOrFail();
            });
            //create or update the requested chatter
            $this->saveOrFail();
            DB::commit();
        } catch (\Exception $ex) {
            DB::rollBack();
            throw $ex;
        }
        return $this;
    }

    public function saveSectionByName($newSectionName) : Chatter
    {
        DB::beginTransaction();

        try {
            $oldSection = $this->section;
            $newSection = Section::upsert($newSectionName);

            //if section changed, leave chats associated with the old section
            if ($oldSection?->id != $newSection?->id) {
                $oldSectionChatIds = $oldSection == null
                    ? collect()
                    : $oldSection->chatSections->pluck('chat_id')->values();

                $this->participants->whereIn('chat_id', $oldSectionChatIds)->each(function($chatParticipant) {
                    if (!$chatParticipant->unintentionalDelete() === false) {
                        throw new \Exception("Failed to delete Chat Participant.");
                    }
                });

                $this->section_id = $newSection?->id;
                $this->saveOrFail();
            }
            //join chats associated with the new section, if we're not already in them
            $wasLoaded = $this->relationLoaded('participants');
            $newSectionChatIds = $newSection == null
                ? collect()
                : $newSection->chatSections->pluck('chat_id')->values();
            foreach ($newSectionChatIds as $chat_id) {
                ChatParticipant::assignIfNotPresent($chat_id, $this->id, false);
            }
            if ($wasLoaded) {
                $this->load('participants');
            }

            DB::commit();
        } catch (\Exception $ex) {
            DB::rollBack();
            throw $ex;
        }
        return $this;
    }
}
