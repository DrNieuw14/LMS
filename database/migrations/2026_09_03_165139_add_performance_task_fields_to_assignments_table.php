<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->string('estimated_time')->nullable()->after('allow_attachments');
            $table->boolean('allow_file_submission')->default(true)->after('estimated_time');
            $table->boolean('allow_url_submission')->default(false)->after('allow_file_submission');
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn(['estimated_time', 'allow_file_submission', 'allow_url_submission']);
        });
    }
};
