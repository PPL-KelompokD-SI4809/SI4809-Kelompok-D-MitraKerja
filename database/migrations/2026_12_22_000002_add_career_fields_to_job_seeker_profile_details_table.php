<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_seeker_profile_details', function (Blueprint $table) {
            $table->string('headline', 120)->nullable();
            $table->string('residence', 100)->nullable();
            $table->text('about')->nullable();
            $table->json('job_preferences')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('job_seeker_profile_details', function (Blueprint $table) {
            $table->dropColumn(['headline', 'residence', 'about', 'job_preferences']);
        });
    }
};
