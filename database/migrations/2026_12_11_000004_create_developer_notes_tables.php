<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Developer notes: short release notes about new app features, published by
 * developers to administrators. Reads are tracked per user so a red-dot
 * notification can be shown until the note has been opened.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('developer_notes')) {
            Schema::create('developer_notes', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('version', 60)->nullable();
                $table->string('category', 40)->default('feature');
                $table->text('body');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();

                $table->index('published_at');
                $table->index('created_by');
            });
        }

        if (! Schema::hasTable('developer_note_reads')) {
            Schema::create('developer_note_reads', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('developer_note_id');
                $table->unsignedBigInteger('user_id');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->unique(['developer_note_id', 'user_id']);
                $table->index('user_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('developer_note_reads');
        Schema::dropIfExists('developer_notes');
    }
};
