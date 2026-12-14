<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

/**
 * Writes the fictional sample data files that the JSON driver loads.
 *
 * Usage: php tools/generate_sample_data.php [--out <dir>]
 *
 * Output is deterministic: same input, same bytes. Each file is a JSON array
 * with one compact row object per line, keys in schema column order.
 * Reference rows (barangays, departments, categories, subcategories) are ported
 * from database/seed.sql in seed order, so ids match the MySQL seed.
 * Record rows come from one seeded random stream (mt_srand), so the bytes never change.
 * All person names are fictional; barangay and office names are public geography.
 */

const TABLE_FILES = [
    'users',
    'barangays',
    'departments',
    'gad_categories',
    'gad_subcategories',
    'upload_batches',
    'gad_records',
    'drrm_events',
    'drrm_records',
    'internal_office_records',
    'audit_logs',
];

const SEED_TIMESTAMP = '2026-01-05 08:00:00';
const RECORD_SEED = 20261214;
const RECORD_TIMESTAMPS = [2025 => '2026-10-02 10:15:00', 2026 => '2026-10-09 10:15:00'];

require_once dirname(__DIR__) . '/includes/template_registry.php';

/** Password hashes are the README's published demo passwords (database/seed.sql). */
function sample_users(): array
{
    $users = [
        ['admin', 'GAD Demo Administrator', 'Officer-in-Charge, GAD Office (demo)', 'admin@gad-demo.example', '$2y$12$ObcD.aBaGWrtp.XOWN.cJ./AkMzhpE0oA4Fn34Tms44HgIrJyyXtG', 'admin'],
        ['staff', 'GAD Demo Encoder', 'GAD Section Technical Staff (demo)', 'staff@gad-demo.example', '$2y$12$Rsi/ZRNqENah6MyiN5yqYewdG2NvmeqmGvwq84G.PHZv84Jhs6qSa', 'staff'],
        ['viewer', 'Demo Research Viewer', 'External Researcher (demo)', 'viewer@gad-demo.example', '$2y$12$RLJyG8.Jl7lKtAhPsWKleeXrwG5/YyjVbLilfyxphkO3D2N/8DCim', 'viewer'],
    ];

    $rows = [];
    foreach ($users as $index => [$username, $fullName, $position, $email, $hash, $role]) {
        $rows[] = [
            'id' => $index + 1,
            'username' => $username,
            'full_name' => $fullName,
            'office_position' => $position,
            'email' => $email,
            'password_hash' => $hash,
            'role' => $role,
            'is_active' => 1,
            'last_login_at' => null,
            'created_at' => SEED_TIMESTAMP,
            'updated_at' => SEED_TIMESTAMP,
        ];
    }
    return $rows;
}

function sample_barangays(): array
{
    $legazpiPoblacion = 'Legazpi Poblacion';
    $oldAlbay = 'Old Albay District';
    $port = 'Legazpi Port District';
    $barangays = [
        [1, "Em's Bo. N.", $legazpiPoblacion], [2, "Em's Bo. S.", $legazpiPoblacion], [3, "Em's Bo. E.", $legazpiPoblacion],
        [4, 'Sagpon', $oldAlbay], [5, 'Sagmin', $oldAlbay], [6, 'Bañadero', $oldAlbay], [7, 'Baño', $oldAlbay],
        [8, 'Bagumbayan', $oldAlbay], [9, 'Pinaric', $oldAlbay], [10, 'Cabugao', $oldAlbay],
        [11, 'Maoyod', $port], [12, 'Tula-Tula', $port],
        [13, 'Ilawod West', $oldAlbay], [14, 'Ilawod', $oldAlbay], [15, 'Ilawod East', $oldAlbay],
        [16, 'Washington Drive', $oldAlbay], [17, 'Rizal St. Ilawod', $oldAlbay],
        [18, 'Cabangan West', $port], [19, 'Cabangan', $port], [20, 'Cabangan East', $port],
        [21, 'Binanuahan East', $port], [22, 'Binanuahan West', $port], [23, 'Imperial Court', $port],
        [24, 'Rizal St.', $port], [25, 'Lapu-Lapu', $port], [26, 'Dinagaan', $port],
        [27, 'Victory Village South', $port], [28, 'Victory Village North', $port], [29, 'Sabang', $port],
        [30, 'Pigcale', $port], [31, 'Baybay', $port], [32, 'San Roque', $port], [33, 'PNR/Looban', $port],
        [34, 'Oro Site', $port], [35, 'Tinago', $port], [36, 'Capantawan', $port], [37, 'Bitano', $port],
        [38, 'Gogon', $port], [39, 'Bonot', $port], [40, 'Cruzada', $port],
    ];

    $rows = [];
    foreach ($barangays as [$number, $name, $district]) {
        $rows[] = [
            'id' => $number,
            'brgy_no' => $number,
            'brgy_name' => $name,
            'label' => "{$number} - {$name}",
            'district' => $district,
        ];
    }
    return $rows;
}

function sample_departments(): array
{
    $executive = 'Executive & Legislative';
    $fiscal = 'Planning & Fiscal';
    $support = 'Administrative & Support';
    $safety = 'Public Safety & DRRM';
    $economic = 'Economic & Regulatory';
    $infrastructure = 'Infrastructure & Environment';
    $health = 'Health & Social Services';
    $departments = [
        [1, "City Mayor's Office (CMO)", 'CMO', $executive],
        [2, 'Office of the Vice Mayor (VMO)', 'VMO', $executive],
        [3, "City Administrator's Office", 'CAdmin', $executive],
        [4, 'City Legal Office', 'CLO', $executive],
        [5, 'Office of the Sangguniang Panlungsod (SP)', 'SP', $executive],
        [6, 'City Planning and Development Office (CPDO)', 'CPDO', $fiscal],
        [7, 'City Human Resource Management Office (CHRMO)', 'CHRMO', $support],
        [8, 'City Budget Office', 'CBO', $fiscal],
        [9, "City Accountant's Office", 'CAccO', $fiscal],
        [10, 'City General Services Office (CGSO)', 'CGSO', $support],
        [11, 'City Disaster Risk Reduction and Management Office (CDRRMO)', 'CDRRMO', $safety],
        [12, 'Information Technology Division (ITD)', 'ITD', $support],
        [13, "City Treasurer's Office (CTO)", 'CTO', $fiscal],
        [14, "City Assessor's Office", 'CAssO', $fiscal],
        [15, 'Business Permits and Licensing Office (BPLO)', 'BPLO', $economic],
        [16, 'Economic & Investment Promotions Division', 'EIPD', $economic],
        [17, "City Engineer's Office (CEO)", 'CEO', $infrastructure],
        [18, 'Office of the City Environment and Natural Resources (City ENRO)', 'ENRO', $infrastructure],
        [19, 'City Health Office (CHO)', 'CHO', $health],
        [20, 'Legazpi City Hospital', 'LCH', $health],
        [21, 'City Social Welfare and Development Office (CSWDO)', 'CSWDO', $health],
        [22, 'Public Employment Service Office (PESO)', 'PESO', $economic],
        [23, "Civil Registrar's Office", 'CCRO', $health],
        [24, 'Office of the Senior Citizens Affairs (OSCA)', 'OSCA', $health],
        [25, 'Gender and Development (GAD) Division', 'GAD', $health],
    ];

    $rows = [];
    foreach ($departments as [$number, $name, $code, $sector]) {
        $rows[] = [
            'id' => $number,
            'dept_no' => $number,
            'dept_name' => $name,
            'short_code' => $code,
            'sector' => $sector,
        ];
    }
    return $rows;
}

