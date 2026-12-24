<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('config_packs', function (Blueprint $table) {
            $table->longText('xray_config')->nullable();
            $table->string('xray_sha256', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('config_packs', function (Blueprint $table) {
            $table->dropColumn(['xray_config', 'xray_sha256']);
        });
    }
};
