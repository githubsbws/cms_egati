<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "Competitive" (แข่งขัน) becomes a method of its own. The commercial reference price page offers it and
 * "specific" only, so the price records that were filed under "selection" (คัดเลือก) move to it.
 * Records of the other types keep their method.
 */
return new class extends Migration
{
    private const COMPETITIVE = 'แข่งขัน';

    private const SELECTION = 'คัดเลือก';

    public function up(): void
    {
        $competitive = DB::table('procurement_methods')->where('name', self::COMPETITIVE)->value('id');

        if ($competitive === null) {
            $competitive = DB::table('procurement_methods')->insertGetId([
                'name' => self::COMPETITIVE,
                'name_en' => 'Competitive method',
                'sort_order' => (int) DB::table('procurement_methods')->max('sort_order') + 1,
                'is_active' => 'y',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $selection = DB::table('procurement_methods')->where('name', self::SELECTION)->value('id');

        if ($selection !== null) {
            DB::table('procurement_records')->where('type', 'price')->where('method_id', $selection)->update(['method_id' => $competitive]);
        }
    }

    public function down(): void
    {
        $competitive = DB::table('procurement_methods')->where('name', self::COMPETITIVE)->value('id');
        $selection = DB::table('procurement_methods')->where('name', self::SELECTION)->value('id');

        if ($competitive === null) {
            return;
        }

        if ($selection !== null) {
            DB::table('procurement_records')->where('type', 'price')->where('method_id', $competitive)->update(['method_id' => $selection]);
        }

        // The row goes only when no record uses it any more
        if (! DB::table('procurement_records')->where('method_id', $competitive)->exists()) {
            DB::table('procurement_methods')->where('id', $competitive)->delete();
        }
    }
};
