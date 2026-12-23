<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * News approval: a post is a draft, then "pending" (sent for approval), then "published".
 * Adds who approved and when, the time it was sent, and the reason it was sent back,
 * and the main menu "approve news" (admin_menus id 16) that makes a group an approver.
 * Existing posts keep their status (draft / published).
 */
return new class extends Migration
{
    private const MENU_ID = 16;

    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->timestamp('submitted_at')->nullable()->after('published_at');
            $table->unsignedBigInteger('approved_by')->nullable()->after('submitted_at');
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->text('reject_reason')->nullable()->after('approved_at');
        });

        if (DB::table('admin_menus')->where('id', self::MENU_ID)->exists()) {
            return;
        }

        // The new menu goes right after the news menu (sort_order 9); the ones below move down by one
        DB::table('admin_menus')->where('sort_order', '>', 9)->increment('sort_order');
        DB::table('admin_menus')->insert([
            'id' => self::MENU_ID,
            'menu_name' => 'อนุมัติข่าว',
            'active' => 'y',
            'sort_order' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // The id was given by hand, so keep the id sequence ahead of it
        DB::statement("select setval(pg_get_serial_sequence('admin_menus', 'id'), (select max(id) from admin_menus)) where pg_get_serial_sequence('admin_menus', 'id') is not null");
    }

    public function down(): void
    {
        DB::table('permission')->where('admin_menu_id', self::MENU_ID)->delete();
        if (DB::table('admin_menus')->where('id', self::MENU_ID)->delete()) {
            DB::table('admin_menus')->where('sort_order', '>', 10)->decrement('sort_order');
        }

        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn(['submitted_at', 'approved_by', 'approved_at', 'reject_reason']);
        });
    }
};
