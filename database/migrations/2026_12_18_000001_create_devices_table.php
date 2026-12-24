<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('device_id', 64)->unique();
            $table->string('device_name', 120)->nullable();
            $table->string('manufacturer', 80)->nullable();
            $table->string('model', 80)->nullable();
            $table->string('android_release', 32)->nullable();
            $table->string('android_sdk', 16)->nullable();
            $table->integer('app_version_code')->default(0);
            $table->string('app_version_name', 60)->nullable();
            $table->string('pack_version', 60)->nullable();
            $table->string('status', 20)->default('disconnected')->index();
            $table->timestamp('session_started_at')->nullable();
            $table->timestamp('session_expires_at')->nullable()->index();
            $table->timestamp('last_seen_at')->nullable()->index();
            $table->string('last_ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
