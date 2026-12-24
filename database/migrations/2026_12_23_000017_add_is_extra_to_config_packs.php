<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ALLNET_PACK = 'allnetwork-xray-20261223-v1';

    /**
     * Mark the PH All Network Noload — Xray pack as an add-on ("extra") pack.
     *
     * The app serves the active pack as the primary/default config (All Sim
     * Free 1-10 v7) and includes every inactive is_extra pack in the signed
     * manifest's `extra_packs` array as its own selectable config row. This
     * keeps the existing All Sim Free config active while adding the separate
     * single-config PH All Network Noload pack to the list.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('config_packs', 'is_extra')) {
            Schema::table('config_packs', function (Blueprint $table) {
                $table->boolean('is_extra')->default(false);
            });
        }

        DB::table('config_packs')
            ->where('pack_version', self::ALLNET_PACK)
            ->update(['is_extra' => true]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('config_packs', 'is_extra')) {
            DB::table('config_packs')
                ->where('pack_version', self::ALLNET_PACK)
                ->update(['is_extra' => false]);

            Schema::table('config_packs', function (Blueprint $table) {
                $table->dropColumn('is_extra');
            });
        }
    }
};
