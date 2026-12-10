<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('facilities', function (Blueprint $table): void {
            $table->string('booking_mode', 24)->default('exclusive')->after('sport_type');
        });
    }

    public function down(): void
    {
        Schema::table('facilities', fn (Blueprint $table) => $table->dropColumn('booking_mode'));
    }
};
