<?php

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
        Schema::create('user_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->references('id')->on('users')->onDelete('cascade');
            //whether to get PHONE notifications
            foreach (self::CHAT_TYPES as $chatType) {
                $table->boolean("{$chatType}_notify")->default(false);
            }
            //whether to get Firebase push messages
            foreach (self::CHAT_TYPES as $chatType) {
                $table->boolean("fcm_notify_{$chatType}")->default(true);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_configs');
    }
};
