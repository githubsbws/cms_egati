<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The home page banner gets a second image shown in the middle of the screen. The image it already has
 * (image_path) stays and is now the background, so the banner that is saved looks the same as before.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_banners', function (Blueprint $table) {
            $table->string('center_image_path')->nullable()->after('image_path');
        });
    }

    public function down(): void
    {
        Schema::table('event_banners', function (Blueprint $table) {
            $table->dropColumn('center_image_path');
        });
    }
};
