<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('facilities', function (Blueprint $table) {
            $table->unsignedSmallInteger('unit_count')->default(1);
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedSmallInteger('unit_number')->default(1);
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('unit_number');
        });
        Schema::table('facilities', function (Blueprint $table) {
            $table->dropColumn('unit_count');
        });
    }
};
