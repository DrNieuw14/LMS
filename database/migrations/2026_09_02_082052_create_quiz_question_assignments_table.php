<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * This is the many-to-many link that makes quiz_questions a real,
     * course-level reusable bank: a bank question can now be attached to
     * more than one quiz, each attachment carrying its own position and an
     * optional points override so the same question can be worth different
     * points in different quizzes.
     */
    public function up(): void
    {
        Schema::create('quiz_question_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();
            $table->foreignId('quiz_question_id')->constrained('quiz_questions')->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->decimal('points_override', 8, 2)->nullable();
            $table->timestamps();

            $table->unique(['quiz_id', 'quiz_question_id']);
        });

        // Every existing question was implicitly "assigned" to the one quiz
        // it was created under — carry that forward as an explicit pivot
        // row before quiz_id/sort_order are dropped from quiz_questions.
        DB::statement('
            INSERT INTO quiz_question_assignments (quiz_id, quiz_question_id, sort_order, created_at, updated_at)
            SELECT quiz_id, id, sort_order, NOW(), NOW() FROM quiz_questions
        ');

        Schema::table('quiz_questions', function (Blueprint $table) {
            $table->dropForeign(['quiz_id']);
            $table->dropColumn(['quiz_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations. Not a full restore: once a bank question can
     * be attached to more than one quiz, "the quiz_id" it came from is no
     * longer well-defined, so this only drops the pivot table.
     */
    public function down(): void
    {
        Schema::dropIfExists('quiz_question_assignments');
    }
};
