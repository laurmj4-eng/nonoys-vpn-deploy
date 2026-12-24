<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->unsignedBigInteger('access_remaining_seconds')->nullable()->after('access_days');
            $table->timestamp('access_counted_at')->nullable()->after('access_remaining_seconds');
        });

        $now = Carbon::now();
        DB::table('devices')->orderBy('id')->chunkById(100, function ($devices) use ($now) {
            foreach ($devices as $device) {
                if ($device->access_unlimited) {
                    $remaining = null;
                    $countedAt = null;
                } elseif ($device->access_expires_at !== null) {
                    $expires = Carbon::parse((string) $device->access_expires_at);
                    $remaining = max(0, $expires->getTimestamp() - $now->getTimestamp());
                    $sessionActive = $device->status === 'connected'
                        && $device->session_expires_at !== null
                        && Carbon::parse((string) $device->session_expires_at)->isFuture();
                    $countedAt = ($sessionActive && $remaining > 0) ? $now : null;
                } else {
                    $remaining = 0;
                    $countedAt = null;
                }

                DB::table('devices')->where('id', $device->id)->update([
                    'access_remaining_seconds' => $remaining,
                    'access_counted_at' => $countedAt,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn(['access_remaining_seconds', 'access_counted_at']);
        });
    }
};
