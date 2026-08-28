<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faculty_id')->constrained('users')->cascadeOnDelete();
            $table->string('code');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('term');
            $table->string('school_year');
            $table->string('syllabus_path')->nullable();
            $table->string('status')->default('draft');
            $table->timestamps();

            $table->unique(['faculty_id', 'code', 'term', 'school_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
