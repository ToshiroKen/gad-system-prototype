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

/** Record tables are filled by a later step; v1 ships them empty. */
function sample_tables(): array
{
    return [
        'users' => sample_users(),
        'barangays' => sample_barangays(),
        'departments' => sample_departments(),
        'gad_categories' => sample_categories(),
        'gad_subcategories' => sample_subcategories(),
        'upload_batches' => [],
        'gad_records' => [],
        'drrm_events' => [],
        'drrm_records' => [],
        'internal_office_records' => [],
        'audit_logs' => [],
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
