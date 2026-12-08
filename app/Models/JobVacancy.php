<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobVacancy extends Model
{
    protected $fillable = ['position', 'description', 'location', 'requirements', 'qualifications', 'required_skills', 'preferred_skills', 'languages', 'language_levels', 'experience_requirements', 'experience_field', 'experience_months', 'education_level', 'education_field', 'employment_type', 'work_arrangement'];

    protected function casts(): array
    {
        return ['required_skills' => 'array', 'preferred_skills' => 'array', 'languages' => 'array', 'language_levels' => 'array', 'experience_requirements' => 'array'];
    }
}
