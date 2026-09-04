<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->boolean('shuffle_questions')->default(false)->after('grading_weight');
            $table->boolean('show_progress_bar')->default(true)->after('shuffle_questions');
            $table->text('thank_you_message')->nullable()->after('show_progress_bar');
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn(['shuffle_questions', 'show_progress_bar', 'thank_you_message']);
        });
    }
};
