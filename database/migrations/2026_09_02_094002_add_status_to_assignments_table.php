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
            // 'draft' and 'archived' are set explicitly by faculty; 'active'
            // is the default and everything else in the lifecycle (Scheduled/
            // Ongoing/Closed/Grading/Completed) is computed from dates and
            // submission state — see Assignment::lifecycleStatus().
            $table->string('status')->default('active')->after('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
