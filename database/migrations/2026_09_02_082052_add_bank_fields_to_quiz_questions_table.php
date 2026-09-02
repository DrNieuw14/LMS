<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('quiz_questions', function (Blueprint $table) {
            $table->foreignId('course_id')->nullable()->after('id')->constrained('courses')->cascadeOnDelete();
            $table->string('correct_answer')->nullable()->after('points'); // numerical questions
            $table->decimal('tolerance', 8, 2)->nullable()->after('correct_answer'); // numerical questions
            $table->json('accepted_answers')->nullable()->after('tolerance'); // fill-in-the-blank
        });

        // Bank questions are now owned by the course, not a single quiz —
        // backfill from the quiz they were originally authored in before
        // quiz_id is dropped in the next migration.
        DB::statement('
            UPDATE quiz_questions qq
            INNER JOIN quizzes q ON q.id = qq.quiz_id
            SET qq.course_id = q.course_id
        ');

        DB::statement('ALTER TABLE quiz_questions MODIFY course_id BIGINT UNSIGNED NOT NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quiz_questions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('course_id');
            $table->dropColumn(['correct_answer', 'tolerance', 'accepted_answers']);
        });
    }
};
