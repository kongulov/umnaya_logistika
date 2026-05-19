<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('batch_id');
            $table->string('subscriber_id');
            $table->string('channel', 16);
            $table->text('message');
            $table->string('priority', 32);
            $table->string('status', 32);
            $table->string('idempotency_key', 128);
            $table->unsignedSmallInteger('attempt_count')->default(0);
            $table->text('failure_reason')->nullable();
            $table->timestamp('queued_at');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('discarded_at')->nullable();
            $table->timestamps();

            $table->unique(['idempotency_key', 'subscriber_id']);
            $table->index(['subscriber_id', 'created_at']);
            $table->index('batch_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
