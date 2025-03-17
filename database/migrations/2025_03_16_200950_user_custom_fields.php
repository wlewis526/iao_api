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
        Schema::table('users', function (Blueprint $table) {
            $table->string('wp_user_login', 60)->nullable()->after('name');
            $table->unsignedBigInteger('wp_user_id')->nullable()->after('wp_user_login');
            $table->string('user_hash')->nullable()->after('remember_token');
            $table->string('device_id')->nullable()->after('user_hash');
            //$table->tinyInteger('has_set_password')->default(0)->after('password');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('wp_user_login');
            $table->dropColumn('wp_user_id');
            $table->dropColumn('user_hash');
            $table->dropColumn('device_id');
            //$table->dropColumn('has_set_password');
        });
    }
};
