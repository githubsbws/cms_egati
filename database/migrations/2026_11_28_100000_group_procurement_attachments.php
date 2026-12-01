<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Document groups per record type (as in the website design):
     *   plan: plan | amendment | cancellation, price: price (one file), notice: focal | draft | announcement,
     *   winner_in / winner_out: general. A group can hold several files, the newest is shown first.
     */
    public function up(): void
    {
        Schema::table('procurement_attachments', function (Blueprint $table) {
            // File name as the editor uploaded it (the stored name is a hash)
            $table->string('original_name')->nullable()->after('external_url');
        });

        $renames = [
            'plan' => ['attachment' => 'plan'],
            'price' => ['attachment' => 'price'],
            'notice' => ['middle_price' => 'focal', 'draft_announcement' => 'draft', 'announcement' => 'announcement'],
            'winner_in' => ['attachment' => 'general'],
            'winner_out' => ['attachment' => 'general'],
        ];

        foreach ($renames as $type => $map) {
            foreach ($map as $from => $to) {
                DB::table('procurement_attachments')
                    ->whereIn('record_id', DB::table('procurement_records')->where('type', $type)->select('id'))
                    ->where('kind', $from)
                    ->update(['kind' => $to]);
            }
        }

        // The old plan "link" (change / cancellation document): a file name with "ยกเลิก" (cancel) is a cancellation, otherwise an amendment
        $cancel = "\u{0E22}\u{0E01}\u{0E40}\u{0E25}\u{0E34}\u{0E01}";
        DB::table('procurement_attachments')
            ->whereIn('record_id', DB::table('procurement_records')->where('type', 'plan')->select('id'))
            ->where('kind', 'link')
            ->orderBy('id')
            ->each(function (object $row) use ($cancel): void {
                $name = rawurldecode((string) ($row->file_path ?: $row->external_url));
                DB::table('procurement_attachments')->where('id', $row->id)->update(['kind' => str_contains($name, $cancel) ? 'cancellation' : 'amendment']);
            });
    }

    public function down(): void
    {
        Schema::table('procurement_attachments', function (Blueprint $table) {
            $table->dropColumn('original_name');
        });
    }
};
