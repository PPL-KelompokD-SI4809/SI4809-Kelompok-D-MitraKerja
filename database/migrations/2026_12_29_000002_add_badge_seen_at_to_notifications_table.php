<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->timestamp('inbox_seen_at')->nullable();
            $table->timestamp('applications_seen_at')->nullable();
        });

        DB::table('notifications')->whereNotNull('read_at')->update([
            'inbox_seen_at' => DB::raw('read_at'),
            'applications_seen_at' => DB::raw('read_at'),
        ]);
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropColumn(['inbox_seen_at', 'applications_seen_at']);
        });
    }
};
