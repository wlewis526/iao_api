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
            $table->unsignedInteger('sequence_order')->default(0)->after('message');
            $table->unsignedBigInteger('quoted_id')->nullable()->after('sequence_order');
            $table->string('quoted_name')->nullable()->after('quoted_id');
            $table->string('quoted_text')->nullable()->after('quoted_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropColumn('sequence_order');
            $table->dropColumn('quoted_id');
            $table->dropColumn('quoted_name');
            $table->dropColumn('quoted_text');
        });
    }
};
