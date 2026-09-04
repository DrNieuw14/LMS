<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rubric_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_submission_id')->constrained('assignment_submissions')->cascadeOnDelete();
            $table->foreignId('rubric_criterion_id')->constrained('rubric_criteria')->cascadeOnDelete();
            $table->unsignedTinyInteger('level_achieved');
            $table->timestamps();

            $table->unique(['assignment_submission_id', 'rubric_criterion_id'], 'rubric_grades_submission_criterion_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rubric_grades');
    }
};
