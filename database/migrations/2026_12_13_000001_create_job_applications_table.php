<?php

use App\Enums\ApplicationStatus;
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
        if (! Schema::hasTable('job_applications')) {
            Schema::create('job_applications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('job_vacancy_id')
                    ->constrained('job_vacancies')
                    ->cascadeOnDelete();
                $table->foreignId('job_seeker_id')
                    ->constrained('users')
                    ->cascadeOnDelete();
                $table->string('status')
                    ->default(ApplicationStatus::SUBMITTED->value)
                    ->index();
                $table->text('cover_letter')->nullable();
                $table->timestamp('submitted_at');
                $table->timestamps();

                $table->unique(['job_vacancy_id', 'job_seeker_id'], 'job_applications_vacancy_seeker_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('job_applications');
    }
};
