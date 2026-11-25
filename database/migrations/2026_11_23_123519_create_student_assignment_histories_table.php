<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_assignment_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('strand_id')->nullable()->constrained('strands')->restrictOnDelete();
            $table->string('strand_code')->nullable();
            $table->string('strand_name')->nullable();
            $table->string('school_year', 9)->nullable();
            $table->unsignedTinyInteger('grade_level')->nullable();
            $table->string('section', 80)->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at');
            $table->timestamps();
            $table->index('student_id');
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('enrollment_started_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('enrollment_started_at');
        });
        Schema::dropIfExists('student_assignment_histories');
    }
};
