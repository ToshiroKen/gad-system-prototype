<?php
declare(strict_types=1);

/**
 * Canonical Registry of Legazpi City GAD Standardized Templates
 * Matches output_folder/initial_templates/*.xlsx
 */

function get_template_specs(): array
{
    return [
        '01A' => [
            'code' => '01A',
            'module' => 'gad_repository',
            'title' => '01A — Barangay Personnel & Service Workers',
            'file_hint' => '01_Personnel_Government_Workforce.xlsx',
            'sheet_name' => 'Barangay Personnel',
            'row_type' => 'barangay',
        ],
        '01B' => [
            'code' => '01B',
            'module' => 'gad_repository',
            'title' => '01B — City Government Workforce by Residence',
            'file_hint' => '01_Personnel_Government_Workforce.xlsx',
            'sheet_name' => 'City Dept Workforce',
            'row_type' => 'barangay',
        ],
        '01.1' => [
            'code' => '01.1',
            'module' => 'internal_office',
            'title' => '01.1 — Internal Office Personnel Complement by Department',
            'file_hint' => '01.1_Personnel_Complement_Internal_Office_by_Department.xlsx',
            'sheet_name' => 'Personnel Complement',
            'row_type' => 'department',
        ],
        '02' => [
            'code' => '02',
            'module' => 'gad_repository',
            'title' => '02 — Civil Registration & Vital Statistics',
            'file_hint' => '02_Civil_Registration.xlsx',
            'sheet_name' => 'Vital Statistics',
            'row_type' => 'barangay',
        ],
        '03' => [
            'code' => '03',
            'module' => 'gad_repository',
            'title' => '03 — Maternal and Child Health',
            'file_hint' => '03_Maternal_Child_Health.xlsx',
            'sheet_name' => 'Maternal & Child Health',
            'row_type' => 'barangay',
        ],
        '04' => [
            'code' => '04',
            'module' => 'gad_repository',
            'title' => '04 — Social Welfare Programs (CSWDO)',
            'file_hint' => '04_Social_Welfare_Programs.xlsx',
            'sheet_name' => 'CSWDO Accomplishments',
            'row_type' => 'barangay',
        ],
        '05' => [
            'code' => '05',
            'module' => 'gad_repository',
            'title' => '05 — Household Infrastructure (Sanitation & Water)',
            'file_hint' => '05_Household_Infrastructure.xlsx',
            'sheet_name' => 'Sanitation & Water Access',
            'row_type' => 'barangay',
        ],
        '06' => [
            'code' => '06',
            'module' => 'gad_repository',
            'title' => '06 — Demographics and Population Profile',
            'file_hint' => '06_Demographics_Population.xlsx',
            'sheet_name' => 'Demographics by Barangay',
            'row_type' => 'barangay',
        ],
        '07' => [
            'code' => '07',
            'module' => 'gad_repository',
            'title' => '07 — Education, Literacy, and Skills Training',
            'file_hint' => '07_Education_Literacy.xlsx',
            'sheet_name' => 'Education & Literacy',
            'row_type' => 'barangay',
        ],
        '08' => [
            'code' => '08',
            'module' => 'gad_repository',
            'title' => '08 — Employment and Economic Participation',
            'file_hint' => '08_Employment_Economic.xlsx',
            'sheet_name' => 'Employment & Economy',
            'row_type' => 'barangay',
        ],
        '09' => [
            'code' => '09',
            'module' => 'gad_repository',
            'title' => '09 — Peace, Security, and Gender-Based Violence (VAWC)',
            'file_hint' => '09_Gender_Based_Violence.xlsx',
            'sheet_name' => 'VAWC & Protection',
            'row_type' => 'barangay',
        ],
        '10' => [
            'code' => '10',
            'module' => 'drrm',
            'title' => '10 — Disaster Risk Reduction and Management (DRRM)',
            'file_hint' => '10_DRRM_Disaster.xlsx',
            'sheet_name' => 'DRRM & Evacuation',
            'row_type' => 'barangay',
        ],
    ];
}

function get_drrm_indicators(): array
{
    return [
        ['group' => 'DISASTER EVACUATION (SADD)', 'name' => 'Total Evacuees', 'sex_mode' => 'mfn'],
        ['group' => 'DISASTER EVACUATION (SADD)', 'name' => 'Evacuated Children (0-17 yrs)', 'sex_mode' => 'mfn'],
        ['group' => 'DISASTER EVACUATION (SADD)', 'name' => 'Evacuated Adults (18-59 yrs)', 'sex_mode' => 'mfn'],
        ['group' => 'DISASTER EVACUATION (SADD)', 'name' => 'Evacuated Senior Citizens (60+ yrs)', 'sex_mode' => 'mfn'],
        ['group' => 'DISASTER EVACUATION (SADD)', 'name' => 'Evacuated PWDs', 'sex_mode' => 'mfn'],
        ['group' => 'RELIEF & RECOVERY (BY HH HEAD SEX)', 'name' => 'Food Pack Relief Recipients', 'sex_mode' => 'hh_head'],
        ['group' => 'RELIEF & RECOVERY (BY HH HEAD SEX)', 'name' => 'Shelter Repair / Cash Beneficiaries', 'sex_mode' => 'hh_head'],
        ['group' => 'RELIEF & RECOVERY (BY HH HEAD SEX)', 'name' => 'Livelihood Recovery Beneficiaries', 'sex_mode' => 'hh_head'],
    ];
}
