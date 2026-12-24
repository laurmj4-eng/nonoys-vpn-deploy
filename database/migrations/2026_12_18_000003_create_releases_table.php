<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('releases', function (Blueprint $table) {
            $table->id();
            $table->integer('version_code')->unique();
            $table->string('version_name', 60);
            $table->string('apk_url', 500)->nullable();
            $table->string('apk_sha256', 64)->nullable();
            $table->unsignedBigInteger('apk_size')->default(0);
            $table->text('changelog')->nullable();
            $table->boolean('mandatory')->default(false);
            $table->boolean('is_active')->default(false)->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('releases');
    }
};
