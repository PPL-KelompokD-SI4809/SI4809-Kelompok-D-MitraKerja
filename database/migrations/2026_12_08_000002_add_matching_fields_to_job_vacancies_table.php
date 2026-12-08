<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_vacancies', function (Blueprint $table) {
            $table->json('required_skills')->nullable();
            $table->json('preferred_skills')->nullable();
            $table->unsignedSmallInteger('experience_months')->nullable();
            $table->string('education_level')->nullable();
            $table->string('education_field')->nullable();
            $table->string('employment_type')->nullable();
            $table->string('work_arrangement')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('job_vacancies', function (Blueprint $table) {
            $table->dropColumn(['required_skills', 'preferred_skills', 'experience_months', 'education_level', 'education_field', 'employment_type', 'work_arrangement']);
        });
    }
};
