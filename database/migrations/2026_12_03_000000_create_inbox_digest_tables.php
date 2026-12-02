<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Ruvelo\Inbox\Models\Digest;
use Ruvelo\Inbox\Models\DigestSubscription;

return new class extends Migration
{
    public function up(): void
    {
        // Who wants a digest, how often, and when the last one went out.
        Schema::create(DigestSubscription::tableName(), function (Blueprint $table) {
            $table->id();
            $table->string('notifiable_type');
            $table->string('notifiable_id', 36);
            $table->string('frequency', 16);
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamps();

            $table->unique(['notifiable_type', 'notifiable_id'], DigestSubscription::tableName().'_unique');
            $table->index(['frequency', 'last_sent_at'], DigestSubscription::tableName().'_due');
        });

        // One row per digest sent, with the notifications it listed.
        Schema::create(Digest::tableName(), function (Blueprint $table) {
            $table->id();
            $table->string('notifiable_type');
            $table->string('notifiable_id', 36);
            $table->string('frequency', 16);
            $table->unsignedInteger('notifications_count');
            $table->text('notification_ids');
            $table->timestamp('period_start')->nullable();
            $table->timestamp('sent_at');
            $table->timestamps();

            $table->index(['notifiable_type', 'notifiable_id', 'sent_at'], Digest::tableName().'_notifiable');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Digest::tableName());
        Schema::dropIfExists(DigestSubscription::tableName());
    }
};
