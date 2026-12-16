<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Credit rating companies, managed in the back office (they were a fixed list in config/publications.php).
 * The documents keep the company name in publications.agency, so no document changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rating_agencies', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->boolean('is_international')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // The two companies of the old list, then any other name already used by a document
        $now = now();
        $order = 0;
        foreach (['S&P Global' => true, 'TRIS Rating' => false] as $name => $international) {
            DB::table('rating_agencies')->insert(['name' => $name, 'is_international' => $international, 'sort_order' => ++$order, 'created_at' => $now, 'updated_at' => $now]);
        }
        $used = DB::table('publications')->where('type', 'credit')->whereNotNull('agency')->distinct()->pluck('agency');
        foreach ($used as $name) {
            if (! DB::table('rating_agencies')->where('name', $name)->exists()) {
                DB::table('rating_agencies')->insert(['name' => $name, 'is_international' => true, 'sort_order' => ++$order, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rating_agencies');
    }
};