/** Seed order: category ids are 1..10 in this order. */
function category_definitions(): array
{
    return [
        ['01A', 'Government Personnel & Workforce (Barangay)', 'Barangay Personnel', 'CHRMO / DILG / Barangay', 1, 'Barangay officials, appointees, tanods, BHWs, BNS, day care workers, and COS/JO by sex'],
        ['01B', 'City Government Workforce by Residence', 'City Dept Workforce', 'CHRMO', 1, 'City government employees resident distribution by barangay and sex'],
        ['02', 'Civil Registration & Vital Statistics', 'Vital Statistics', 'Office of the City Civil Registrar', 1, 'Registered births, deaths, fetal deaths, marriage applications, adoptions, and nullity petitions'],
        ['03', 'Maternal and Child Health', 'Maternal & Child Health', 'City Hospital / City Health Office', 1, 'Maternal age admissions, delivery types, child nutrition status, and immunization'],
        ['04', 'Social Welfare Programs (CSWDO)', 'CSWDO Accomplishments', 'City Social Welfare and Development Office', 1, 'ECCD day care, supplemental feeding, Sulong Dunong youth scholarships, and certifications'],
        ['05', 'Household Infrastructure & Basic Services', 'Sanitation & Water Access', 'City Health Office', 3, 'Toilet and water supply facilities disaggregated by sex of household head'],
        ['06', 'Demographics and Population Profile', 'Demographics by Barangay', 'CPDO / PSA / Barangay', 2, 'Total population, household heads, voters, age cohorts, PWDs, solo parents, and 4Ps'],
        ['07', 'Education, Literacy, and Skills Training', 'Education & Literacy', 'DepEd / TESDA / LGU', 2, 'Basic & tertiary enrollment, OSCY, ALS, drop-outs, TVET trainees, and scholarships'],
        ['08', 'Employment and Economic Participation', 'Employment & Economy', 'PESO / BPLO', 2, 'Labor force status, formal/informal/agri/OFW workers, MSME owners, and livelihood aid'],
        ['09', 'Peace, Security, and Gender-Based Violence', 'VAWC & Protection', 'CSWDO / PNP-WCPD / Barangay VAW Desk', 2, 'Reported VAWC victims by offense type, perpetrators, BPOs, shelter, and support services'],
    ];
}

function sample_categories(): array
{
    $rows = [];
    foreach (category_definitions() as $index => [$code, $name, $sheet, $office, $tier, $description]) {
        $rows[] = [
            'id' => $index + 1,
            'code' => $code,
            'name' => $name,
            'sheet_name' => $sheet,
            'source_office' => $office,
            'priority_tier' => $tier,
            'description' => $description,
        ];
    }
    return $rows;
}

/**
 * Seed order (database/seed.sql UNION ALL order): subcategory ids are 1..82.
 * sort_order restarts at 1 in each category. The optional 4th value is sex_mode (default 'mfn').
 */
