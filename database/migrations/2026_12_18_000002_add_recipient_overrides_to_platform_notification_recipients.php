<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platform_notification_recipients')) {
            return;
        }

        Schema::table('platform_notification_recipients', function (Blueprint $table) {
            if (! Schema::hasColumn('platform_notification_recipients', 'title')) {
                $table->string('title')->nullable()->after('recipient_id');
            }
            if (! Schema::hasColumn('platform_notification_recipients', 'message')) {
                $table->text('message')->nullable()->after('title');
            }
            if (! Schema::hasColumn('platform_notification_recipients', 'url')) {
                $table->string('url', 2048)->nullable()->after('message');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('platform_notification_recipients')) {
            return;
        }

        Schema::table('platform_notification_recipients', function (Blueprint $table) {
            foreach (['url', 'message', 'title'] as $column) {
                if (Schema::hasColumn('platform_notification_recipients', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
