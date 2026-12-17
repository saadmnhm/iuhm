<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platform_notifications')) {
            Schema::create('platform_notifications', function (Blueprint $table) {
                $table->id();
                $table->string('event_key', 80)->index();
                $table->string('title');
                $table->text('message');
                $table->string('url', 2048)->nullable();
                $table->string('icon', 64)->nullable();
                $table->string('level', 20)->default('info');
                $table->string('subject_type')->nullable();
                $table->unsignedBigInteger('subject_id')->nullable();
                $table->json('data')->nullable();
                $table->string('dedupe_key', 191)->unique();
                $table->timestamps();

                $table->index(['subject_type', 'subject_id'], 'pn_subject_idx');
            });
        }

        if (! Schema::hasTable('platform_notification_recipients')) {
            Schema::create('platform_notification_recipients', function (Blueprint $table) {
                $table->id();
                $table->foreignId('platform_notification_id');
                $table->foreign('platform_notification_id', 'pn_recipients_notification_fk')
                    ->references('id')->on('platform_notifications')
                    ->cascadeOnDelete();
                // "user" for admin users, "candidat" for beneficiaries.
                $table->string('recipient_type', 20);
                $table->unsignedBigInteger('recipient_id');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->unique(
                    ['platform_notification_id', 'recipient_type', 'recipient_id'],
                    'pn_recipients_unique'
                );
                $table->index(['recipient_type', 'recipient_id', 'read_at'], 'pn_recipients_lookup');
            });
        }

        if (! Schema::hasTable('platform_notification_deliveries')) {
            Schema::create('platform_notification_deliveries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('platform_notification_id');
                $table->foreign('platform_notification_id', 'pn_deliveries_notification_fk')
                    ->references('id')->on('platform_notifications')
                    ->cascadeOnDelete();
                $table->string('channel', 20); // in_app, mail, whatsapp
                $table->string('recipient_type', 20)->nullable(); // user, candidat, email
                $table->unsignedBigInteger('recipient_id')->nullable();
                $table->string('recipient');
                $table->string('status', 20)->default('pending'); // pending, sent, failed, skipped
                $table->text('error')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();

                $table->unique(
                    ['platform_notification_id', 'channel', 'recipient'],
                    'pn_deliveries_unique'
                );
                $table->index(['status', 'channel']);
            });
        }

        if (! Schema::hasTable('notification_preferences')) {
            Schema::create('notification_preferences', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id');
                $table->foreign('user_id', 'notification_preferences_user_fk')
                    ->references('id')->on('users')
                    ->cascadeOnDelete();
                $table->string('event_key', 80);
                $table->boolean('in_app')->default(true);
                $table->boolean('mail')->default(true);
                $table->boolean('whatsapp')->default(false);
                $table->timestamps();

                $table->unique(['user_id', 'event_key'], 'notification_preferences_unique');
            });
        }

        if (! Schema::hasTable('notification_emails')) {
            Schema::create('notification_emails', function (Blueprint $table) {
                $table->id();
                $table->string('email')->unique();
                $table->string('label')->nullable();
                $table->boolean('is_active')->default(true);
                $table->json('events')->nullable(); // null = all events
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_emails');
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('platform_notification_deliveries');
        Schema::dropIfExists('platform_notification_recipients');
        Schema::dropIfExists('platform_notifications');
    }
};
