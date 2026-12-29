<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('job_applications')) {
            return;
        }

        Schema::table('job_applications', function (Blueprint $table) {
            if (! Schema::hasColumn('job_applications', 'status_updated_at')) {
                $table->timestamp('status_updated_at')->nullable()->after('status');
            }

            if (! Schema::hasColumn('job_applications', 'internal_notes')) {
                $table->text('internal_notes')->nullable()->after('cover_letter');
            }

            if (! Schema::hasColumn('job_applications', 'candidate_note')) {
                $table->text('candidate_note')->nullable()->after('internal_notes');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('job_applications')) {
            return;
        }

        Schema::table('job_applications', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('job_applications', 'status_updated_at') ? 'status_updated_at' : null,
                Schema::hasColumn('job_applications', 'internal_notes') ? 'internal_notes' : null,
                Schema::hasColumn('job_applications', 'candidate_note') ? 'candidate_note' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