function subcategory_definitions(): array
{
    return [
        ['01A', 'BARANGAY OFFICIALS & APPOINTEES', 'Elective Officials (Punong Brgy & Kagawads)'],
        ['01A', 'BARANGAY OFFICIALS & APPOINTEES', 'Sangguniang Kabataan (SK) Officials'],
        ['01A', 'BARANGAY OFFICIALS & APPOINTEES', 'Barangay Secretary & Treasurer'],
        ['01A', 'BARANGAY WORKFORCE & SERVICE WORKERS', 'Barangay Tanods / Peacekeepers'],
        ['01A', 'BARANGAY WORKFORCE & SERVICE WORKERS', 'Barangay Health Workers (BHW)'],
        ['01A', 'BARANGAY WORKFORCE & SERVICE WORKERS', 'Barangay Nutrition Scholars (BNS)'],
        ['01A', 'BARANGAY WORKFORCE & SERVICE WORKERS', 'Day Care / Child Dev. Workers'],
        ['01A', 'BARANGAY WORKFORCE & SERVICE WORKERS', 'Contract of Service / Job Order'],
        ['01B', 'CITY GOVERNMENT EMPLOYEES (CHRMO)', 'Permanent Employees'],
        ['01B', 'CITY GOVERNMENT EMPLOYEES (CHRMO)', 'Co-Terminous Employees'],
        ['01B', 'CITY GOVERNMENT EMPLOYEES (CHRMO)', 'Elective City Officials'],
        ['01B', 'CITY GOVERNMENT EMPLOYEES (CHRMO)', 'Job Order (JO) Employees'],
        ['01B', 'CITY GOVERNMENT EMPLOYEES (CHRMO)', 'Contract of Service (COS) Workers'],
        ['02', 'BIRTH & DEATH REGISTRATION', 'Registered Live Births'],
        ['02', 'BIRTH & DEATH REGISTRATION', 'Registered Deaths'],
        ['02', 'BIRTH & DEATH REGISTRATION', 'Registered Fetal Deaths'],
        ['02', 'MARRIAGE APPLICATION (BY AGE)', 'Applicants 18-20 yrs old'],
        ['02', 'MARRIAGE APPLICATION (BY AGE)', 'Applicants 21-24 yrs old'],
        ['02', 'MARRIAGE APPLICATION (BY AGE)', 'Applicants 25+ yrs old'],
        ['02', 'SPECIAL REGISTRATION & CASES', 'Child Adoption Petitioners'],
        ['02', 'SPECIAL REGISTRATION & CASES', 'Nullity of Marriage Petitioners'],
        ['03', 'MATERNAL ADMISSIONS & DELIVERIES', 'Teen Mothers (10-14 yrs)', 'female_only'],
        ['03', 'MATERNAL ADMISSIONS & DELIVERIES', 'Adolescent Mothers (15-19 yrs)', 'female_only'],
        ['03', 'MATERNAL ADMISSIONS & DELIVERIES', 'Adult Mothers (20-49 yrs)', 'female_only'],
        ['03', 'MATERNAL ADMISSIONS & DELIVERIES', 'Normal Deliveries (NSD)'],
        ['03', 'MATERNAL ADMISSIONS & DELIVERIES', 'Caesarean Sections (CS)'],
        ['03', 'CHILD NUTRITION & HEALTH STATUS', 'Severely Underweight Children (0-59 mos)'],
        ['03', 'CHILD NUTRITION & HEALTH STATUS', 'Stunted Children (0-59 mos)'],
        ['03', 'CHILD NUTRITION & HEALTH STATUS', 'Fully Immunized Children (FIC)'],
        ['04', 'EARLY CHILDHOOD CARE & DEVELOPMENT (ECCD)', 'Day Care Children Registered'],
        ['04', 'EARLY CHILDHOOD CARE & DEVELOPMENT (ECCD)', 'Supplemental Feeding Beneficiaries'],
        ['04', 'EARLY CHILDHOOD CARE & DEVELOPMENT (ECCD)', 'Children Moving-Up Completers'],
        ['04', 'YOUTH WELFARE & SCHOLARSHIPS (SULONG DUNONG)', 'OSY Educational Assistance'],
        ['04', 'YOUTH WELFARE & SCHOLARSHIPS (SULONG DUNONG)', 'Cash Assistance for Schooling'],
        ['04', 'YOUTH WELFARE & SCHOLARSHIPS (SULONG DUNONG)', 'CHED/LGU Scholarship Nominees'],
        ['04', 'COMMUNITY & WELFARE CERTIFICATIONS', 'Certificate of Indigency Issued'],
        ['04', 'COMMUNITY & WELFARE CERTIFICATIONS', 'Certificate of Guardianship Issued'],
        ['04', 'COMMUNITY & WELFARE CERTIFICATIONS', 'Pag-Asa Youth (PYAP) Members'],
        ['05', 'TOILET FACILITIES ACCESS (BY HH HEAD SEX)', 'Sanitary Toilet with Septic Tank', 'hh_head'],
        ['05', 'TOILET FACILITIES ACCESS (BY HH HEAD SEX)', 'Sanitary Toilet (No Septic)', 'hh_head'],
        ['05', 'TOILET FACILITIES ACCESS (BY HH HEAD SEX)', 'Unsanitary Toilet Facility', 'hh_head'],
        ['05', 'TOILET FACILITIES ACCESS (BY HH HEAD SEX)', 'No Toilet Facility (Open Defecation)', 'hh_head'],
        ['05', 'WATER SUPPLY ACCESS (BY HH HEAD SEX)', 'Level I: Point Source Protected', 'hh_head'],
        ['05', 'WATER SUPPLY ACCESS (BY HH HEAD SEX)', 'Level II: Communal Faucet', 'hh_head'],
        ['05', 'WATER SUPPLY ACCESS (BY HH HEAD SEX)', 'Level III: Individual Pipe Connection', 'hh_head'],
        ['05', 'WATER SUPPLY ACCESS (BY HH HEAD SEX)', 'Doubtful / Peddled Water Sources', 'hh_head'],
        ['06', 'GENERAL POPULATION', 'Total Population'],
        ['06', 'GENERAL POPULATION', 'Household Heads'],
        ['06', 'GENERAL POPULATION', 'Registered Voters'],
        ['06', 'AGE COHORTS', 'Children (0-14 yrs)'],
        ['06', 'AGE COHORTS', 'Youth (15-24 yrs)'],
        ['06', 'AGE COHORTS', 'Working Age (25-59 yrs)'],
        ['06', 'AGE COHORTS', 'Senior Citizens (60+ yrs)'],
        ['06', 'SPECIAL & VULNERABLE SECTORS', 'Persons with Disabilities (PWD)'],
        ['06', 'SPECIAL & VULNERABLE SECTORS', 'Solo Parents (RA 8972/11861)'],
        ['06', 'SPECIAL & VULNERABLE SECTORS', 'Indigent / 4Ps Beneficiaries'],
        ['07', 'BASIC EDUCATION ENROLLMENT', 'Elementary Enrollees'],
        ['07', 'BASIC EDUCATION ENROLLMENT', 'Junior High School Enrollees'],
        ['07', 'BASIC EDUCATION ENROLLMENT', 'Senior High School Enrollees'],
        ['07', 'BASIC EDUCATION ENROLLMENT', 'College / Tertiary Students'],
        ['07', 'OUT-OF-SCHOOL & ALTERNATIVE LEARNING', 'Out-of-School Children & Youth (OSCY)'],
        ['07', 'OUT-OF-SCHOOL & ALTERNATIVE LEARNING', 'Alternative Learning System (ALS)'],
        ['07', 'OUT-OF-SCHOOL & ALTERNATIVE LEARNING', 'School Leavers / Drop-Outs'],
        ['07', 'TECHNICAL-VOCATIONAL & SCHOLARSHIPS', 'TVET / TESDA Trainees'],
        ['07', 'TECHNICAL-VOCATIONAL & SCHOLARSHIPS', 'LGU Scholarship Recipients'],
        ['08', 'LABOR FORCE PARTICIPATION (15+ YRS)', 'Employed Residents'],
        ['08', 'LABOR FORCE PARTICIPATION (15+ YRS)', 'Underemployed Residents'],
        ['08', 'LABOR FORCE PARTICIPATION (15+ YRS)', 'Unemployed Residents'],
        ['08', 'ECONOMIC SECTORS & WORKER CLASS', 'Formal Sector Employees (Govt/Pvt)'],
        ['08', 'ECONOMIC SECTORS & WORKER CLASS', 'Informal Sector Workers (Vendors, etc.)'],
        ['08', 'ECONOMIC SECTORS & WORKER CLASS', 'Agriculture & Fisheries Workers'],
        ['08', 'ECONOMIC SECTORS & WORKER CLASS', 'Overseas Filipino Workers (OFWs)'],
        ['08', 'LOCAL BUSINESS & ENTREPRENEURSHIP', 'MSME Registered Business Owners'],
        ['08', 'LOCAL BUSINESS & ENTREPRENEURSHIP', 'Livelihood Assistance Recipients'],
        ['09', 'REPORTED VAWC CASES BY NATURE OF OFFENSE (VICTIMS)', 'Physical Abuse Victims'],
        ['09', 'REPORTED VAWC CASES BY NATURE OF OFFENSE (VICTIMS)', 'Psychological Abuse Victims'],
        ['09', 'REPORTED VAWC CASES BY NATURE OF OFFENSE (VICTIMS)', 'Economic Abuse Victims'],
        ['09', 'REPORTED VAWC CASES BY NATURE OF OFFENSE (VICTIMS)', 'Sexual Abuse & Harassment Victims'],
        ['09', 'PERPETRATORS & OFFENDERS', 'Reported Perpetrators'],
        ['09', 'PROTECTION ORDERS & SERVICES', 'Barangay Protection Orders (BPO) Issued'],
        ['09', 'PROTECTION ORDERS & SERVICES', 'Shelter / Safe House Referrals'],
        ['09', 'PROTECTION ORDERS & SERVICES', 'Legal / Psychosocial Support Clients'],
    ];
}

