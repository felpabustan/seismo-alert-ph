<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('earthquake_events', function (Blueprint $table) {
            $table->id();
            $table->string('usgs_id')->unique();
            $table->float('magnitude');
            $table->string('place');
            $table->float('depth_km');
            $table->double('latitude');
            $table->double('longitude');
            $table->timestamp('occurred_at');
            $table->jsonb('raw_data');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('earthquake_events');
    }
};
