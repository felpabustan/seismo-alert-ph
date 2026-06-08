<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alert_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('earthquake_event_id')->constrained()->cascadeOnDelete();
            $table->jsonb('notified_numbers');
            $table->timestamp('sent_at');
            $table->string('status');
            $table->timestamps();

            $table->unique(['user_id', 'earthquake_event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alert_logs');
    }
};
