<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('facilities', fn (Blueprint $t) => $t->softDeletes());
        Schema::create('facility_maintenance_periods', function (Blueprint $t) {
            $t->id(); $t->foreignId('facility_id')->constrained()->restrictOnDelete();
            $t->dateTime('starts_at'); $t->dateTime('ends_at'); $t->string('reason',500); $t->timestamps();
            $t->index(['facility_id','starts_at','ends_at'], 'facility_maintenance_overlap');
        });
    }
    public function down(): void {
        Schema::dropIfExists('facility_maintenance_periods');
        Schema::table('facilities', fn (Blueprint $t) => $t->dropSoftDeletes());
    }
};
