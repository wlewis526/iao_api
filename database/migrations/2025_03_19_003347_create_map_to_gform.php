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
        Schema::create('map_to_gform_fields', function (BluePrint $table) {
            $table->id();
            $table->string("form_slug")->nullable();
            $table->string('field_slug')->comment("For IAO API only - has no meaning in WordPress.");
            $table->mediumInteger('wp_gf_form_id')->unsigned()->nullable();
            $table->string("meta_key")->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('map_to_gform_fields');
    }
};
