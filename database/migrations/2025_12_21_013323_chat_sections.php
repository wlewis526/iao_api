<?php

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
        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('chat_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_id')->constrained();
            $table->foreignId('section_id')->constrained();
            $table->timestamp('created_at')->nullable();
            $table->softDeletes();
        });

        Schema::table('chatters', function (Blueprint $table) {
           $table->foreignId('section_id')->nullable()->after('firebase_token');
        });

        Schema::table('chat_participants', function (Blueprint $table) {
           $table->boolean('intentional')->default(false)->after('chatter_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chat_participants', function (Blueprint $table) {
            $table->dropColumn('intentional');
        });

        Schema::table('chatters', function (Blueprint $table) {
            $table->dropColumn('section_id');
        });

        Schema::dropIfExists('chat_sections');

        Schema::dropIfExists('sections');
    }
};
