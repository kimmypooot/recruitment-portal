<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AnonymizationToken;
use App\Models\ApplicantProfile;
use App\Models\Application;
use App\Models\AppointingAuthorityDecision;
use App\Models\BackgroundCheck;
use App\Models\BackgroundInvestigationReport;
use App\Models\BeiRating;
use App\Models\CbweRating;
use App\Models\Competency;
use App\Models\DeliberationResult;
use App\Models\Document;
use App\Models\EoptResult;
use App\Models\ExamResult;
use App\Models\ExamSchedule;
use App\Models\HrmpsbComposition;
use App\Models\InterviewSchedule;
use App\Models\PlaceOfAssignmentHead;
use App\Models\PreAssessment;
use App\Models\QsEvaluation;
use App\Models\User;
use App\Models\Vacancy;
use App\Models\VacancyCompetency;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SampleDataSeeder extends Seeder
{
    /** @var array<int, string> */
    private const PLACES_OF_ASSIGNMENT = [
        'ORD', 'FD', 'HRMPS', 'PPD', 'LRD', 'LEGAL', 'FOU', 'ROVIII-TACLOBAN', 'ROVIII-ORMOC', 'ROVIII-CATARMAN',
    ];

    /** @var array<int, string> */
    private const POSITION_TITLES = [
        'Administrative Officer I'      => 11,
        'Administrative Officer II'     => 15,
        'Administrative Officer III'    => 18,
        'Administrative Officer IV'     => 22,
        'Administrative Officer V'      => 24,
        'Administrative Assistant I'    => 7,
        'Administrative Assistant II'   => 8,
        'Administrative Assistant III'  => 9,
        'Administrative Assistant IV'   => 10,
        'Administrative Assistant V'    => 11,
        'Accountant I'                  => 12,
        'Accountant II'                 => 16,
        'Accountant III'                => 19,
        'Accountant IV'                 => 22,
        'Budget Officer I'              => 11,
        'Budget Officer II'             => 15,
        'Budget Officer III'            => 18,
        'Cashier I'                     => 10,
        'Cashier II'                    => 14,
        'Cashier III'                   => 18,
        'Information Technology Officer I'  => 19,
        'Information Technology Officer II' => 22,
        'Information Technology Officer III' => 24,
        'Human Resource Management Officer I' => 11,
        'Human Resource Management Officer II' => 15,
        'Human Resource Management Officer III' => 18,
        'Records Officer I'             => 10,
        'Records Officer II'            => 14,
        'Planning Officer I'            => 11,
        'Planning Officer II'           => 15,
        'Planning Officer III'          => 18,
        'Statistical Analyst'           => 11,
        'Statistician I'                => 11,
        'Statistician II'               => 15,
        'Statistician III'              => 18,
        'Legal Assistant I'             => 10,
        'Legal Assistant II'            => 14,
        'Attorney I'                    => 16,
        'Attorney II'                   => 18,
        'Attorney III'                  => 21,
        'Internal Auditor I'            => 11,
        'Internal Auditor II'           => 15,
        'Internal Auditor III'          => 18,
        'Training Specialist I'         => 11,
        'Training Specialist II'        => 15,
        'Training Specialist III'       => 18,
        'Project Development Officer I' => 11,
        'Project Development Officer II'=> 15,
        'Project Development Officer III' => 18,
        'Information Officer I'         => 11,
        'Information Officer II'        => 15,
        'Information Officer III'       => 18,
        'Public Relations Officer I'    => 11,
        'Public Relations Officer II'   => 15,
        'Public Relations Officer III'  => 18,
        'Chief Administrative Officer'  => 24,
        'Supervising Administrative Officer' => 22,
        'Supervising Accountant'        => 22,
        'Supervising Budget Officer'    => 22,
    ];

    /** @var array<int, string> */
    private const FIRST_NAMES = [
        'Juan', 'Maria', 'Jose', 'Ana', 'Pedro', 'Carmen', 'Luis', 'Rosa', 'Antonio', 'Teresa',
        'Manuel', 'Isabel', 'Francisco', 'Elena', 'Rafael', 'Patricia', 'Miguel', 'Monica',
        'Carlos', 'Cristina', 'Ricardo', 'Laura', 'Alberto', 'Sandra', 'Fernando', 'Paula',
        'Diego', 'Adriana', 'Jorge', 'Natalia', 'Alejandro', 'Veronica', 'Pablo', 'Marta',
        'Daniel', 'Claudia', 'Andres', 'Silvia', 'Gabriel', 'Raquel', 'Santiago', 'Sofia',
    ];

    /** @var array<int, string> */
    private const LAST_NAMES = [
        'Dela Cruz', 'Garcia', 'Reyes', 'Ramos', 'Mendoza', 'Santos', 'Flores', 'Gonzales',
        'Bautista', 'Villanueva', 'Fernandez', 'Cruz', 'Torres', 'Gutierrez', 'Herrera',
        'Rivera', 'Castro', 'Morales', 'Ortega', 'Medina', 'Castillo', 'Ortiz', 'Ruiz',
        'Jimenez', 'Romero', 'Vargas', 'Molina', 'Santiago', 'Del Rosario', 'Navarro',
        'Aquino', 'Domingo', 'Cortez', 'Concepcion', 'Aguilar', 'Lopez', 'Perez', 'Alvarez',
    ];

    /** @var array<int, string> */
    private const MIDDLE_NAMES = [
        'Santos', 'Reyes', 'Garcia', 'Cruz', 'Bautista', 'Delos Santos', 'Dela Cruz',
        'Villanueva', 'Fernandez', 'Mendoza', 'Torres', 'Garcia', 'Ramos', 'Flores',
    ];

    public function run(): void
    {
        $this->command?->info('Creating sample recruitment pipeline data...');

        // Create storage directories if they don't exist
        $this->ensureStorageDirectories();

        // ── HRMPSB Staff Users ──────────────────────────────────────────────────
        $staffUsers = $this->createStaffUsers();

        // ── Board Composition ────────────────────────────────────────────────────
        $this->createBoardComposition($staffUsers);

        // ── Place of Assignment Heads ───────────────────────────────────────────
        $this->createPlaceOfAssignmentHeads($staffUsers);

        // ── Vacancies ────────────────────────────────────────────────────────────
        $vacancies = $this->createVacancies($staffUsers);

        // ── Applicants & Profiles ────────────────────────────────────────────────
        $applicants = $this->createApplicants();

        // ── Applications at various pipeline stages ───────────────────────────────
        $applications = $this->createApplications($vacancies, $applicants);

        // ── Pipeline Evaluations ──────────────────────────────────────────────────
        $this->createPreAssessments($applications);
        $this->createQsEvaluations($applications, $staffUsers);
        $this->createExamSchedulesAndResults($applications, $staffUsers);
        $this->createCbweRatings($applications, $staffUsers);
        $this->createBeiSchedulesAndRatings($applications, $staffUsers);
        $this->createEoptResults($applications);
        $this->createBackgroundChecksAndReports($applications, $staffUsers);
        $this->createDeliberations($applications, $staffUsers);
        $this->createAppointingAuthorityDecisions($applications, $staffUsers);
        $this->createAnonymizationTokens($applications);

        $this->command?->info('Sample data creation completed!');
        $this->printSummary($vacancies, $applicants, $applications);
    }

    private function ensureStorageDirectories(): void
    {
        $dirs = [
            'profile-documents',
            'application-documents',
            'background-investigations',
            'cs-forms',
            'comparative-assessments',
        ];
        foreach ($dirs as $dir) {
            Storage::disk('local')->makeDirectory($dir);
        }
    }

    /** @return array{admin: User, hrmpsb: array<int, User>} */
    private function createStaffUsers(): array
    {
        // Admin (already exists from DatabaseSeeder, but ensure it)
        $admin = User::firstOrCreate(
            ['email' => 'admin@csc.gov.ph'],
            [
                'first_name' => 'System',
                'last_name' => 'Administrator',
                'middle_name' => null,
                'password' => Hash::make('Password123'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        // HRMPSB Users - keyed by email for reliable access
        $hrmpsbUsers = [
            'chairperson'       => ['email' => 'chairperson@csc.gov.ph',     'first_name' => 'Roberto',    'last_name' => 'Dela Cruz',     'middle_name' => 'Santos',       'role' => 'hrmpsb'],
            'secretariat'       => ['email' => 'secretariat@csc.gov.ph',     'first_name' => 'Maria',       'last_name' => 'Santos',       'middle_name' => 'Buenaventura', 'role' => 'hrmpsb'],
            'appointing_authority' => ['email' => 'appointing-authority@csc.gov.ph', 'first_name' => 'Director',     'last_name' => 'General',        'middle_name' => 'Cruz',         'role' => 'hrmpsb'],
            'hr_chief'          => ['email' => 'hr-chief@csc.gov.ph',        'first_name' => 'Chief',       'last_name' => 'HR',             'middle_name' => 'Officer',      'role' => 'hrmpsb'],
            'pintig_1st'        => ['email' => 'pintig-1st@csc.gov.ph',      'first_name' => 'PINTIG',      'last_name' => 'Representative', 'middle_name' => 'First',        'role' => 'hrmpsb'],
            'pintig_2nd'        => ['email' => 'pintig-2nd@csc.gov.ph',      'first_name' => 'PINTIG',      'last_name' => 'Representative', 'middle_name' => 'Second',       'role' => 'hrmpsb'],
            'evaluator1'        => ['email' => 'evaluator1@csc.gov.ph',      'first_name' => 'Evaluator',   'last_name' => 'One',            'middle_name' => 'Member',       'role' => 'hrmpsb'],
            'evaluator2'        => ['email' => 'evaluator2@csc.gov.ph',      'first_name' => 'Evaluator',   'last_name' => 'Two',            'middle_name' => 'Member',       'role' => 'hrmpsb'],
            'evaluator3'        => ['email' => 'evaluator3@csc.gov.ph',      'first_name' => 'Evaluator',   'last_name' => 'Three',          'middle_name' => 'Member',       'role' => 'hrmpsb'],
            'evaluator4'        => ['email' => 'evaluator4@csc.gov.ph',      'first_name' => 'Evaluator',   'last_name' => 'Four',           'middle_name' => 'Member',       'role' => 'hrmpsb'],
            'evaluator5'        => ['email' => 'evaluator5@csc.gov.ph',      'first_name' => 'Evaluator',   'last_name' => 'Five',           'middle_name' => 'Member',       'role' => 'hrmpsb'],
            'poa_head1'         => ['email' => 'poa-head1@csc.gov.ph',       'first_name' => 'Head',        'last_name' => 'Unit',           'middle_name' => 'One',          'role' => 'hrmpsb'],
            'poa_head2'         => ['email' => 'poa-head2@csc.gov.ph',       'first_name' => 'Head',        'last_name' => 'Unit',           'middle_name' => 'Two',          'role' => 'hrmpsb'],
            'poa_head3'         => ['email' => 'poa-head3@csc.gov.ph',       'first_name' => 'Head',        'last_name' => 'Unit',           'middle_name' => 'Three',        'role' => 'hrmpsb'],
            'evaluator6'        => ['email' => 'evaluator6@csc.gov.ph',      'first_name' => 'Evaluator',   'last_name' => 'Six',            'middle_name' => 'Member',       'role' => 'hrmpsb'],
            'evaluator7'        => ['email' => 'evaluator7@csc.gov.ph',      'first_name' => 'Evaluator',   'last_name' => 'Seven',          'middle_name' => 'Member',       'role' => 'hrmpsb'],
        ];

        $users = ['admin' => $admin];

        foreach ($hrmpsbUsers as $key => $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                array_merge($data, [
                    'password' => Hash::make('Password123'),
                    'email_verified_at' => now(),
                ])
            );
            $users[$key] = $user;
        }

        return $users;
    }

    private function createBoardComposition(array $staffUsers): void
    {
        $roles = [
            'chairperson' => $staffUsers['chairperson'],
            'secretariat' => $staffUsers['secretariat'],
            'appointing-authority' => $staffUsers['appointing_authority'],
            'hr-chief' => $staffUsers['hr_chief'],
            'pintig-representative-1st' => $staffUsers['pintig_1st'],
            'pintig-representative-2nd' => $staffUsers['pintig_2nd'],
        ];

        foreach ($roles as $role => $user) {
            HrmpsbComposition::updateOrCreate(
                ['user_id' => $user->id, 'hrmpsb_role' => $role],
                [
                    'member_type' => 'principal',
                    'is_active' => true,
                    'assigned_by' => $staffUsers['admin']->id,
                    'assigned_at' => now(),
                ]
            );
        }

        // Additional evaluators
        foreach (['evaluator1', 'evaluator2', 'evaluator3', 'evaluator4', 'evaluator5', 'evaluator6', 'evaluator7'] as $key) {
            if (isset($staffUsers[$key])) {
                HrmpsbComposition::updateOrCreate(
                    ['user_id' => $staffUsers[$key]->id, 'hrmpsb_role' => 'hr-chief'],
                    [
                        'member_type' => 'principal',
                        'is_active' => true,
                        'assigned_by' => $staffUsers['admin']->id,
                        'assigned_at' => now(),
                    ]
                );
            }
        }
    }

    private function createPlaceOfAssignmentHeads(array $staffUsers): void
    {
        $heads = [
            'ORD'               => $staffUsers['poa_head1'] ?? $staffUsers['evaluator1'],
            'FD'                => $staffUsers['poa_head2'] ?? $staffUsers['evaluator2'],
            'HRMPS'             => $staffUsers['poa_head3'] ?? $staffUsers['evaluator3'],
            'PPD'               => $staffUsers['evaluator4'],
            'LRD'               => $staffUsers['evaluator5'],
            'LEGAL'             => $staffUsers['evaluator6'],
            'FOU'               => $staffUsers['evaluator7'],
            'ROVIII-TACLOBAN'   => $staffUsers['evaluator6'],
            'ROVIII-ORMOC'      => $staffUsers['evaluator7'],
            'ROVIII-CATARMAN'   => $staffUsers['evaluator1'],
        ];

        foreach ($heads as $place => $user) {
            if ($user) {
                PlaceOfAssignmentHead::updateOrCreate(
                    ['place_of_assignment' => $place],
                    [
                        'user_id' => $user->id,
                        'assigned_by' => $staffUsers['admin']->id,
                    ]
                );
            }
        }
    }

    /** @return array<int, Vacancy> */
    private function createVacancies(array $staffUsers): array
    {
        $vacancies = [];
        $created = 0;
        $now = now();

        foreach (self::POSITION_TITLES as $title => $salaryGrade) {
            if ($created >= 25) break; // Limit for performance

            $place = self::PLACES_OF_ASSIGNMENT[array_rand(self::PLACES_OF_ASSIGNMENT)];
            $status = $created < 5 ? 'draft' : ($created < 15 ? 'published' : ($created < 20 ? 'closed' : 'filled'));

            $vacancy = Vacancy::create([
                'position_title'       => $title,
                'plantilla_no'         => 'PLNT-' . Str::upper(Str::random(8)),
                'salary_grade'         => $salaryGrade,
                'place_of_assignment'  => $place,
                'education_req'        => $this->getEducationReq($title),
                'experience_req'       => $this->getExperienceReq($title, $salaryGrade),
                'training_req'         => $this->getTrainingReq($salaryGrade),
                'eligibility_req'      => 'Career Service (Professional) / Second Level Eligibility',
                'status'               => $status,
                'posted_by'            => $staffUsers['chairperson']->id,
                'published_at'         => in_array($status, ['published', 'closed', 'filled']) ? $now->subDays(rand(1, 30)) : null,
                'deadline_at'          => in_array($status, ['published', 'closed', 'filled']) ? $now->addDays(rand(5, 30)) : $now->addDays(10),
            ]);

            // Assign competencies
            $this->assignVacancyCompetencies($vacancy, $title, $salaryGrade);

            $vacancies[] = $vacancy;
            $created++;
        }

        return $vacancies;
    }

    private function getEducationReq(string $title, int $salaryGrade = 0): string
    {
        if (str_contains(strtolower($title), 'attorney') || str_contains(strtolower($title), 'legal')) {
            return "Bachelor of Laws with BAR eligibility";
        }
        if (str_contains(strtolower($title), 'accountant')) {
            return "Bachelor's Degree in Accountancy / Commerce / Business Administration major in Accounting";
        }
        if (str_contains(strtolower($title), 'information technology') || str_contains(strtolower($title), 'it officer')) {
            return "Bachelor's Degree in Computer Science / Information Technology / Computer Engineering";
        }
        if (str_contains(strtolower($title), 'engineer')) {
            return "Bachelor's Degree in Engineering relevant to the job";
        }
        if (str_contains(strtolower($title), 'nurse')) {
            return "Bachelor of Science in Nursing";
        }
        if (str_contains(strtolower($title), 'doctor') || str_contains(strtolower($title), 'medical')) {
            return "Doctor of Medicine";
        }
        if ($salaryGrade >= 22) {
            return "Master's Degree OR Certificate in Leadership and Management from the CSC";
        }
        if ($salaryGrade >= 18) {
            return "Bachelor's Degree relevant to the job";
        }
        if ($salaryGrade >= 15) {
            return "Bachelor's Degree";
        }
        return "Bachelor's Degree";
    }

    private function getExperienceReq(string $title, int $salaryGrade = 0): string
    {
        if ($salaryGrade >= 24) return "4 years of supervisory/management experience";
        if ($salaryGrade >= 22) return "3 years of relevant experience";
        if ($salaryGrade >= 18) return "2 years of relevant experience";
        if ($salaryGrade >= 15) return "1 year of relevant experience";
        if ($salaryGrade >= 11) return "None required";
        return "None required";
    }

    private function getTrainingReq(int $salaryGrade): string
    {
        if ($salaryGrade >= 24) return "40 hours of supervisory/management training";
        if ($salaryGrade >= 22) return "24 hours of relevant training";
        if ($salaryGrade >= 18) return "16 hours of relevant training";
        if ($salaryGrade >= 15) return "8 hours of relevant training";
        if ($salaryGrade >= 11) return "4 hours of relevant training";
        return "None required";
    }

    private function assignVacancyCompetencies(Vacancy $vacancy, string $title, int $salaryGrade): void
    {
        // Core competencies for all positions
        $coreCompetencies = Competency::where('competency_group', 'Core')->get()->pluck('id')->toArray();

        // Add group-specific competencies based on position type
        $additionalGroups = ['Core'];

        if (str_contains(strtolower($title), 'supervising') || str_contains(strtolower($title), 'chief') || $salaryGrade >= 22) {
            $additionalGroups[] = 'Leadership';
        }
        if (in_array(strtolower($title), ['accountant', 'budget officer', 'cashier', 'internal auditor'])) {
            $additionalGroups[] = 'Technical';
        }
        if (str_contains(strtolower($title), 'information technology') || str_contains(strtolower($title), 'it officer')) {
            $additionalGroups[] = 'Technical';
        }
        if (str_contains(strtolower($title), 'training') || str_contains(strtolower($title), 'human resource')) {
            $additionalGroups[] = 'Organizational';
        }

        $competencies = Competency::whereIn('competency_group', $additionalGroups)->get();

        foreach ($competencies as $competency) {
            $vacancy->competencies()->create([
                'competency_key' => $competency->competency_key,
                'competency_level' => $salaryGrade >= 22 ? 3 : ($salaryGrade >= 18 ? 2 : 1),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /** @return array<int, ApplicantProfile> */
    private function createApplicants(): array
    {
        $applicants = [];

        // Create 50 applicants with various profiles
        for ($i = 0; $i < 50; $i++) {
            $firstName = self::FIRST_NAMES[array_rand(self::FIRST_NAMES)];
            $lastName = self::LAST_NAMES[array_rand(self::LAST_NAMES)];
            $middleName = self::MIDDLE_NAMES[array_rand(self::MIDDLE_NAMES)];

            $user = User::create([
                'first_name' => $firstName,
                'last_name' => $lastName,
                'middle_name' => $middleName,
                'suffix' => rand(1, 20) === 1 ? fake()->randomElement(['Jr.', 'Sr.', 'III']) : null,
                'email' => fake()->unique()->safeEmail(),
                'password' => Hash::make('Password123'),
                'role' => 'applicant',
                'email_verified_at' => now(),
            ]);

            $profile = ApplicantProfile::create([
                'user_id' => $user->id,
                'gender' => fake()->randomElement(['Male', 'Female']),
                'civil_status' => fake()->randomElement(['Single', 'Married', 'Widowed']),
                'birthday' => fake()->dateTimeBetween('-55 years', '-20 years')->format('Y-m-d'),
                'mobile_number' => '09' . fake()->numerify('#########'),
                'region' => 'Region VIII',
                'eligibility' => fake()->randomElement([
                    'Career Service Professional',
                    'Career Service Subprofessional',
                    'RA 1080 (Bar)',
                    'RA 1080 (Board)',
                    'CES Eligibility',
                    'CSE Professional',
                    'CSE Subprofessional',
                ]),
            ]);

            $profile = $user->applicantProfile;

            if (!$profile) {
                $profile = ApplicantProfile::create([
                    'user_id' => $user->id,
                ]);
            }

            // Add education
            $this->addEducation($profile->id);

            // Add work experience
            $this->addWorkExperience($profile->id);

            // Add trainings
            $this->addTrainings($profile->id);

            // Add documents - ensure all required documents are present for application eligibility
            $this->addDocuments($profile->id);

            // Refresh the profile to get updated document paths, then load relationships
            $freshProfile = $profile->fresh()->load('educationalAttainments', 'workExperiences', 'trainings');
            $applicants[] = $freshProfile;
        }

        return $applicants;
    }

    private function addEducation(int $profileId): void
    {
        $degrees = [
            ['Bachelor of Science in Accountancy', 'University of the Philippines', '2010-2014'],
            ['Bachelor of Science in Business Administration', 'Ateneo de Manila University', '2011-2015'],
            ['Bachelor of Science in Computer Science', 'De La Salle University', '2012-2016'],
            ['Bachelor of Science in Public Administration', 'Polytechnic University of the Philippines', '2010-2014'],
            ['Bachelor of Science in Psychology', 'University of Santo Tomas', '2011-2015'],
            ['Bachelor of Science in Nursing', 'Centro Escolar University', '2012-2016'],
            ['Bachelor of Laws', 'San Beda University', '2010-2014'],
            ['Bachelor of Science in Information Technology', 'Mapua University', '2013-2017'],
            ['Bachelor of Science in Civil Engineering', 'Technological University of the Philippines', '2011-2016'],
            ['Bachelor of Science in Nursing', 'Far Eastern University', '2012-2016'],
        ];

        $degree = $degrees[array_rand($degrees)];
        $yearGrad = (int) explode('-', $degree[2])[1];

        DB::table('educational_attainments')->insert([
            'applicant_profile_id' => $profileId,
            'level' => 'College',
            'degree_course' => $degree[0],
            'school_name' => $degree[1],
            'year_graduated' => $yearGrad,
            'honors' => rand(1, 10) <= 3 ? fake()->randomElement(['Cum Laude', 'Magna Cum Laude', 'Summa Cum Laude', 'With Honors']) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Maybe add graduate studies
        if (rand(1, 10) <= 2) {
            DB::table('educational_attainments')->insert([
                'applicant_profile_id' => $profileId,
                'level' => 'Master\'s',
                'degree_course' => fake()->randomElement([
                    'Master in Public Administration',
                    'Master in Business Administration',
                    'Master of Arts in Psychology',
                    'Master of Science in Information Technology',
                    'Master of Laws',
                ]),
                'school_name' => fake()->randomElement([
                    'University of the Philippines',
                    'Ateneo de Manila University',
                    'De La Salle University',
                    'University of Santo Tomas',
                ]),
                'year_graduated' => $yearGrad + rand(2, 5),
                'honors' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function addWorkExperience(int $profileId): void
    {
        $positions = [
            'Administrative Assistant' => 'Administrative',
            'Administrative Officer I' => 'Administrative',
            'Administrative Officer II' => 'Administrative',
            'Accountant I' => 'Finance',
            'Accountant II' => 'Finance',
            'Budget Officer I' => 'Finance',
            'HRMO I' => 'Human Resource',
            'HRMO II' => 'Human Resource',
            'Records Officer' => 'Records',
            'IT Officer' => 'IT',
            'Planning Officer' => 'Planning',
            'Project Development Officer' => 'Project',
        ];

        $agencies = [
            'Civil Service Commission',
            'Department of Budget and Management',
            'Department of Finance',
            'Department of Health',
            'Department of Education',
            'Local Government Unit',
            'Government Owned and Controlled Corporation',
            'State University',
        ];

        $numExperiences = rand(1, 4);
        $currentYear = (int) date('Y');
        $startYear = $currentYear - rand(5, 20);

        for ($i = 0; $i < $numExperiences; $i++) {
            $position = array_rand($positions);
            $agency = $agencies[array_rand($agencies)];
            $isCurrent = $i === 0 && rand(1, 10) <= 7;
            $dateFrom = $startYear + $i * rand(2, 5);
            $dateTo = $isCurrent ? null : min($dateFrom + rand(2, 5), $currentYear - 1);

            DB::table('work_experiences')->insert([
                'applicant_profile_id' => $profileId,
                'position_title' => $position,
                'department_agency' => $agency,
                'date_from' => "$dateFrom-01-01",
                'date_to' => $dateTo ? "$dateTo-12-31" : null,
                'is_present' => $isCurrent,
                'monthly_salary' => fake()->numberBetween(15000, 100000),
                'appointment_status' => fake()->randomElement(['Permanent', 'Temporary', 'Contractual', 'Co-terminous']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function addTrainings(int $profileId): void
    {
        $trainingTitles = [
            'Supervisory Development Course',
            'Leadership and Management Training',
            'Strategic Planning Workshop',
            'Financial Management Seminar',
            'Human Resource Development Training',
            'Records Management Training',
            'Information Technology Literacy',
            'Public Service Ethics and Accountability',
            'Gender and Development Sensitivity Training',
            'Disaster Risk Reduction and Management',
            'Customer Service Excellence',
            'Project Management Fundamentals',
            'Data Privacy Act Compliance',
            'Government Procurement Reform Act (RA 9184)',
            'Civil Service Rules and Regulations',
        ];

        $numTrainings = rand(2, 6);
        $conductedBy = ['CSC', 'DAP', 'DILG', 'DBM', 'COA', 'OP', 'Agency HRD', 'Private Provider'];

        for ($i = 0; $i < $numTrainings; $i++) {
            $title = $trainingTitles[array_rand($trainingTitles)];
            $year = date('Y') - rand(0, 5);
            $month = rand(1, 12);
            $day = rand(1, 28);
            $dateFrom = "$year-$month-$day";
            $dateTo = date('Y-m-d', strtotime($dateFrom . ' +' . rand(1, 5) . ' days'));

            DB::table('trainings')->insert([
                'applicant_profile_id' => $profileId,
                'title' => $title,
                'conducted_by' => $conductedBy[array_rand($conductedBy)],
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'hours' => rand(8, 40),
                'ld_type' => fake()->randomElement(['Managerial', 'Technical', 'Supervisory', 'Specialized']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function addDocuments(int $profileId): void
    {
        $profile = ApplicantProfile::find($profileId);
        if (!$profile) return;

        // Always add all required documents for application eligibility
        // Required: pds_path, app_letter_path, coe_path, tor_path
        // Optional: ipcr_path
        $requiredDocs = ['pds', 'app_letter', 'coe', 'tor'];
        $optionalDocs = ['ipcr'];
        $updates = [];

        foreach ($requiredDocs as $docType) {
            $column = $docType . '_path';
            $updates[$column] = "profile-documents/test/{$docType}_{$profileId}.pdf";
        }

        // Optionally add IPCR (90% chance)
        if (rand(1, 10) <= 9) {
            $updates['ipcr_path'] = "profile-documents/test/ipcr_{$profileId}.pdf";
        }

        if (!empty($updates)) {
            $profile->update($updates);
        }
    }

    /** @return array<int, Application> */
    private function createApplications(array $vacancies, array $applicants): array
    {
        $applications = [];
        $applicationNumber = 1;

        if ($this->command) {
            $this->command->info("DEBUG: createApplications called with " . count($vacancies) . " vacancies and " . count($applicants) . " applicants");
        }

        foreach ($vacancies as $vacancy) {
            // Each vacancy gets 5-15 applicants
            $numApplicants = rand(5, 15);
            $shuffled = $applicants;
            shuffle($shuffled);
            $selected = array_slice($shuffled, 0, $numApplicants);

            foreach ($selected as $index => $profile) {
                // $profile is already an ApplicantProfile (from createApplicants)
                if ($this->command) {
                    $this->command->info("DEBUG: Processing profile {$profile->id}, hasRequiredDocs: " . ($profile->hasRequiredDocuments() ? 'true' : 'false'));
                }
                if (!$profile || !$profile->hasRequiredDocuments()) {
                    if ($this->command) {
                        $this->command->info("DEBUG: Skipping profile {$profile->id} - no required docs");
                    }
                    continue;
                }

                $status = $this->determineApplicationStatus($vacancy, $index, $numApplicants);
                $isInternal = $profile->user->imis_user_id !== null;

                $application = Application::create([
                    'vacancy_id' => $vacancy->id,
                    'applicant_id' => $profile->id,
                    'reference_code' => $this->generateReferenceCode($vacancy, $applicationNumber++),
                    'status' => $status,
                    'submitted_at' => now()->subDays(rand(1, 60)),
                    'is_internal' => $isInternal,
                ]);

                if ($this->command) {
                    $this->command->info("DEBUG: Created application ID {$application->id} for profile {$profile->id}");
                }

                // Add internal applicant's interest reply document if internal
                if ($isInternal) {
                    Document::create([
                        'application_id' => $application->id,
                        'document_type' => 'interest_reply',
                        'file_path' => "application-documents/interest_reply_{$application->id}.pdf",
                        'original_filename' => 'interest_reply.pdf',
                        'file_size' => rand(100000, 2000000),
                        'mime_type' => 'application/pdf',
                    ]);
                }

                $applications[] = $application;
            }
        }

        if ($this->command) {
            $this->command->info("DEBUG: createApplications returning " . count($applications) . " applications");
        }

        return $applications;
    }

    private function determineApplicationStatus(Vacancy $vacancy, int $index, int $total): string
    {
        if ($vacancy->status === 'draft') return 'submitted';
        if ($vacancy->status === 'filled') {
            if ($index === 0) return 'appointed';
            if ($index < 3) return fake()->randomElement(['recommended', 'not_recommended']);
            return fake()->randomElement(['disqualified', 'failed', 'withdrawn']);
        }
        if ($vacancy->status === 'closed') {
            if ($index < $total * 0.3) return 'recommended';
            if ($index < $total * 0.6) return 'interviewed';
            return 'disqualified';
        }
        // published
        if ($index < $total * 0.2) return 'qualified';
        if ($index < $total * 0.4) return 'screened';
        if ($index < $total * 0.6) return 'under_review';
        return 'submitted';
    }

    private function generateReferenceCode(Vacancy $vacancy, int $sequence): string
    {
        // POSITION-ITEM-MM-YYYY-NNNN format
        $positionInitials = Str::upper(implode('', array_map(fn($w) => $w[0], explode(' ', $vacancy->position_title))));
        $itemNumber = $vacancy->plantilla_no;
        $itemNum = preg_replace('/\D/', '', $itemNumber) ?: 'V' . $vacancy->id;
        $monthYear = $vacancy->published_at ? $vacancy->published_at->format('m-Y') : now()->format('m-Y');
        return "{$positionInitials}-{$itemNum}-{$monthYear}-" . Str::padLeft((string)$sequence, 4, '0');
    }

    private function createPreAssessments(array $applications): void
    {
        foreach ($applications as $app) {
            if ($app->status === 'submitted') continue; // Not yet pre-assessed

            PreAssessment::create([
                'application_id' => $app->id,
                'pds_submitted' => rand(1, 10) <= 9,
                'ipcr_submitted' => rand(1, 10) <= 9,
                'tor_submitted' => rand(1, 10) <= 8,
                'coe_submitted' => rand(1, 10) <= 9,
                'requirements_complete' => true,
                'requirements_remarks' => null,
                'education_meets' => rand(1, 10) <= 9,
                'license_meets' => rand(1, 10) <= 9,
                'experience_meets' => rand(1, 10) <= 9,
                'training_meets' => rand(1, 10) <= 8,
                'eligibility_meets' => rand(1, 10) <= 9,
                'hrd_assessment' => true,
                'hrd_remarks' => 'Documents initially screened and complete.',
                'created_at' => $app->submitted_at->addDays(rand(1, 5)),
                'updated_at' => $app->submitted_at->addDays(rand(1, 5)),
            ]);
        }
    }

    private function createQsEvaluations(array $applications, array $staffUsers): void
    {
        $evaluators = array_filter($staffUsers, fn($u) => $u->role === 'hrmpsb');

        foreach ($applications as $app) {
            if (in_array($app->status, ['submitted', 'under_review', 'screened'])) continue;

            // Secretariat evaluation (always first)
            $secretariat = $staffUsers['secretariat'];
            $qsSecretariat = QsEvaluation::create([
                'application_id' => $app->id,
                'evaluator_id' => $secretariat->id,
                'is_secretariat' => true,
                'education_meets' => rand(1, 10) <= 9,
                'experience_meets' => rand(1, 10) <= 9,
                'training_meets' => rand(1, 10) <= 9,
                'eligibility_meets' => rand(1, 10) <= 9,
                'overall_qualified' => rand(1, 10) <= 8,
                'remarks' => 'Secretariat initial evaluation completed.',
                'locked_at' => $app->submitted_at->addDays(rand(5, 15)),
                'created_at' => $app->submitted_at->addDays(rand(3, 10)),
                'updated_at' => $app->submitted_at->addDays(rand(5, 15)),
            ]);

            // Member evaluations (3-5 evaluators)
            $memberEvaluators = array_slice(array_filter($evaluators, fn($u) => $u !== $secretariat), 0, rand(3, 5));
            foreach ($memberEvaluators as $evaluator) {
                $educationMeets = rand(1, 10) <= 8;
                $experienceMeets = rand(1, 10) <= 8;
                $trainingMeets = rand(1, 10) <= 8;
                $eligibilityMeets = rand(1, 10) <= 9;
                $overall = $educationMeets && $experienceMeets && $trainingMeets && $eligibilityMeets;

                QsEvaluation::create([
                    'application_id' => $app->id,
                    'evaluator_id' => $evaluator->id,
                    'is_secretariat' => false,
                    'education_meets' => $educationMeets,
                    'experience_meets' => $experienceMeets,
                    'training_meets' => $trainingMeets,
                    'eligibility_meets' => $eligibilityMeets,
                    'overall_qualified' => $overall,
                    'remarks' => $overall ? 'Meets all QS requirements.' : 'Does not meet ' . ($educationMeets ? '' : 'education ') . ($experienceMeets ? '' : 'experience ') . ($trainingMeets ? '' : 'training ') . ($eligibilityMeets ? '' : 'eligibility ') . 'requirement(s).',
                    'locked_at' => $app->submitted_at->addDays(rand(10, 30)),
                    'created_at' => $app->submitted_at->addDays(rand(5, 20)),
                    'updated_at' => $app->submitted_at->addDays(rand(10, 30)),
                ]);
            }

            // Lock QS if enough evaluations
            if ($app->status !== 'disqualified') {
                $qsSecretariat->update(['locked_at' => $app->submitted_at->addDays(rand(15, 35))]);
            }
        }
    }

    private function createExamSchedulesAndResults(array $applications, array $staffUsers): void
    {
        foreach ($applications as $app) {
            if (!in_array($app->status, ['qualified', 'exam_scheduled', 'interviewed', 'recommended', 'appointed', 'disqualified', 'failed', 'completed'])) continue;

            // TWE Schedule
            $tweSchedule = ExamSchedule::create([
                'application_id' => $app->id,
                'exam_type' => 'TWE',
                'scheduled_at' => $app->submitted_at->addDays(rand(10, 30)),
                'venue' => 'CSC RO VIII Examination Hall',
                'notes' => 'Bring valid ID, ballpen, and calculator. No electronic devices allowed.',
                'created_at' => $app->submitted_at->addDays(rand(5, 20)),
                'updated_at' => $app->submitted_at->addDays(rand(5, 20)),
            ]);

            // TWE Result
            $passed = rand(1, 10) <= 7;
            $maxScore = 100;
            $rawScore = $passed ? rand(70, 100) : rand(30, 69);
            $percentage = round(($rawScore / $maxScore) * 100, 2);

            ExamResult::create([
                'application_id' => $app->id,
                'exam_type' => 'TWE',
                'raw_score' => $rawScore,
                'max_score' => $maxScore,
                'encoded_by' => $staffUsers['secretariat']->id,
                'encoded_at' => $tweSchedule->scheduled_at->addDays(rand(1, 5)),
            ]);

            // If failed, stop here
            if (!$passed) {
                $app->update(['status' => 'failed']);
                continue;
            }

            // CBWE Schedule (if applicable)
            if (rand(1, 10) <= 8) {
                ExamSchedule::create([
                    'application_id' => $app->id,
                    'exam_type' => 'CBWE',
                    'scheduled_at' => $tweSchedule->scheduled_at->addDays(rand(5, 15)),
                    'venue' => 'CSC RO VIII CBWE Room',
                    'notes' => 'Bring valid ID and ballpen. Written competency-based examination.',
                    'created_at' => $tweSchedule->scheduled_at->addDays(rand(1, 5)),
                    'updated_at' => $tweSchedule->scheduled_at->addDays(rand(1, 5)),
                ]);
            }
        }
    }

    private function createCbweRatings(array $applications, array $staffUsers): void
    {
        $evaluators = array_filter($staffUsers, fn($u) => $u->role === 'hrmpsb');

        foreach ($applications as $app) {
            if (!in_array($app->status, ['interviewed', 'recommended', 'appointed', 'disqualified', 'completed'])) continue;
            if ($app->examResults()->where('exam_type', 'TWE')->whereRaw('raw_score < max_score * 0.7')->exists()) continue;

            // Check if CBWE schedule exists
            $cbweSchedule = $app->examSchedule()->where('exam_type', 'CBWE')->first();
            if (!$cbweSchedule) continue;

            $competencies = Competency::whereIn('competency_group', ['Core', 'Organizational', 'Technical', 'Leadership'])->get();

            foreach ($evaluators as $evaluator) {
                $competencyScores = [];
                foreach ($competencies as $comp) {
                    $competencyScores[$comp->competency_key] = rand(1, 5);
                }

                $avgScore = round(array_sum($competencyScores) / count($competencyScores), 2);

                CbweRating::create([
                    'application_id' => $app->id,
                    'evaluator_id' => $evaluator->id,
                    'competency_scores' => $competencyScores,
                    'total_rating' => $avgScore,
                    'remarks' => $avgScore >= 3 ? 'Competent in required competencies.' : 'Needs improvement in some competencies.',
                    'locked_at' => now()->subDays(rand(1, 30)),
                    'created_at' => now()->subDays(rand(30, 60)),
                    'updated_at' => now()->subDays(rand(1, 30)),
                ]);
            }
        }
    }

    private function createBeiSchedulesAndRatings(array $applications, array $staffUsers): void
    {
        $evaluators = array_filter($staffUsers, fn($u) => $u->role === 'hrmpsb');

        foreach ($applications as $app) {
            if (!in_array($app->status, ['recommended', 'appointed', 'disqualified', 'completed'])) continue;
            if ($app->examResults()->where('exam_type', 'TWE')->whereRaw('raw_score < max_score * 0.7')->exists()) continue;
            if ($app->cbweRatings()->count() === 0) continue;

            // BEI Schedule
            InterviewSchedule::create([
                'application_id' => $app->id,
                'scheduled_at' => now()->subDays(rand(5, 30)),
                'venue' => 'CSC RO VIII Interview Room',
                'notes' => 'Panel: ' . implode(', ', array_slice(array_map(fn($u) => $u->last_name, $evaluators), 0, 3)),
                'created_at' => now()->subDays(rand(30, 60)),
                'updated_at' => now()->subDays(rand(5, 30)),
            ]);

            $competencies = Competency::whereIn('competency_group', ['Core', 'Organizational', 'Leadership'])->get();

            foreach ($evaluators as $evaluator) {
                $competencyScores = [];
                foreach ($competencies as $comp) {
                    $competencyScores[$comp->competency_key] = rand(1, 5);
                }

                $totalRating = round(array_sum($competencyScores) / count($competencyScores), 2);

                BeiRating::create([
                    'application_id' => $app->id,
                    'evaluator_id' => $evaluator->id,
                    'competency_scores' => $competencyScores,
                    'total_rating' => $totalRating,
                    'remarks' => $totalRating >= 3 ? 'Demonstrated required behavioral competencies.' : 'Needs improvement in behavioral competencies.',
                    'locked_at' => now()->subDays(rand(1, 30)),
                    'created_at' => now()->subDays(rand(30, 60)),
                    'updated_at' => now()->subDays(rand(1, 30)),
                ]);
            }
        }
    }

    private function createEoptResults(array $applications): void
    {
        foreach ($applications as $app) {
            if (!in_array($app->status, ['recommended', 'appointed', 'completed'])) continue;

            $ratings = ['very_low', 'low', 'average', 'high', 'very_high'];
            $weights = [5, 10, 50, 25, 10]; // Mostly average to high

            EoptResult::create([
                'application_id' => $app->id,
                'emotional_stability' => fake()->randomElement($ratings),
                'extraversion' => fake()->randomElement($ratings),
                'openness_to_experience' => fake()->randomElement($ratings),
                'agreeableness' => fake()->randomElement($ratings),
                'conscientiousness' => fake()->randomElement($ratings),
                'created_at' => now()->subDays(rand(1, 30)),
                'updated_at' => now()->subDays(rand(1, 30)),
            ]);
        }
    }

    private function createBackgroundChecksAndReports(array $applications, array $staffUsers): void
    {
        foreach ($applications as $app) {
            if (!in_array($app->status, ['recommended', 'appointed', 'completed'])) continue;

            // HR Background Check
            BackgroundCheck::create([
                'application_id' => $app->id,
                'checked_by' => $staffUsers['secretariat']->id,
                'employment_verified' => rand(1, 10) <= 9,
                'education_verified' => rand(1, 10) <= 9,
                'character_ref_verified' => rand(1, 10) <= 8,
                'nbi_clearance' => rand(1, 10) <= 9,
                'background_result' => 'clear',
                'remarks' => 'Background check completed. All records verified.',
                'locked_at' => now()->subDays(rand(1, 30)),
                'created_at' => now()->subDays(rand(30, 60)),
                'updated_at' => now()->subDays(rand(1, 30)),
            ]);

            // External Background Investigation Report (sometimes)
            if (rand(1, 10) <= 7) {
                BackgroundInvestigationReport::create([
                    'application_id' => $app->id,
                    'investigator_name' => fake()->name(),
                    'investigator_email' => fake()->safeEmail(),
                    'file_path' => "background-investigations/report_{$app->id}.pdf",
                    'submitted_at' => now()->subDays(rand(1, 30)),
                    'locked_at' => now()->subDays(rand(1, 30)),
                    'token' => Str::random(40),
                    'token_expires_at' => now()->addDays(30),
                    'created_at' => now()->subDays(rand(30, 60)),
                    'updated_at' => now()->subDays(rand(1, 30)),
                ]);
            }
        }
    }

    private function createDeliberations(array $applications, array $staffUsers): void
    {
        foreach ($applications as $app) {
            if (!in_array($app->status, ['recommended', 'appointed', 'not_recommended', 'completed'])) continue;

            $actions = ['endorsed', 'not_recommended'];
            $weights = [70, 30]; // 70% endorsed
            $action = fake()->randomElement($actions);

            DeliberationResult::create([
                'vacancy_id' => $app->vacancy_id,
                'application_id' => $app->id,
                'action' => $action,
                'rank' => $action === 'endorsed' ? rand(1, 5) : null,
                'decided_by' => $staffUsers['chairperson']->id,
                'remarks' => $action === 'endorsed'
                    ? 'Candidate meets all requirements and is recommended for appointment.'
                    : 'Candidate does not meet the required standards for the position.',
                'locked_at' => now()->subDays(rand(1, 30)),
                'created_at' => now()->subDays(rand(30, 60)),
                'updated_at' => now()->subDays(rand(1, 30)),
            ]);

            // Update application status based on deliberation
            if ($action === 'endorsed') {
                $app->update(['status' => 'recommended']);
            } else {
                $app->update(['status' => 'not_recommended']);
            }
        }
    }

    private function createAppointingAuthorityDecisions(array $applications, array $staffUsers): void
    {
        $aaUser = $staffUsers['appointing_authority'];

        foreach ($applications as $app) {
            if (!in_array($app->status, ['recommended', 'appointed', 'not_recommended', 'completed'])) continue;

            $deliberation = $app->deliberationResult;
            if (!$deliberation || $deliberation->action !== 'endorsed') continue;

            // 85% appointment rate for endorsed candidates
            $appointed = rand(1, 100) <= 85;

            AppointingAuthorityDecision::create([
                'vacancy_id' => $app->vacancy_id,
                'application_id' => $app->id,
                'action' => $appointed ? 'appointed' : 'not_appointed',
                'remarks' => $appointed
                    ? 'Approved for appointment. Candidate meets all qualifications and requirements.'
                    : 'Not appointed due to organizational requirements.',
                'decided_at' => now()->subDays(rand(1, 30)),
                'created_at' => now()->subDays(rand(30, 60)),
                'updated_at' => now()->subDays(rand(1, 30)),
            ]);

            if ($appointed) {
                $app->update(['status' => 'appointed']);
                $app->vacancy->update(['status' => 'filled']);
            } else {
                $app->update(['status' => 'not_appointed']);
            }
        }
    }

    private function createAnonymizationTokens(array $applications): void
    {
        foreach ($applications as $app) {
            AnonymizationToken::create([
                'application_id' => $app->id,
                'token' => 'APP-' . Str::upper(Str::random(8)),
                'created_at' => $app->submitted_at,
                'updated_at' => $app->submitted_at,
            ]);
        }
    }

    private function printSummary(array $vacancies, array $applicants, array $applications): void
    {
        if (!$this->command) return;

        $this->command->info("\n=== SAMPLE DATA SUMMARY ===");
        $this->command->info("Vacancies: " . count($vacancies));
        $this->command->info("Applicants: " . count($applicants));
        $this->command->info("Applications: " . count($applications));

        $statusCounts = [];
        foreach ($applications as $app) {
            $statusCounts[$app->status] = ($statusCounts[$app->status] ?? 0) + 1;
        }
        foreach ($statusCounts as $status => $count) {
            $this->command->info("  {$status}: {$count}");
        }

        $this->command->info("\n=== TEST ACCOUNTS ===");
        $this->command->info("Admin: admin@csc.gov.ph / Password123");
        $this->command->info("HRMPSB Users (role hrmpsb):");
        $this->command->info("  Chairperson: chairperson@csc.gov.ph / Password123");
        $this->command->info("  Secretariat: secretariat@csc.gov.ph / Password123");
        $this->command->info("  Appointing Authority: appointing-authority@csc.gov.ph / Password123");
        $this->command->info("  HR Chief: hr-chief@csc.gov.ph / Password123");
        $this->command->info("  Evaluators: evaluator1-7@csc.gov.ph / Password123");
        $this->command->info("Applicants: any email from factory / Password123");
    }
}