<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * People of the board and the management team can be put in order again (up / down in the back office).
     * Each group is numbered 1..n in the order the people are listed today (the order they were added),
     * so nothing moves on the website until someone changes it.
     */
    public function up(): void
    {
        Schema::table('org_members', function (Blueprint $table) {
            $table->unsignedSmallInteger('sort_order')->default(0)->after('group_id');
        });

        $position = [];
        foreach (DB::table('org_members')->orderBy('id')->get(['id', 'group_id']) as $member) {
            $position[$member->group_id] = ($position[$member->group_id] ?? 0) + 1;
            DB::table('org_members')->where('id', $member->id)->update(['sort_order' => $position[$member->group_id]]);
        }

        Schema::table('org_members', function (Blueprint $table) {
            $table->dropIndex(['group_id']);
            $table->index(['group_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::table('org_members', function (Blueprint $table) {
            $table->dropIndex(['group_id', 'sort_order']);
            $table->dropColumn('sort_order');
            $table->index('group_id');
        });
    }
};
