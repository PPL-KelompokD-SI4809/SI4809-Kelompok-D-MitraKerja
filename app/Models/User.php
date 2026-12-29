<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use App\Notifications\RecruitmentNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_JOB_SEEKER = UserRole::JOB_SEEKER->value;

    public const ROLE_EMPLOYER = UserRole::EMPLOYER->value;

    public const ROLE_ADMIN = 'admin';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'profile_photo_path',
        'profile_banner_path',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** Create an account from validated registration attributes. */
    public static function register(array $attributes): self
    {
        return static::query()->create($attributes);
    }

    /** Apply validated profile attributes to this account. */
    public function updateProfile(array $attributes): bool
    {
        return $this->update($attributes);
    }

    /**
     * Get the backing UserRole enum instance, if valid.
     */
    public function roleEnum(): ?UserRole
    {
        return is_string($this->role) ? UserRole::tryFrom($this->role) : null;
    }

    /**
     * Check if the user is a job seeker.
     */
    public function isJobSeeker(): bool
    {
        return $this->role === UserRole::JOB_SEEKER->value;
    }

    /**
     * Check if the user is an employer.
     */
    public function isEmployer(): bool
    {
        return $this->role === UserRole::EMPLOYER->value;
    }

    /**
     * Check if the user is an admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function companyProfile(): HasOne
    {
        return $this->hasOne(CompanyProfile::class);
    }

    public function jobSeekerProfileDetail(): HasOne
    {
        return $this->hasOne(JobSeekerProfileDetail::class);
    }

    public function jobApplications(): HasMany
    {
        return $this->hasMany(JobApplication::class, 'job_seeker_id');
    }

    public function unseenInboxNotifications(): MorphMany
    {
        return $this->unreadNotifications()
            ->where('type', RecruitmentNotification::class)
            ->whereNull('inbox_seen_at');
    }

    public function unseenApplicationStageUpdates(): MorphMany
    {
        return $this->notifications()
            ->where('type', RecruitmentNotification::class)
            ->where('data->title', RecruitmentNotification::STAGE_UPDATED_TITLE)
            ->whereNull('applications_seen_at');
    }
}
