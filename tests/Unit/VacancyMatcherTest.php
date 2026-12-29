<?php

namespace Tests\Unit;

use App\Models\JobSeekerProfileDetail;
use App\Models\JobVacancy;
use App\Services\VacancyMatcher;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class VacancyMatcherTest extends TestCase
{
    private function vacancy(array $attributes = []): JobVacancy
    {
        $vacancy = new JobVacancy($attributes);
        $vacancy->status = JobVacancy::STATUS_APPROVED;

        return $vacancy;
    }

    public static function skillExamples(): array
    {
        return [
            'complete' => [['Python', 'SQL', 'Excel'], ['SQL', 'Excel', 'Python']],
            'partial' => [['excel', ' SQL ', 'SQL'], ['SQL', 'Excel']],
            'different' => [['MySQL', 'Power BI'], []],
            'empty' => [[], null],
            'blank' => [[' ', "\t"], null],
        ];
    }

    #[DataProvider('skillExamples')]
    public function test_required_skills_use_the_vacancy_as_denominator(array $skills, ?array $expected): void
    {
        $profile = new JobSeekerProfileDetail([
            'skills' => array_map(fn ($skill) => ['name' => $skill], $skills),
        ]);
        $vacancy = $this->vacancy(['required_skills' => ['SQL', 'Excel', 'Python', 'sql']]);
        $result = (new VacancyMatcher)->compare($profile, $vacancy);

        $this->assertSame(['total' => 3, 'matched' => $expected], $result['required_skills']);
    }

    public function test_skills_remain_distinct_and_a_required_skill_never_counts_twice(): void
    {
        $profile = new JobSeekerProfileDetail([
            'skills' => [['name' => 'C++'], ['name' => 'JavaScript'], ['name' => "power\tBI"], ['name' => 'Git']],
        ]);
        $vacancy = $this->vacancy([
            'required_skills' => ['C', 'C++', 'Java', 'Power BI'],
            'preferred_skills' => [' c++ ', 'Git', 'GIT', 'Excel'],
        ]);

        $result = (new VacancyMatcher)->compare($profile, $vacancy);
        $this->assertSame(['total' => 4, 'matched' => ['C++', 'Power BI']], $result['required_skills']);
        $this->assertSame(['total' => 2, 'matched' => ['Git']], $result['preferred_skills']);
    }

    public function test_profile_and_vacancy_can_each_be_missing_comparable_data(): void
    {
        $matcher = new VacancyMatcher;
        $vacancy = $this->vacancy(['required_skills' => ['Excel'], 'education_field' => 'Informatika']);
        $this->assertSame(['total' => 1, 'matched' => null], $matcher->compare(null, $vacancy)['required_skills']);

        $profile = new JobSeekerProfileDetail(['skills' => [['name' => 'Excel']]]);
        $result = $matcher->compare($profile, $vacancy);
        $this->assertSame(['total' => 1, 'matched' => null], $result['education_field']);
        $this->assertSame(['total' => 1, 'matched' => ['Excel']], $result['required_skills']);
        foreach ($matcher->compare($profile, $this->vacancy()) as $group) {
            $this->assertSame(['total' => 0, 'matched' => null], $group);
        }
    }

    public function test_only_the_position_is_compared_and_structured_experience_takes_precedence(): void
    {
        $profile = new JobSeekerProfileDetail([
            'experience' => [['company' => 'Keuangan', 'position' => 'Analis Data']],
        ]);
        $vacancy = $this->vacancy([
            'experience_requirements' => [
                ['field' => 'Analis Data', 'months' => 24],
                ['field' => 'Keuangan', 'months' => 0],
            ],
            'experience_field' => 'Layanan',
        ]);
        $matcher = new VacancyMatcher;
        $this->assertSame(
            ['total' => 2, 'matched' => ['Analis Data']],
            $matcher->compare($profile, $vacancy)['experience_fields']
        );

        $vacancy->experience_field = 'analis data';
        $vacancy->experience_months = 0;
        foreach ([null, [], [['field' => ' ']]] as $emptyRequirements) {
            $vacancy->experience_requirements = $emptyRequirements;
            $this->assertSame(
                ['total' => 1, 'matched' => ['analis data']],
                $matcher->compare($profile, $vacancy)['experience_fields']
            );
        }
    }

    public static function educationExamples(): array
    {
        return [
            'field only' => ['Sistem Informasi', 'Sistem Informasi', 1, ['Sistem Informasi']],
            'degree and field' => ['S1 Sistem Informasi (Cum Laude)', 'Sistem Informasi', 1, ['Sistem Informasi']],
            'numbered diploma' => ['Diploma III Informatika', 'Informatika', 1, ['Informatika']],
            'diploma only' => ['Diploma III', 'Manajemen', 1, null],
            'different field' => ['D4 Teknik Informatika', 'Informatika', 1, []],
            'degree only' => ['S1', 'Manajemen', 1, null],
            'unrestricted' => ['S2 Manajemen', 'Semua jurusan', 0, null],
        ];
    }

    #[DataProvider('educationExamples')]
    public function test_education_compares_only_an_explicit_field(string $program, string $field, int $total, ?array $matched): void
    {
        $profile = new JobSeekerProfileDetail(['education' => [['school' => $field, 'program' => $program]]]);
        $vacancy = $this->vacancy(['education_field' => $field, 'education_level' => 'S3']);

        $result = (new VacancyMatcher)->compare($profile, $vacancy);
        $this->assertSame(compact('total', 'matched'), $result['education_field']);
        $this->assertArrayNotHasKey('education_level', $result);
    }

    public function test_non_active_vacancies_do_not_receive_a_result(): void
    {
        $vacancy = $this->vacancy(['required_skills' => ['SQL']]);
        $profile = new JobSeekerProfileDetail(['skills' => [['name' => 'SQL']]]);

        foreach (['draft', 'pending_verification', 'needs_revision', 'rejected', 'inactive'] as $status) {
            $vacancy->status = $status;
            $this->assertNull((new VacancyMatcher)->compare($profile, $vacancy));
        }
    }
}
