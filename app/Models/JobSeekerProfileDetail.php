<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class JobSeekerProfileDetail extends Model
{
    public const CAREER_COLUMNS = ['headline', 'residence', 'about', 'job_preferences'];

    public const PRONOUN_OPTIONS = ['she/her', 'he/him', 'they/them'];

    public const PHONE_TYPES = ['Ponsel', 'Rumah', 'Kantor'];

    protected $fillable = [
        'user_id', 'education', 'experience', 'skills', 'certifications', 'projects', 'languages', 'activities',
        'cv_path', 'pronouns', 'residence_details', 'contact_details', ...self::CAREER_COLUMNS,
    ];

    protected $hidden = ['contact_details'];

    protected function casts(): array
    {
        return [
            'education' => 'array',
            'experience' => 'array',
            'skills' => 'array',
            'certifications' => 'array',
            'projects' => 'array',
            'languages' => 'array',
            'activities' => 'array',
            'job_preferences' => 'array',
            'residence_details' => 'array',
            'contact_details' => 'array',
        ];
    }

    public function residenceLabel(): ?string
    {
        $location = $this->residence_details;

        if (! $location) {
            return $this->residence;
        }

        return implode(', ', array_filter([
            $location['district'] ?? null,
            $location['city'] ?? null,
            $location['province'] ?? null,
            'Indonesia',
        ]));
    }

    public static function saveFor(User $user, array $attributes): self
    {
        return DB::transaction(function () use ($user, $attributes) {
            User::query()->lockForUpdate()->findOrFail($user->id);

            return static::query()->updateOrCreate(['user_id' => $user->id], $attributes);
        }, 3);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
