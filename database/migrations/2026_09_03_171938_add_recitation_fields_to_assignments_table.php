<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->string('recitation_type')->nullable()->after('allow_url_submission');
            $table->string('participation_focus')->nullable()->after('recitation_type');
            $table->decimal('grading_weight', 5, 2)->nullable()->after('participation_focus');
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn(['recitation_type', 'participation_focus', 'grading_weight']);
        });
    }
};