function sample_subcategories(): array
{
    $categoryIds = [];
    foreach (category_definitions() as $index => $definition) {
        $categoryIds[$definition[0]] = $index + 1;
    }

    $rows = [];
    $sortOrder = [];
    foreach (subcategory_definitions() as $index => $definition) {
        [$code, $group, $name] = $definition;
        $sortOrder[$code] = ($sortOrder[$code] ?? 0) + 1;
        $rows[] = [
            'id' => $index + 1,
            'category_id' => $categoryIds[$code],
            'group_header' => $group,
            'name' => $name,
            'sex_mode' => $definition[3] ?? 'mfn',
            'sort_order' => $sortOrder[$code],
        ];
    }
    return $rows;
}

function is_round(int $count): bool
{
    return $count > 100 && $count % 100 === 0;
}

/**
 * Nudges a round count (or, when only the total is round, the largest count) by one person at a time
 * until neither a count nor their total ends in 00 above 100. $direction -1 never raises a count.
 *
 * @param array{0: int, 1: int, 2: int} $counts
 * @return array{0: int, 1: int, 2: int}
 */
function settle_counts(array $counts, int $direction = 1): array
{
    for ($attempt = 0; $attempt < 6; $attempt++) {
        $offendingCounts = array_filter($counts, 'is_round');
        if ($offendingCounts === [] && !is_round(array_sum($counts))) {
            return $counts;
        }
        $counts[$offendingCounts === [] ? array_search(max($counts), $counts, true) : array_key_first($offendingCounts)] += $direction;
    }
    throw new RuntimeException('Cannot settle counts: ' . implode(',', $counts));
}

/**
 * Keeps age-group counts, and their totals across sexes, off round numbers by moving single
 * people between children, adults and seniors of one sex. Total evacuees per sex never change.
 */
function balance_age_rows(array $perSex): array
{
    $offends = static function (array $sexes): bool {
        foreach (['children', 'adults', 'seniors'] as $part) {
            $column = array_column($sexes, $part);
            if (array_filter([...$column, array_sum($column)], 'is_round') !== []) {
                return true;
            }
        }
        return false;
    };

    for ($radius = 0; $radius <= 4; $radius++) {
        foreach ([1, 0] as $target) {
            for ($toChildren = -$radius; $toChildren <= $radius; $toChildren++) {
                for ($toSeniors = -$radius; $toSeniors <= $radius; $toSeniors++) {
                    if (max(abs($toChildren), abs($toSeniors)) !== $radius) {
                        continue;
                    }
                    $candidate = $perSex;
                    $candidate[$target]['children'] += $toChildren;
                    $candidate[$target]['seniors'] += $toSeniors;
                    $candidate[$target]['adults'] -= $toChildren + $toSeniors;
                    if (min($candidate[$target]['children'], $candidate[$target]['adults'], $candidate[$target]['seniors']) < 0) {
                        continue;
                    }
                    if (!$offends($candidate)) {
                        return $candidate;
                    }
                }
            }
        }
    }
    throw new RuntimeException('Cannot balance age rows');
}

/** Keeps a count from ending in 00 when it is over 100; $direction -1 never raises it. */
function unround(int $count, int $direction = 1): int
{
    if ($count > 100 && $count % 100 === 0) {
        return $count + $direction * mt_rand(1, 9);
    }
    return $count;
}

/** @return array<int, array{pop: int, hh: int}> residents and households per barangay id */
function barangay_profiles(array $barangays): array
{
    $ranges = [
        'Legazpi Poblacion' => [2200, 3800],
        'Old Albay District' => [4000, 9000],
        'Legazpi Port District' => [3000, 8800],
    ];
    $profiles = [];
    foreach ($barangays as $barangay) {
        [$low, $high] = $ranges[$barangay['district']];
        $pop = unround(mt_rand($low, $high));
        $profiles[$barangay['id']] = [
            'pop' => $pop,
            'hh' => unround((int)round($pop / (mt_rand(40, 47) / 10))),
        ];
    }
    return $profiles;
}

/**
 * Subcategory name => [kind, value, female share].
 * Kinds: pop and hh (the barangay's residents / households), x (exact count),
 * a (mean count for a 6,000-resident barangay), m (per 1,000 residents),
 * h (share of households). For hh_head rows the female share is the share of female household heads.
 */
