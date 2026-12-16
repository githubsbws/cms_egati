<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The agency "name" is now its short name; the full name is a new optional column (empty for the agencies that exist).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('procurement_agencies', function (Blueprint $table) {
            $table->string('full_name')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('procurement_agencies', function (Blueprint $table) {
            $table->dropColumn('full_name');
        });
    }
};
