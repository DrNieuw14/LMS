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
        Schema::table('assignments', function (Blueprint $table) {
            // Which of the assessment taxonomy this is (assignment, exam,
            // practical, activity, project, discussion, ...) — everything
            // still uses the same submission/grading pipeline, this is
            // purely how it's labeled and filtered on the Assessments page.
            $table->string('type')->default('assignment')->after('course_module_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