function record_rules(): array
{
    return [
        'Elective Officials (Punong Brgy & Kagawads)' => ['x', 8, 0.38],
        'Sangguniang Kabataan (SK) Officials' => ['x', 8, 0.5],
        'Barangay Secretary & Treasurer' => ['x', 2, 0.7],
        'Barangay Tanods / Peacekeepers' => ['a', 14, 0.06],
        'Barangay Health Workers (BHW)' => ['a', 10, 0.88],
        'Barangay Nutrition Scholars (BNS)' => ['x', 1, 0.95],
        'Day Care / Child Dev. Workers' => ['a', 2, 0.97],
        'Contract of Service / Job Order' => ['a', 7, 0.45],
        'Permanent Employees' => ['m', 4.5, 0.56],
        'Co-Terminous Employees' => ['m', 1.0, 0.5],
        'Elective City Officials' => ['a', 0.55, 0.35],
        'Job Order (JO) Employees' => ['m', 3.2, 0.52],
        'Contract of Service (COS) Workers' => ['m', 1.8, 0.55],
        'Registered Live Births' => ['m', 14, 0.485],
        'Registered Deaths' => ['m', 6, 0.45],
        'Registered Fetal Deaths' => ['a', 1.2, 0.48],
        'Applicants 18-20 yrs old' => ['m', 0.9, 0.55],
        'Applicants 21-24 yrs old' => ['m', 2.0, 0.5],
        'Applicants 25+ yrs old' => ['m', 2.6, 0.5],
        'Child Adoption Petitioners' => ['a', 0.5, 0.5],
        'Nullity of Marriage Petitioners' => ['a', 0.9, 0.55],
        'Teen Mothers (10-14 yrs)' => ['a', 0.5, 1.0],
        'Adolescent Mothers (15-19 yrs)' => ['m', 3.2, 1.0],
        'Adult Mothers (20-49 yrs)' => ['m', 9, 1.0],
        'Normal Deliveries (NSD)' => ['m', 6.5, 0.49],
        'Caesarean Sections (CS)' => ['m', 2.4, 0.49],
        'Severely Underweight Children (0-59 mos)' => ['m', 1.5, 0.46],
        'Stunted Children (0-59 mos)' => ['m', 6, 0.45],
        'Fully Immunized Children (FIC)' => ['m', 11, 0.49],
        'Day Care Children Registered' => ['m', 17, 0.5],
        'Supplemental Feeding Beneficiaries' => ['m', 11, 0.5],
        'Children Moving-Up Completers' => ['m', 8, 0.5],
        'OSY Educational Assistance' => ['m', 2.5, 0.45],
        'Cash Assistance for Schooling' => ['m', 6, 0.52],
        'CHED/LGU Scholarship Nominees' => ['m', 2.2, 0.58],
        'Certificate of Indigency Issued' => ['m', 14, 0.56],
        'Certificate of Guardianship Issued' => ['m', 0.5, 0.7],
        'Pag-Asa Youth (PYAP) Members' => ['m', 9, 0.5],
        'Sanitary Toilet with Septic Tank' => ['h', 0.46, 0.27],
        'Sanitary Toilet (No Septic)' => ['h', 0.38, 0.27],
        'Unsanitary Toilet Facility' => ['h', 0.11, 0.3],
        'No Toilet Facility (Open Defecation)' => ['h', 0.05, 0.33],
        'Level I: Point Source Protected' => ['h', 0.07, 0.3],
        'Level II: Communal Faucet' => ['h', 0.19, 0.28],
        'Level III: Individual Pipe Connection' => ['h', 0.7, 0.27],
        'Doubtful / Peddled Water Sources' => ['h', 0.04, 0.33],
        'Total Population' => ['pop', 0, 0.505],
        'Household Heads' => ['hh', 0, 0.27],
        'Registered Voters' => ['m', 660, 0.52],
        'Children (0-14 yrs)' => ['m', 245, 0.485],
        'Youth (15-24 yrs)' => ['m', 175, 0.49],
        'Working Age (25-59 yrs)' => ['m', 490, 0.505],
        'Senior Citizens (60+ yrs)' => ['m', 90, 0.58],
        'Persons with Disabilities (PWD)' => ['m', 15, 0.47],
        'Solo Parents (RA 8972/11861)' => ['m', 11, 0.88],
        'Indigent / 4Ps Beneficiaries' => ['m', 80, 0.52],
        'Elementary Enrollees' => ['m', 100, 0.48],
        'Junior High School Enrollees' => ['m', 55, 0.5],
        'Senior High School Enrollees' => ['m', 28, 0.53],
        'College / Tertiary Students' => ['m', 40, 0.56],
        'Out-of-School Children & Youth (OSCY)' => ['m', 18, 0.45],
        'Alternative Learning System (ALS)' => ['m', 3, 0.5],
        'School Leavers / Drop-Outs' => ['m', 5, 0.42],
        'TVET / TESDA Trainees' => ['m', 4, 0.5],
        'LGU Scholarship Recipients' => ['m', 2.4, 0.6],
        'Employed Residents' => ['m', 300, 0.4],
        'Underemployed Residents' => ['m', 28, 0.37],
        'Unemployed Residents' => ['m', 24, 0.45],
        'Formal Sector Employees (Govt/Pvt)' => ['m', 120, 0.5],
        'Informal Sector Workers (Vendors, etc.)' => ['m', 110, 0.55],
        'Agriculture & Fisheries Workers' => ['m', 14, 0.22],
        'Overseas Filipino Workers (OFWs)' => ['m', 9, 0.45],
        'MSME Registered Business Owners' => ['m', 12, 0.58],
        'Livelihood Assistance Recipients' => ['m', 7, 0.66],
        'Physical Abuse Victims' => ['m', 1.2, 0.94],
        'Psychological Abuse Victims' => ['m', 2.0, 0.96],
        'Economic Abuse Victims' => ['m', 0.7, 0.97],
        'Sexual Abuse & Harassment Victims' => ['m', 0.5, 0.93],
        'Reported Perpetrators' => ['m', 3.0, 0.06],
        'Barangay Protection Orders (BPO) Issued' => ['m', 1.6, 0.95],
        'Shelter / Safe House Referrals' => ['a', 1.5, 0.9],
        'Legal / Psychosocial Support Clients' => ['m', 1.4, 0.88],
    ];
}

function cell_total(array $rule, array $profile): int
{
    [$kind, $value] = $rule;
    return match ($kind) {
        'pop' => $profile['pop'],
        'hh' => $profile['hh'],
        'x' => (int)$value,
        'a' => (int)round($value * $profile['pop'] / 6000 * mt_rand(70, 130) / 100),
        'm' => (int)round($profile['pop'] * $value / 1000 * mt_rand(85, 115) / 100),
        'h' => (int)round($profile['hh'] * $value * mt_rand(85, 115) / 100),
    };
}

/** @return array{0: int, 1: int, 2: int} male, female, non-binary */
function split_sexes(int $total, string $sexMode, float $femaleShare): array
{
    if ($sexMode === 'female_only') {
        return [0, $total, 0];
    }
    $share = min(0.99, max(0.01, $femaleShare + mt_rand(-40, 40) / 1000));
    $nonBinary = (int)round($total * mt_rand(0, 30) / 1000);
    $female = (int)round(($total - $nonBinary) * $share);
    return [$total - $nonBinary - $female, $female, $nonBinary];
}

function sample_upload_batches(array $events): array
{
    $specs = get_template_specs();
    $entries = static fn (string $code): int => 40 * count(array_filter(
        subcategory_definitions(),
        static fn (array $definition): bool => $definition[0] === $code
    ));

    // [code, year, status, uploaded_by, created_at, rows read, valid rows, errors]
    $plan = [
        ['06', 2026, 'imported', 1, '2026-10-06 09:42:18', 40, $entries('06'), 0],
        ['03', 2026, 'imported', 2, '2026-10-08 14:05:51', 40, $entries('03'), 0],
        ['05', 2025, 'imported', 2, '2026-10-12 10:31:07', 40, $entries('05'), 0],
        ['01.1', 2026, 'imported', 1, '2026-10-20 16:12:44', 25, 25, 0],
        ['10', 2026, 'imported', 2, '2026-11-03 11:20:36', 18, count($events[0]['barangays']) * 8, 0],
        ['09', 2026, 'imported', 2, '2026-11-04 15:48:09', 40, $entries('09'), 0],
        ['08', 2026, 'rejected', 2, '2026-11-10 09:16:55', 40, 0, 7],
        ['07', 2026, 'validated', 2, '2026-12-09 13:37:22', 40, 0, 0],
    ];
    $notes = [
        'imported' => 'Validated & committed via standardized uploader',
        'rejected' => 'Rejected due to validation errors',
        'validated' => 'Validation preview only; nothing imported',
    ];

    $rows = [];
    foreach ($plan as $index => [$code, $year, $status, $uploadedBy, $createdAt, $rowsRead, $valid, $errors]) {
        $stem = pathinfo($specs[$code]['file_hint'], PATHINFO_FILENAME);
        $rows[] = [
            'id' => $index + 1,
            'module' => $specs[$code]['module'],
            'category_code' => $code,
            'file_name' => "{$stem}_{$year}.xlsx",
            'calendar_year' => $year,
            'reporting_period' => 'Annual',
            'total_rows_read' => $rowsRead,
            'valid_rows_imported' => $valid,
            'error_count' => $errors,
            'status' => $status,
            'uploaded_by' => $uploadedBy,
            'notes' => $notes[$status],
            'created_at' => $createdAt,
        ];
    }
    return $rows;
}

