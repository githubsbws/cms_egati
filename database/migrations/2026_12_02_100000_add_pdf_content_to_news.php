<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            // text = the article is written in the editor; pdf = the article is a PDF shown on its page
            $table->string('content_type', 10)->default('text')->after('status');
        });

        Schema::table('post_translations', function (Blueprint $table) {
            $table->string('pdf_path')->nullable()->after('content');
        });
    }

    public function down(): void
    {
        Schema::table('post_translations', function (Blueprint $table) {
            $table->dropColumn('pdf_path');
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn('content_type');
        });
    }
};
