<?php

use App\Models\ConfigPack;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ALLSIM_PACK = 'allsim-xray-1-10-20261223-v7';

    private const ALLNET_PACK = 'allnetwork-xray-20261223-v1';

    /**
     * Correction to 2026_12_23_000015: the PH All Network Noload — Xray pack
     * is its own separate single-config pack, not a replacement for the
     * device-verified All Sim Free 1-10 v7 config. Restore v7 as the active
     * pack and keep the All Network pack stored (inactive) on the delivery
     * rail, so it can be activated from the admin Config packs page without
     * removing the All Sim Free config. Installed apps on the All Network
     * pack hot-swap back to v7 on their next update check.
     */
    public function up(): void
    {
        $allsim = ConfigPack::where('pack_version', self::ALLSIM_PACK)->first();
        if (! $allsim) {
            return;
        }

        DB::transaction(function () use ($allsim) {
            ConfigPack::query()->update(['is_active' => false]);
            $allsim->is_active = true;
            $allsim->save();
        });
    }

    public function down(): void
    {
        $allnet = ConfigPack::where('pack_version', self::ALLNET_PACK)->first();
        if (! $allnet) {
            return;
        }

        DB::transaction(function () use ($allnet) {
            ConfigPack::query()->update(['is_active' => false]);
            $allnet->is_active = true;
            $allnet->save();
        });
    }
};
