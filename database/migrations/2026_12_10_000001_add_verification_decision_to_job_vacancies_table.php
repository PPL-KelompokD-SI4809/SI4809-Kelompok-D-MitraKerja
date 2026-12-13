<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_vacancies', function (Blueprint $table) {
            $table->foreignId('verified_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->string('verification_decision')->nullable()->after('verified_by')->index();
            $table->timestamp('verified_at')->nullable()->after('verification_decision')->index();
            $table->timestamp('published_at')->nullable()->after('verified_at')->index();
        });
    }

    public function down(): void
    {
        Schema::table('job_vacancies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['verification_decision', 'verified_at', 'published_at']);
        });
    }
};
