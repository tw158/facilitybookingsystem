<?php
// Facility Management module owner: Tow Jia Wei (25WMR09870).
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('facility_closures')) Schema::create('facility_closures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facility_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('unit_number')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->string('reason',500);
            $table->foreignId('closed_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('reopened_at')->nullable();
            $table->foreignId('reopened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::table('facility_closures', fn (Blueprint $table) =>
            $table->index(['facility_id','unit_number','starts_at','ends_at'],'facility_closure_lookup'));
    }
    public function down(): void { Schema::dropIfExists('facility_closures'); }
};