/** @return array<string, array{id: int, by: int, at: string}> "code|year" => batch that imported it */
function batch_links(array $batches): array
{
    $links = [];
    foreach ($batches as $batch) {
        if ($batch['status'] === 'imported') {
            $links["{$batch['category_code']}|{$batch['calendar_year']}"] = [
                'id' => $batch['id'],
                'by' => $batch['uploaded_by'],
                'at' => $batch['created_at'],
            ];
        }
    }
    return $links;
}

function sample_gad_records(array $barangays, array $subcategories, array $batches): array
{
    $profiles = barangay_profiles($barangays);
    $rules = record_rules();
    $codeByCategoryId = [];
    foreach (category_definitions() as $index => $definition) {
        $codeByCategoryId[$index + 1] = $definition[0];
    }
    $links = batch_links($batches);

    $rows = [];
    foreach ($barangays as $barangay) {
        foreach ($subcategories as $subcategory) {
            $rule = $rules[$subcategory['name']]
                ?? throw new RuntimeException("No record rule for subcategory '{$subcategory['name']}'");
            $total = cell_total($rule, $profiles[$barangay['id']]);
            $current = settle_counts(split_sexes($total, $subcategory['sex_mode'], $rule[2]));
            $factor = mt_rand(940, 1000) / 1000;
            $previous = settle_counts(array_map(
                static fn (int $count): int => (int)round($count * $factor),
                $current
            ), -1);

            foreach ([2025 => $previous, 2026 => $current] as $year => [$male, $female, $nonBinary]) {
                $link = $links["{$codeByCategoryId[$subcategory['category_id']]}|{$year}"] ?? null;
                $stamp = $link['at'] ?? RECORD_TIMESTAMPS[$year];
                $rows[] = [
                    'id' => count($rows) + 1,
                    'barangay_id' => $barangay['id'],
                    'subcategory_id' => $subcategory['id'],
                    'calendar_year' => $year,
                    'reporting_period' => 'Annual',
                    'male_count' => $male,
                    'female_count' => $female,
                    'non_binary_count' => $nonBinary,
                    'total_count' => $male + $female + $nonBinary,
                    'batch_id' => $link['id'] ?? null,
                    'encoded_by' => $link['by'] ?? 2,
                    'remarks' => null,
                    'created_at' => $stamp,
                    'updated_at' => $stamp,
                ];
            }
        }
    }
    return $rows;
}

/**
 * Five fictional events. Barangay ids follow where a planner would expect impact:
 * coastal Port District for the typhoon, the northern Old Albay barangays for Mayon.
 * Rates are evacuees per 1,000 residents and relief shares of evacuated households.
 */
function drrm_event_definitions(): array
{
    return [
        [
            'id' => 1,
            'name' => 'Typhoon Evacuation (Signal No. 3)',
            'type' => 'Typhoon',
            'date' => '2026-10-27',
            'alert' => 'Signal No. 3',
            'status' => 'Recovery',
            'remarks' => 'Sample: forced evacuation of low-lying coastal barangays; relief and shelter repair ongoing.',
            'barangays' => [11, 12, 25, 26, 27, 28, 29, 30, 31, 32, 33, 34, 35, 36, 37, 38, 39, 40],
            'rate' => [60, 140],
            'relief' => [0.9, 0.3, 0.15],
        ],
        [
            'id' => 2,
            'name' => 'Mayon Alert Level 3 Pre-emptive Evacuation',
            'type' => 'Volcanic Activity',
            'date' => '2026-10-16',
            'alert' => 'Alert Level 3',
            'status' => 'Closed',
            'remarks' => 'Sample: pre-emptive evacuation of the northern barangays; all families returned home.',
            'barangays' => [4, 5, 6, 7, 8, 9, 10],
            'rate' => [30, 60],
            'relief' => [0.85, 0.0, 0.03],
        ],
        [
            'id' => 3,
            'name' => 'Yawa River Flash Flood',
            'type' => 'Flood',
            'date' => '2026-11-18',
            'alert' => 'Red Rainfall Warning',
            'status' => 'Response',
            'remarks' => 'Sample: riverside barangays evacuated after overnight rain; relief distribution in progress.',
            'barangays' => [18, 19, 20, 21, 22, 23, 24, 26],
            'rate' => [20, 50],
            'relief' => [0.88, 0.22, 0.12],
        ],
        [
            'id' => 4,
            'name' => 'Mayon Lahar Warning',
            'type' => 'Lahar',
            'date' => '2026-12-05',
            'alert' => 'Lahar Advisory',
            'status' => 'Active Monitoring',
            'remarks' => 'Sample: precautionary evacuation along the lahar channels; monitoring continues.',
            'barangays' => [6, 7, 8, 9, 10, 13, 14, 15],
            'rate' => [15, 40],
            'relief' => [0.35, 0.0, 0.0],
        ],
        [
            'id' => 5,
            'name' => 'City-wide Earthquake Drill',
            'type' => 'Earthquake',
            'date' => '2026-10-09',
            'alert' => 'Drill (no alert)',
            'status' => 'Closed',
            'remarks' => 'Sample: quarterly nationwide simultaneous drill; participants counted as evacuees.',
            'barangays' => [1, 2, 3, 16, 17, 23],
            'rate' => [5, 15],
            'relief' => [0.0, 0.0, 0.0],
        ],
    ];
}

function sample_drrm_events(array $definitions): array
{
    $rows = [];
    foreach ($definitions as $event) {
        $created = date('Y-m-d', (int)strtotime($event['date'] . ' +1 day')) . ' 08:30:00';
        $rows[] = [
            'id' => $event['id'],
            'disaster_name' => $event['name'],
            'disaster_type' => $event['type'],
            'disaster_date' => $event['date'],
            'alert_level' => $event['alert'],
            'status' => $event['status'],
            'remarks' => $event['remarks'],
            'created_by' => 2,
            'created_at' => $created,
            'updated_at' => $created,
        ];
    }
    return $rows;
}

/** Moves single people between adults and children until no part ends in 00 above 100. */
function settle_age_parts(int $children, int $adults, int $seniors): array
{
    for ($attempt = 0; $attempt < 5; $attempt++) {
        if ($children > 100 && $children % 100 === 0) {
            $children--;
            $adults++;
        } elseif ($adults > 100 && $adults % 100 === 0) {
            $adults--;
            $children++;
        } elseif ($seniors > 100 && $seniors % 100 === 0) {
            $seniors--;
            $adults++;
        } else {
            break;
        }
    }
    return [$children, $adults, $seniors];
}

