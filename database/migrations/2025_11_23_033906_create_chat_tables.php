<?php

use App\Models\Chat;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('chats', function (Blueprint $table) {
           $table->id();
           $table->string('title')->nullable();
           $table->enum('chat_type', Chat::CHAT_TYPES)->nullable();
           $table->timestamp('created_at')->nullable();
           $table->softDeletes();
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_id')->references('id')->on('chats');
            $table->foreignId('user_id')->references('id')->on('users');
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

        Schema::create('chat_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_id')->references('id')->on('chats');
            $table->string('iao_member_id')->nullable();
            $table->bigInteger('user_id')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->softDeletes();
            $table->foreign('user_id')->references('id')->on('users');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('chat_members');
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chats');
    }
};
