<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The contact form and the back office inbox of its messages are gone, so the table that held the messages goes too.
 * It is dropped only when it has no row: a server that still holds messages (personal data someone may need to read or
 * export first) keeps the table until it is emptied by hand.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('contact_messages') && DB::table('contact_messages')->doesntExist()) {
            Schema::drop('contact_messages');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('contact_messages')) {
            return;
        }

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 200);
            $table->string('phone', 30)->nullable();
            $table->string('organization', 160)->nullable();
            $table->string('topic', 20);
            $table->text('message');
            $table->string('locale', 10)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('read_at');
            $table->index('created_at');
        });
    }
};
