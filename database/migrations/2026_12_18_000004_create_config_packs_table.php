<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('config_packs', function (Blueprint $table) {
            $table->id();
            $table->string('pack_version', 60)->unique();
            $table->string('label', 120)->nullable();
            $table->longText('template');
            $table->longText('payload_b64');
            $table->string('token_scheme', 80)->nullable();
            $table->string('template_sha256', 64);
            $table->string('payload_sha256', 64);
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('config_packs');
    }
};
