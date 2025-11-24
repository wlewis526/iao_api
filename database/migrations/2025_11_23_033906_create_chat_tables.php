<?php

use App\Models\Chat;
use App\Models\Chatter;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    const CHAT_TYPES = ['public', 'private', 'group', 'referral', 'case'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('chatters', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('iao_member_id')->nullable();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('firebase_token')->nullable();
            foreach (self::CHAT_TYPES as $chatType) {
                $table->boolean("{$chatType}_notify")->default(false);
            }
            //whether to get Firebase push messages
            foreach (self::CHAT_TYPES as $chatType) {
                $table->boolean("fcm_notify_{$chatType}")->default(true);
            }
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('user_id')->references('id')->on('users');
        });

        Schema::create('chats', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->enum('chat_type', self::CHAT_TYPES)->nullable();
            $table->unsignedBigInteger('owner_chatter_id')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->softDeletes();
            $table->foreign('owner_chatter_id')->references('id')->on('chatters');
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_id')->references('id')->on('chats');
            $table->foreignId('chatter_id')->references('id')->on('chatters');
            $table->text('message')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->softDeletes();
        });

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            //$table->enum('message_type', ['chat', 'case'])->nullable();
            $table->foreignId('chat_message_id')->references('id')->on('chat_messages');
            $table->string('file_url')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('chat_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_id')->references('id')->on('chats')->onDelete('cascade');
            $table->foreignId('chatter_id')->references('id')->on('chatters')->onDelete('cascade');
            $table->timestamp('created_at')->nullable();
            $table->softDeletes();
        });

        //seed the one and (if everything works correctly) only public chat
        $chat = Chat::where('chat_type', 'public')->first();
        if ($chat == null) {
            $chat = new Chat();
            $chat->chat_type = "public";
            $chat->title = "Anonymous";
            $chat->saveOrFail();
        }

        /*  //Hoping we can ditch this feature. Doesn't currently seem to have any frontend.
            //May have to put this back if FE expects it to be there, will test.
        //and now the one and (hopefully) only anonymous user
        $anonEmail = Chatter::ANONYMOUS_CHATTER_EMAIL;
        $chatter = Chatter::where('email', $anonEmail)->first();
        if ($chatter == null) {
            $chatter = new Chatter();   //have to assign this way, these fields are not in fillable
            $chatter->email = $anonEmail;
            $chatter->name = 'Anonymous User';
            $chatter->saveOrFail();
        }
        */
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chat_participants');
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chats');
        Schema::dropIfExists('chatters');
    }
};
