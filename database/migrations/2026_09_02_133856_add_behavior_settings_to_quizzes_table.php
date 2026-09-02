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
        Schema::table('quizzes', function (Blueprint $table) {
            $table->boolean('shuffle_choices')->default(false)->after('shuffle_questions');
            $table->boolean('one_question_per_page')->default(false)->after('shuffle_choices');
            $table->boolean('allow_backtracking')->default(true)->after('one_question_per_page');
            $table->boolean('show_results')->default(true)->after('allow_backtracking');
            $table->boolean('show_correct_answers')->default(true)->after('show_results');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn(['shuffle_choices', 'one_question_per_page', 'allow_backtracking', 'show_results', 'show_correct_answers']);
        });
    }
};
