<?php

use App\Models\User;
use App\Notifications\RecruitmentNotification;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['notifiable_type', 'notifiable_id', 'read_at']);
        });

        // Keep the employer's existing decision history without counting it as new.
        DB::table('verification_decisions as decisions')
            ->join('job_vacancies as vacancies', 'vacancies.id', '=', 'decisions.job_vacancy_id')
            ->join('users', 'users.id', '=', 'vacancies.employer_id')
            ->where('users.role', User::ROLE_EMPLOYER)
            ->select('decisions.id', 'decisions.job_vacancy_id', 'decisions.decision', 'decisions.note',
                'decisions.decided_at', 'vacancies.employer_id', 'vacancies.position')
            ->chunkById(250, function ($decisions): void {
                DB::table('notifications')->insert($decisions->map(function ($row): array {
                    $notification = RecruitmentNotification::verification(
                        $row->position, (int) $row->job_vacancy_id, $row->decision, $row->note,
                    );

                    return [
                        'id' => (string) Str::uuid(),
                        'type' => RecruitmentNotification::class,
                        'notifiable_type' => User::class,
                        'notifiable_id' => $row->employer_id,
                        'data' => json_encode($notification->toArray($row), JSON_THROW_ON_ERROR),
                        'read_at' => $row->decided_at,
                        'created_at' => $row->decided_at,
                        'updated_at' => $row->decided_at,
                    ];
                })->all());
            }, 'decisions.id', 'id');
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
