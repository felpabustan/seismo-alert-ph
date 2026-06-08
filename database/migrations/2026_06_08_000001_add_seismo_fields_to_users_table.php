<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone_number')->nullable()->after('email');
            $table->double('latitude')->nullable()->after('phone_number');
            $table->double('longitude')->nullable()->after('latitude');
            $table->string('address')->nullable()->after('longitude');
            $table->integer('alert_radius_km')->default(100)->after('address');
            $table->boolean('is_admin')->default(false)->after('alert_radius_km');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone_number',
                'latitude',
                'longitude',
                'address',
                'alert_radius_km',
                'is_admin',
            ]);
        });
    }
};
