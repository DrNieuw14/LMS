<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->boolean('require_initial_post')->default(false)->after('allow_late');
            $table->unsignedTinyInteger('min_replies')->default(0)->after('require_initial_post');
            $table->boolean('allow_attachments')->default(true)->after('min_replies');
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropColumn(['require_initial_post', 'min_replies', 'allow_attachments']);
        });
    }
};
