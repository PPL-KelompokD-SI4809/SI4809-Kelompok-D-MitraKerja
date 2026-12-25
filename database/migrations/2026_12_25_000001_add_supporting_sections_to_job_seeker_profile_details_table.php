<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_seeker_profile_details', function (Blueprint $table) {
            $table->json('certifications')->nullable();
            $table->json('projects')->nullable();
            $table->json('languages')->nullable();
            $table->json('activities')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('job_seeker_profile_details', function (Blueprint $table) {
            $table->dropColumn(['certifications', 'projects', 'languages', 'activities']);
        });
    }
};
