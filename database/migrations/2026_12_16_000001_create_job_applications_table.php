<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_vacancy_id')->constrained('job_vacancies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status')->default('submitted');
            $table->timestamp('status_updated_at')->nullable();
            $table->text('internal_notes')->nullable();
            $table->text('candidate_note')->nullable();
            $table->timestamps();

            $table->unique(['job_vacancy_id', 'user_id']);
            $table->index(['user_id', 'status_updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_applications');
    }
};