function sample_drrm_records(array $definitions, array $barangays, array $batches): array
{
    $profiles = barangay_profiles($barangays);
    $indicators = get_drrm_indicators();
    $links = batch_links($batches);
    $rows = [];

    foreach ($definitions as $event) {
        $link = $links['10|2026'] ?? null;
        $linked = $event['id'] === 1 ? $link : null;
        $stamp = date('Y-m-d', (int)strtotime($event['date'] . ' +1 day')) . ' 09:10:00';
        [$foodShare, $shelterShare, $livelihoodShare] = $event['relief'];

        foreach ($event['barangays'] as $barangayId) {
            $pop = $profiles[$barangayId]['pop'];
            $evacuees = (int)round($pop * mt_rand($event['rate'][0], $event['rate'][1]) / 1000);
            $totals = settle_counts(split_sexes($evacuees, 'mfn', 0.52));
            $childShare = mt_rand(26, 36) / 100;
            $seniorShare = mt_rand(6, 12) / 100;

            $perSex = [];
            foreach ($totals as $index => $count) {
                $children = (int)round($count * $childShare);
                $seniors = (int)round($count * $seniorShare);
                [$children, $adults, $seniors] = settle_age_parts($children, $count - $children - $seniors, $seniors);
                $perSex[$index] = [
                    'total' => $count,
                    'children' => $children,
                    'adults' => $adults,
                    'seniors' => $seniors,
                    'pwd' => (int)round($count * mt_rand(10, 30) / 1000),
                ];
            }
            $perSex = balance_age_rows($perSex);
            foreach (settle_counts(array_column($perSex, 'pwd')) as $index => $pwd) {
                $perSex[$index]['pwd'] = $pwd;
            }
            $evacueeHouseholds = (int)ceil(array_sum($totals) / 4.2);

            $values = [
                'Total Evacuees' => array_column($perSex, 'total'),
                'Evacuated Children (0-17 yrs)' => array_column($perSex, 'children'),
                'Evacuated Adults (18-59 yrs)' => array_column($perSex, 'adults'),
                'Evacuated Senior Citizens (60+ yrs)' => array_column($perSex, 'seniors'),
                'Evacuated PWDs' => array_column($perSex, 'pwd'),
            ];
            $relief = [
                'Food Pack Relief Recipients' => $foodShare,
                'Shelter Repair / Cash Beneficiaries' => $shelterShare,
                'Livelihood Recovery Beneficiaries' => $livelihoodShare,
            ];
            foreach ($relief as $name => $share) {
                $households = min($evacueeHouseholds, (int)round($evacueeHouseholds * $share * mt_rand(90, 110) / 100));
                $values[$name] = settle_counts(split_sexes($households, 'hh_head', 0.3), -1);
            }

            foreach ($indicators as $indicator) {
                [$male, $female, $nonBinary] = $values[$indicator['name']];
                $rows[] = [
                    'id' => count($rows) + 1,
                    'event_id' => $event['id'],
                    'barangay_id' => $barangayId,
                    'indicator_group' => $indicator['group'],
                    'indicator_name' => $indicator['name'],
                    'male_count' => $male,
                    'female_count' => $female,
                    'non_binary_count' => $nonBinary,
                    'total_count' => $male + $female + $nonBinary,
                    'batch_id' => $linked['id'] ?? null,
                    'encoded_by' => $linked['by'] ?? 2,
                    'created_at' => $linked['at'] ?? $stamp,
                    'updated_at' => $linked['at'] ?? $stamp,
                ];
            }
        }
    }
    return $rows;
}

/** Permanent staff mean, female share, and elective seats [male, female] per department id. */
function department_profiles(): array
{
    return [
        1 => [38, 0.55, [1, 0]], 2 => [14, 0.6, [0, 1]], 3 => [18, 0.55, null], 4 => [12, 0.5, null],
        5 => [45, 0.58, [8, 5]], 6 => [32, 0.5, null], 7 => [22, 0.66, null], 8 => [14, 0.64, null],
        9 => [26, 0.68, null], 10 => [40, 0.4, null], 11 => [36, 0.38, null], 12 => [12, 0.42, null],
        13 => [52, 0.7, null], 14 => [28, 0.6, null], 15 => [24, 0.62, null], 16 => [16, 0.56, null],
        17 => [46, 0.3, null], 18 => [38, 0.42, null], 19 => [80, 0.78, null], 20 => [190, 0.74, null],
        21 => [58, 0.8, null], 22 => [14, 0.64, null], 23 => [22, 0.72, null], 24 => [8, 0.7, null],
        25 => [8, 0.88, null],
    ];
}

function sample_internal_office_records(array $departments, array $batches): array
{
    $profiles = department_profiles();
    $link = batch_links($batches)['01.1|2026'] ?? null;
    $rows = [];

    foreach ($departments as $department) {
        [$permanent, $femaleShare, $elective] = $profiles[$department['id']];
        $types = [
            'perm' => [(int)round($permanent * mt_rand(95, 105) / 100), $femaleShare],
            'coterm' => [(int)round($permanent * mt_rand(6, 14) / 100), $femaleShare - 0.04],
            'jo' => [(int)round($permanent * mt_rand(18, 32) / 100), 0.5 + ($femaleShare - 0.5) / 2],
            'cos' => [(int)round($permanent * mt_rand(12, 24) / 100), 0.5 + ($femaleShare - 0.5) / 2],
        ];
        $current = [];
        foreach ($types as $type => [$count, $share]) {
            $current[$type] = array_map(
                static fn (int $value): int => unround($value),
                split_sexes($count, 'mfn', $share)
            );
        }
        $factor = mt_rand(940, 1000) / 1000;
        $previous = array_map(
            static fn (array $sexes): array => array_map(
                static fn (int $count): int => unround((int)round($count * $factor), -1),
                $sexes
            ),
            $current
        );

        foreach ([2025 => $previous, 2026 => $current] as $year => $counts) {
            $counts['elective'] = [$elective[0] ?? 0, $elective[1] ?? 0, 0];
            $grand = [
                array_sum(array_column($counts, 0)),
                array_sum(array_column($counts, 1)),
                array_sum(array_column($counts, 2)),
            ];
            $imported = $year === 2026 && $link !== null;
            $rows[] = [
                'id' => count($rows) + 1,
                'department_id' => $department['id'],
                'calendar_year' => $year,
                'reporting_period' => 'Annual',
                'perm_male' => $counts['perm'][0],
                'perm_female' => $counts['perm'][1],
                'perm_nb' => $counts['perm'][2],
                'coterm_male' => $counts['coterm'][0],
                'coterm_female' => $counts['coterm'][1],
                'coterm_nb' => $counts['coterm'][2],
                'elective_male' => $counts['elective'][0],
                'elective_female' => $counts['elective'][1],
                'elective_nb' => $counts['elective'][2],
                'jo_male' => $counts['jo'][0],
                'jo_female' => $counts['jo'][1],
                'jo_nb' => $counts['jo'][2],
                'cos_male' => $counts['cos'][0],
                'cos_female' => $counts['cos'][1],
                'cos_nb' => $counts['cos'][2],
                'grand_male' => $grand[0],
                'grand_female' => $grand[1],
                'grand_nb' => $grand[2],
                'grand_total' => array_sum($grand),
                'batch_id' => $imported ? $link['id'] : null,
                'encoded_by' => $imported ? $link['by'] : 2,
                'remarks' => null,
                'created_at' => $imported ? $link['at'] : RECORD_TIMESTAMPS[$year],
                'updated_at' => $imported ? $link['at'] : RECORD_TIMESTAMPS[$year],
            ];
        }
    }
    return $rows;
}

