<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('facilities',function(Blueprint $t) {
            $t->string('archive_reason',500)->nullable();
            $t->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }
    public function down(): void {
        Schema::table('facilities',function(Blueprint $t) {
            $t->dropConstrainedForeignId('archived_by');
            $t->dropColumn('archive_reason');
        });
    }
};
