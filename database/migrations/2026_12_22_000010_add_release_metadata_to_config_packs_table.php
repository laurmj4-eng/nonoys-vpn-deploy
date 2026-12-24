<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('config_packs', function (Blueprint $table) {
            $table->string('config_version', 20)->nullable();
            $table->string('country_code', 2)->nullable();
            $table->string('country_name', 60)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('config_packs', function (Blueprint $table) {
            $table->dropColumn(['config_version', 'country_code', 'country_name']);
        });
    }
};