function sample_audit_logs(array $batches, array $events): array
{
    $usernames = [1 => 'admin', 2 => 'staff'];
    $entries = [];

    foreach ($batches as $batch) {
        $label = "{$batch['file_name']} ({$batch['category_code']})";
        if ($batch['status'] === 'imported') {
            $entries[] = [$batch['created_at'], $batch['uploaded_by'], 'UPLOAD_IMPORTED', $batch['module'],
                "Imported {$label}: {$batch['valid_rows_imported']} entries"];
        } elseif ($batch['status'] === 'rejected') {
            $entries[] = [$batch['created_at'], $batch['uploaded_by'], 'UPLOAD_REJECTED', 'upload',
                "Rejected {$label} with {$batch['error_count']} validation error(s)"];
        }
    }
    foreach ($events as $event) {
        $entries[] = [$event['created_at'], 2, 'CREATE_DRRM_EVENT', 'drrm',
            "Created DRRM event id={$event['id']} ({$event['disaster_name']})"];
    }

    $logins = [
        ['2026-10-06 09:30:12', 1], ['2026-10-08 14:00:40', 2], ['2026-10-20 16:05:03', 1], ['2026-11-03 11:10:27', 2],
        ['2026-11-18 08:45:51', 2], ['2026-12-01 10:02:19', 1], ['2026-12-09 13:30:08', 2], ['2026-12-12 09:15:34', 1],
    ];
    foreach ($logins as [$at, $userId]) {
        $entries[] = [$at, $userId, 'LOGIN_SUCCESS', 'auth', 'User logged in (' . $usernames[$userId] . ')'];
    }
    $entries[] = ['2026-12-12 11:42:50', 1, 'LOGOUT', 'auth', 'User signed out'];

    $saves = [
        ['2026-10-09 10:48:21', 2, 'UPSERT_RECORD', 'repository', 'Saved record for brgy_id=12, subcat_id=55, year=2026'],
        ['2026-10-30 15:22:37', 2, 'UPSERT_RECORD', 'repository', 'Saved record for brgy_id=31, subcat_id=71, year=2026'],
        ['2026-11-19 10:05:14', 2, 'UPSERT_RECORD', 'repository', 'Saved record for brgy_id=21, subcat_id=47, year=2026'],
        ['2026-12-02 14:36:02', 2, 'UPSERT_RECORD', 'repository', 'Saved record for brgy_id=8, subcat_id=62, year=2026'],
        ['2026-11-19 11:12:45', 2, 'UPSERT_DRRM_RECORD', 'drrm', 'Saved DRRM record event=3, brgy=21, ind=Evacuated PWDs'],
        ['2026-12-06 09:20:16', 2, 'UPSERT_DRRM_RECORD', 'drrm', 'Saved DRRM record event=4, brgy=9, ind=Total Evacuees'],
        ['2026-10-21 10:40:58', 1, 'UPSERT_INTERNAL_OFFICE', 'internal_office', 'Updated department_id=19, year=2026'],
        ['2026-12-01 10:30:41', 1, 'EXPORT_XLSX', 'reports', 'Exported executive summary XLSX report (year=2026)'],
        ['2026-12-12 09:50:29', 1, 'EXPORT_CSV', 'reports', 'Exported barangay CSV report (year=2026)'],
    ];
    $entries = array_merge($entries, $saves);

    usort($entries, static fn (array $a, array $b): int => strcmp($a[0], $b[0]));

    $rows = [];
    foreach ($entries as $index => [$at, $userId, $action, $module, $details]) {
        $rows[] = [
            'id' => $index + 1,
            'user_id' => $userId,
            'username' => $usernames[$userId],
            'action' => $action,
            'module' => $module,
            'details' => $details,
            'ip_address' => '192.0.2.' . (10 + $userId * 7 + $index % 5),
            'created_at' => $at,
        ];
    }
    return $rows;
}

function sample_tables(): array
{
    mt_srand(RECORD_SEED);

    $barangays = sample_barangays();
    $departments = sample_departments();
    $subcategories = sample_subcategories();
    $definitions = drrm_event_definitions();
    $events = sample_drrm_events($definitions);
    $batches = sample_upload_batches($definitions);

    return [
        'users' => sample_users(),
        'barangays' => $barangays,
        'departments' => $departments,
        'gad_categories' => sample_categories(),
        'gad_subcategories' => $subcategories,
        'upload_batches' => $batches,
        'gad_records' => sample_gad_records($barangays, $subcategories, $batches),
        'drrm_events' => $events,
        'drrm_records' => sample_drrm_records($definitions, $barangays, $batches),
        'internal_office_records' => sample_internal_office_records($departments, $batches),
        'audit_logs' => sample_audit_logs($batches, $events),
    ];
}

function encode_rows(array $rows): string
{
    if ($rows === []) {
        return "[]\n";
    }

    $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;
    $lines = array_map(static fn (array $row): string => json_encode($row, $flags), $rows);
    return "[\n" . implode(",\n", $lines) . "\n]\n";
}

function option_value(array $argv, string $name, string $default): string
{
    $index = array_search($name, $argv, true);
    if ($index === false) {
        return $default;
    }
    $value = $argv[$index + 1] ?? '';
    if ($value === '') {
        fwrite(STDERR, "Missing value for {$name}\n");
        exit(2);
    }
    return $value;
}

$outDir = rtrim(option_value($argv, '--out', dirname(__DIR__) . '/data'), '/');
if (!is_dir($outDir) && !mkdir($outDir, 0755, true)) {
    fwrite(STDERR, "Cannot create {$outDir}\n");
    exit(1);
}

$tables = sample_tables();
foreach (TABLE_FILES as $table) {
    $path = "{$outDir}/{$table}.json";
    if (file_put_contents($path, encode_rows($tables[$table])) === false) {
        fwrite(STDERR, "Cannot write {$path}\n");
        exit(1);
    }
}

echo 'Wrote ' . count(TABLE_FILES) . " files to {$outDir}\n";
