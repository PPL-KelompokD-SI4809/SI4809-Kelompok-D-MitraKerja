<?php

namespace App\Services;

use App\Models\JobSeekerProfileDetail;
use App\Models\JobVacancy;
use Illuminate\Support\Str;

final class VacancyMatcher
{
    private const DEGREE_PREFIX = '~^(?:SMA/SMK|SMA|SMK|Diploma(?: (?:I{1,3}|IV|[1-4]))?|D-?[1-4]|S-?[1-3])(?: |$)~iu';

    /**
     * Compare the recorded attributes of one active vacancy. A null match list
     * means there is no data to compare. An empty list means no terms matched.
     *
     * @return array<string, array{total: int, matched: list<string>|null}>|null
     */
    public function compare(?JobSeekerProfileDetail $profile, JobVacancy $vacancy): ?array
    {
        if (! $vacancy->isActive()) {
            return null;
        }

        $skills = $this->labels($profile?->skills, 'name');
        $required = $this->labels($vacancy->required_skills);
        $preferred = array_diff_key($this->labels($vacancy->preferred_skills), $required);

        $positions = $this->labels($profile?->experience, 'position');
        $fields = $this->labels($vacancy->experience_requirements, 'field');
        if ($fields === []) {
            $fields = $this->labels([$vacancy->experience_field]);
        }

        $programs = $this->labels($profile?->education, 'program');
        $majors = $this->educationFields($programs);
        $requestedMajor = $this->educationFields([$vacancy->education_field]);

        return [
            'required_skills' => $this->compareLabels($skills, $required),
            'preferred_skills' => $this->compareLabels($skills, $preferred),
            'experience_fields' => $this->compareLabels($positions, $fields),
            'education_field' => $this->compareLabels($majors, $requestedMajor),
        ];
    }

    /** @return array<array-key, string> Normalized key to first original label. */
    private function labels(mixed $items, ?string $column = null): array
    {
        if (! is_array($items)) {
            return [];
        }

        if ($column !== null) {
            $items = array_column($items, $column);
        }

        $labels = [];
        foreach ($items as $item) {
            $label = is_string($item) ? Str::squish($item) : '';
            if ($label !== '') {
                $labels[Str::lower($label)] ??= $label;
            }
        }

        return $labels;
    }

    /** Extract the stated major only, without inferring eligibility by degree. */
    private function educationFields(array $programs): array
    {
        $fields = [];
        foreach ($programs as $program) {
            if (! is_string($program)) {
                continue;
            }

            $program = Str::squish($program);
            if (preg_match('/\bsemua jurusan\b/iu', $program)) {
                continue;
            }

            $field = preg_replace('/\s*\(cum laude\)$/iu', '', $program);
            $fields[] = preg_replace(self::DEGREE_PREFIX, '', $field);
        }

        return $this->labels($fields);
    }

    /** @return array{total: int, matched: list<string>|null} */
    private function compareLabels(array $profile, array $requested): array
    {
        return [
            'total' => count($requested),
            'matched' => $profile === [] || $requested === []
                ? null
                : array_values(array_intersect_key($requested, $profile)),
        ];
    }
}
