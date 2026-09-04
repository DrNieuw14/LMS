<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rubric_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->string('title');
            $table->unsignedTinyInteger('weight');
            $table->unsignedInteger('sort_order')->default(0);
            $table->text('excellent_description')->nullable();
            $table->text('good_description')->nullable();
            $table->text('satisfactory_description')->nullable();
            $table->text('needs_improvement_description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rubric_criteria');
    }
};
