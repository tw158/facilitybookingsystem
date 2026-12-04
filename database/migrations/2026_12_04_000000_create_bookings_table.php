<?php
// Author: Soo Bing Cheng (25WMR09861)

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Facility is owned by the Facility Management Module and referenced by its service ID.
            $table->unsignedBigInteger('facility_id')->index();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('purpose', 500);
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending')->index();
            $table->timestamps();
            $table->index(['facility_id', 'status', 'starts_at', 'ends_at'], 'booking_conflict_lookup');
        });
    }

    public function down(): void { Schema::dropIfExists('bookings'); }
};
