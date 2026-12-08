<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobVacancy extends Model
{
    protected $fillable = ['position', 'description', 'location', 'requirements', 'qualifications', 'required_skills', 'preferred_skills', 'languages', 'experience_months', 'education_level', 'education_field', 'employment_type', 'work_arrangement'];

    protected function casts(): array
    {
        return ['required_skills' => 'array', 'preferred_skills' => 'array', 'languages' => 'array'];
    }
}
