<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JobSeekerProfileDetail extends Model
{
    public const CAREER_COLUMNS = ['headline', 'residence', 'about', 'job_preferences'];

    public const PRONOUN_OPTIONS = ['she/her', 'he/him', 'they/them'];

    public const PHONE_TYPES = ['Ponsel', 'Rumah', 'Kantor'];

    private const ENTRY_COLUMNS = ['education', 'experience', 'skills', 'certifications', 'projects', 'languages', 'activities'];

    protected $fillable = [
        'user_id', ...self::ENTRY_COLUMNS,
        'cv_path', 'pronouns', 'residence_details', 'contact_details', ...self::CAREER_COLUMNS,
    ];

    protected $hidden = ['contact_details'];

    protected function casts(): array
    {
        return [
            ...array_fill_keys(self::ENTRY_COLUMNS, 'array'),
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

    public static function appendEntry(User $user, string $section, array $entry): self
    {
        return DB::transaction(function () use ($user, $section, $entry) {
            User::query()->lockForUpdate()->findOrFail($user->id);
            $detail = static::query()->firstOrNew(['user_id' => $user->id]);
            $items = $detail->{$section} ?? [];

            if (count($items) >= 30) {
                throw ValidationException::withMessages(['items' => 'Maksimal 30 entri per bagian.'])->errorBag($section);
            }

            $items[] = $entry;
            $detail->fill([$section => $items])->save();

            return $detail;
        }, 3);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
