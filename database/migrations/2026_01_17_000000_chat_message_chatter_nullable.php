<?php

use App\Models\Chat;
use App\Models\Chatter;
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

        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropForeign('chat_messages_chatter_id_foreign');
            $table->unsignedBigInteger('chatter_id')->nullable()->change();
            $table->foreign('chatter_id')->references('id')->on('chatters');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropForeign('chat_messages_chatter_id_foreign');
            $table->unsignedBigInteger('chatter_id')->change();
            $table->foreign('chatter_id')->references('id')->on('chatters');
        });
    }
};
