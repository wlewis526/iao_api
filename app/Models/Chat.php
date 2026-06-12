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
use Illuminate\Support\Facades\Log;

class Chat extends Model
{
    use SoftDeletes;
    const UPDATED_AT = null;

    const CHAT_TYPES = ['public', 'private', 'group', 'referral', 'case'];

    protected $fillable = [ 'title', 'chat_type', 'owner_chatter_id', 'is_anonymous', ];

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

    public function notificationBodyOnAdd() : string
    {
        $showOwnerName = $this->owner != null && !$this->is_anonymous;
        return match($this->chat_type) {
            'private' => 'New private chat from ' . ($showOwnerName ? $this->owner->name : "an anonymous user"),
            'referral' => 'A patient has been referred to you: ' . $this->title,
            'case' => 'You have been added to case ' . $this->title,
            'group' => 'You have been added to group ' . $this->title,
            default => "You have been added to " . $this->title,
        };
    }

    public function notificationBodyOnRemove() : string
    {
        $showOwnerName = $this->owner != null && !$this->is_anonymous;
        return match($this->chat_type) {
            'private' => 'Private chat with ' . ($showOwnerName ? $this->owner->name : "an anonymous user") . " has ended",
            'referral' => 'Referral canceled: ' . $this->title,
            'case' => 'You have been removed from case ' . $this->title,
            'group' => 'You have been removed from group ' . $this->title,
            default => "You have been removed from " . $this->title,
        };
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
            ->wherePivot('deleted_at', null)
            ->withPivot(['intentional']);
    }

    public function sections() : BelongsToMany
    {
        return $this->belongsToMany(
            Section::class, 'chat_sections', 'chat_id', 'section_id'
        )->wherePivot('deleted_at', null);
    }

    public function chatSections(): HasMany
    {
        return $this->hasMany(ChatSection::class, 'chat_id');
    }

    public function hasSpecialFirstMessage() : bool
    {
        return $this->chat_type == 'case' || $this->chat_type == 'referral';
    }

    public static function createChat($title, $chat_type, $owner_chatter_id, bool $is_anonymous = false) : Chat
    {
        $chat = new Chat();
        $chat->title = trim($title);
        $chat->chat_type = $chat_type;
        $chat->owner_chatter_id = $owner_chatter_id;
        $chat->is_anonymous = $is_anonymous;

        if (!$chat->save()) {
            throw new \Exception("Failed to create chat.", 500);
        }
        if ($owner_chatter_id > 0) {
            $participant = new ChatParticipant([
                'chat_id' => $chat->id,
                'chatter_id' => $owner_chatter_id,
                'intentional' => true,
            ]);
            if (!$participant->save()) {
                $chat->delete();
                throw new \Exception("Failed to assign chat user to newly created chat.", 500);
            }
        }
        return $chat;
    }

    public function saveSectionsByName($newSectionNames) : Chat
    {
        /*
        Log::info("called saveSectionsByName with newSectionNames...");
        Log::info(json_encode($newSectionNames));
        */

        DB::beginTransaction();
        try {
            //convert mixed arg into a Collection of Section models, and get current (old) Section models
            if (empty($newSectionNames)) {
                $newSectionNames = collect();
            } else if (is_string($newSectionNames)) {
                $newSectionNames = collect([$newSectionNames]);
            } else if (is_array($newSectionNames)) {
                $newSectionNames = collect($newSectionNames);
            }
            $newSectionNames = $newSectionNames->filter();
            /*
            Log::info("after sanitizing, newSectionNames = ...");
            Log::info(json_encode($newSectionNames));
            */

            $oldSections = $this->sections;
            $newSections = collect();
            foreach ($newSectionNames as $newSectionName) {
                $newSection = Section::upsert($newSectionName);
                if ($newSection != null) {
                    $newSections->add($newSection);
                }
            }
            //there's a collection union() method, but it works on strict equality, not ids
            $union = $oldSections->filter(function ($section) use ($newSections) {
                return $newSections->firstWhere('id', $section->id) != null;
            });

            //remove all chatters associated with removed sections
            $sectionsToRemove = $oldSections->filter(function ($section) use ($union) {
                return $union->firstWhere('id', $section->id) == null;
            });
            $chatterIdsToRemove = collect([0]);
            foreach ($sectionsToRemove as $sectionToRemove) {
                $chatterIdsToRemove = $chatterIdsToRemove->concat($sectionToRemove->chatters->pluck('id')->values());
            }
            $this->participants->whereIn('chat_id', $chatterIdsToRemove)->each(function ($chatParticipant) {
                if ($chatParticipant->chatter_id != $this->owner_chatter_id) { //never remove the chat owner
                    if ($chatParticipant->unintentionalDelete() === false) {
                        throw new \Exception("Failed to delete Chat Participant.");
                    }
                }
            });

            /*
            Log::info("sectionsToRemove = ...");
            Log::info(json_encode($sectionsToRemove));
            */


            //remove sections
            $sectionIdsToRemove = $sectionsToRemove->pluck('id')->values();
            $this->chatSections->filter(function ($chatSection) use ($sectionIdsToRemove) {
                    return $sectionIdsToRemove->contains($chatSection->section_id);
                })->values()->each(function ($chatSection) {
                    if (!$chatSection->delete()) {
                        throw new \Exception("Failed to remove section '" . ($chatSection?->name ?? "") . "'.");
                    }
                });

            //add all chatters associated with added sections
            $sectionsToAdd = $newSections->filter(function ($section) use ($union) {
                return $union->firstWhere('id', $section->id) == null;
            });

            /*
            Log::info("sectionsToAdd = ...");
            Log::info(json_encode($sectionsToAdd));
            */

            $chatterIdsToAdd = collect();
            foreach ($sectionsToAdd as $sectionToAdd) {
                $chatterIdsToAdd = $chatterIdsToAdd->concat($sectionToAdd->chatters->pluck('id')->values());
            }
            foreach ($chatterIdsToAdd as $chatter_id) {
                ChatParticipant::assignIfNotPresent($this->id, $chatter_id, false);
            }
            //add sections
            foreach ($sectionsToAdd as $sectionToAdd) {
                ChatSection::assignIfNotPresent($this->id, $sectionToAdd->id);
            }
            DB::commit();
        } catch (\Exception $ex) {
            DB::rollBack();
            throw $ex;
        }

        /*
        $this->load("sections");
        $this->load("chatSections");
        Log::info("sections count at end of saveSectionsByName : " . $this->chatSections->count() );
        */

        return $this;
    }
}
