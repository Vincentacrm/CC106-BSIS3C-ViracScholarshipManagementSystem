<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
Schema::create('student_profiles', function (Blueprint $table) {
 $table->id();
 $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
 $table->string('first');
 $table->string('last');
 $table->string('phone', 1000)->nullable();
 $table->string('address', 1000)->nullable();
 $table->string('school', 1000)->nullable();
 $table->string('course', 1000)->nullable();
 $table->string('year', 1000)->nullable();
 $table->timestamps();
});
Schema::create('scholarship_programs', function (Blueprint $table) {
 $table->id();
 $table->string('name');
 $table->string('description', 1000)->nullable();
 $table->string('status');
 $table->timestamps();
});
Schema::create('applications', function (Blueprint $table) {
 $table->id();
 $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
 $table->foreignId('program_id')->constrained('scholarship_programs')->restrictOnDelete();
 $table->string('academic_year');
 $table->string('school');
 $table->string('course');
 $table->string('level');
 $table->string('remarks', 1000)->nullable();
 $table->string('status');
 $table->string('review_remarks', 1000)->nullable();
 $table->timestamps();
});
Schema::create('documents', function (Blueprint $table) {
 $table->id();
 $table->foreignId('application_id')->constrained('applications')->restrictOnDelete();
 $table->string('name');
 $table->string('path');
 $table->timestamps();
});
Schema::create('assessments', function (Blueprint $table) {
 $table->id();
 $table->foreignId('application_id')->constrained('applications')->restrictOnDelete();
 $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
 $table->text('findings');
 $table->string('recommendation');
 $table->string('remarks', 1000)->nullable();
 $table->timestamps();
});
Schema::create('beneficiaries', function (Blueprint $table) {
 $table->id();
 $table->foreignId('application_id')->unique()->constrained('applications')->restrictOnDelete();
 $table->string('status');
 $table->timestamps();
});
Schema::create('activity_logs', function (Blueprint $table) {
 $table->id();
 $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
 $table->string('action');
 $table->string('detail');
 $table->timestamps();
});
 }
 public function down(): void {
Schema::dropIfExists('activity_logs');
Schema::dropIfExists('beneficiaries');
Schema::dropIfExists('assessments');
Schema::dropIfExists('documents');
Schema::dropIfExists('applications');
Schema::dropIfExists('scholarship_programs');
Schema::dropIfExists('student_profiles');
 }
};