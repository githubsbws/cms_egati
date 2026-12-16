<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row for every time a visitor opens a recruitment document on the website (after bots and repeats are left out).
     * The totals and the Excel report are counted from these rows. Deleting a document deletes its rows, so its count goes too.
     * No IP address or other personal data is kept, only the document and the time.
     */
    public function up(): void
    {
        Schema::create('career_document_downloads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('career_job_documents')->cascadeOnDelete();
            // Written by the model in the application time zone (UTC), like every other timestamp of the project
            $table->timestamp('created_at');

            $table->index(['document_id', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('career_document_downloads');
    }
};
