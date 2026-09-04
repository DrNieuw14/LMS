<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('program')->nullable()->after('title');
            $table->string('year_level')->nullable()->after('program');
            $table->string('section')->nullable()->after('year_level');
            $table->unsignedTinyInteger('units')->nullable()->after('section');
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['program', 'year_level', 'section', 'units']);
        });
    }
};
