<?php
// Author: Soo Bing Cheng (25WMR09861)
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('facilities', function(Blueprint $table){$table->id();$table->string('name')->unique();$table->string('type');$table->unsignedSmallInteger('capacity');$table->string('location');$table->text('description')->nullable();$table->boolean('is_active')->default(true);$table->timestamps();});
  Schema::create('booking_notifications', function(Blueprint $table){$table->id();$table->foreignId('user_id')->constrained()->cascadeOnDelete();$table->foreignId('booking_id')->constrained()->cascadeOnDelete();$table->string('message',500);$table->timestamp('read_at')->nullable();$table->timestamps();});
 }
 public function down(): void {Schema::dropIfExists('booking_notifications');Schema::dropIfExists('facilities');}
};
