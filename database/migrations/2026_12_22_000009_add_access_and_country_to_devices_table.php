<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->boolean('access_unlimited')->default(false);
            $table->unsignedInteger('access_days')->nullable();
            $table->timestamp('access_started_at')->nullable();
            $table->timestamp('access_expires_at')->nullable()->index();
            $table->string('country_code', 2)->nullable();
            $table->string('country_name', 60)->nullable();
        });

        DB::table('devices')->update(['access_unlimited' => true]);
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn([
                'access_unlimited',
                'access_days',
                'access_started_at',
                'access_expires_at',
                'country_code',
                'country_name',
            ]);
        });
    }
};
