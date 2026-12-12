<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('booking_waitlists', function (Blueprint $table): void {
            $table->foreignId('promoted_booking_id')->nullable()->after('notified_at')
                ->constrained('bookings')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('booking_waitlists', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('promoted_booking_id');
        });
    }
};
