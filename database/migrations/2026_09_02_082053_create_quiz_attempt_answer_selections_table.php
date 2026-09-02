<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('quiz_attempt_answer_selections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_attempt_answer_id')->constrained('quiz_attempt_answers')->cascadeOnDelete();
            $table->foreignId('quiz_question_option_id')->constrained('quiz_question_options')->cascadeOnDelete();
            $table->string('response_text')->nullable(); // matching: the text the student paired with this option
            $table->boolean('is_correct')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quiz_attempt_answer_selections');
    }
};
