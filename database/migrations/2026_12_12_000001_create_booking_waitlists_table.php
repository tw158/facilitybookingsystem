<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('booking_waitlists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('unit_number');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->enum('status', ['waiting', 'notified', 'cancelled'])->default('waiting')->index();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'facility_id', 'unit_number', 'starts_at', 'ends_at'], 'waitlist_student_slot_unique');
            $table->index(['facility_id', 'unit_number', 'starts_at', 'ends_at', 'status'], 'waitlist_slot_queue_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_waitlists');
    }
};
