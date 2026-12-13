<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_vacancy_id')->constrained('job_vacancies')->cascadeOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('decision', 32);
            $table->text('note')->nullable();
            $table->timestamp('decided_at');

            $table->index(['job_vacancy_id', 'decided_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_decisions');
    }
};
