<?php
// Facility Management module owner: Tow Jia Wei (25WMR09870).
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('facilities', function (Blueprint $table) {
            $table->json('operating_days')->nullable();
            $table->time('opening_time')->nullable();
            $table->time('closing_time')->nullable();
            $table->unsignedSmallInteger('slot_minutes')->nullable();
            $table->text('amenities')->nullable();
            $table->text('booking_rules')->nullable();
        });
    }
    public function down(): void {
        Schema::table('facilities', fn (Blueprint $table) => $table->dropColumn([
            'operating_days','opening_time','closing_time','slot_minutes','amenities','booking_rules'
        ]));
    }
};
