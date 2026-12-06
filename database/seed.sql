-- ============================================================================
-- City Government of Legazpi - GAD Data Repository & Reporting System
-- Seed Data (Reference Lists + Anonymized Prototype Sample Data for 2026)
-- ============================================================================

USE `legazpi_gad_db`;

-- ----------------------------------------------------------------------------
-- 1. Demo Users (Passwords hashed with bcrypt)
--    admin  / LegazpiGAD@2026
--    staff  / StaffGAD@2026
--    viewer / ViewerGAD@2026
-- ----------------------------------------------------------------------------
INSERT INTO `users` (`username`, `full_name`, `office_position`, `email`, `password_hash`, `role`, `is_active`) VALUES
('admin', 'Marites N. Tagle-Pasa, DPA', 'Officer-in-Charge, GAD Office', 'gad.oic@legazpi.gov.ph', '$2y$12$ObcD.aBaGWrtp.XOWN.cJ./AkMzhpE0oA4Fn34Tms44HgIrJyyXtG', 'admin', 1),
('staff', 'GAD Data Encoder', 'GAD Section Technical Staff', 'gad.staff@legazpi.gov.ph', '$2y$12$Rsi/ZRNqENah6MyiN5yqYewdG2NvmeqmGvwq84G.PHZv84Jhs6qSa', 'staff', 1),
('viewer', 'Research & Policy Stakeholder', 'External Researcher / Inquiry Viewer', 'research.viewer@legazpi.gov.ph', '$2y$12$RLJyG8.Jl7lKtAhPsWKleeXrwG5/YyjVbLilfyxphkO3D2N/8DCim', 'viewer', 1)
ON DUPLICATE KEY UPDATE `full_name` = VALUES(`full_name`), `role` = VALUES(`role`);

-- ----------------------------------------------------------------------------
-- 2. All 40 Legazpi City Barangays (Exact labels from initial_templates)
-- ----------------------------------------------------------------------------
INSERT INTO `barangays` (`brgy_no`, `brgy_name`, `label`, `district`) VALUES
(1, 'Em''s Bo. N.', '1 - Em''s Bo. N.', 'Legazpi Poblacion'),
(2, 'Em''s Bo. S.', '2 - Em''s Bo. S.', 'Legazpi Poblacion'),
(3, 'Em''s Bo. E.', '3 - Em''s Bo. E.', 'Legazpi Poblacion'),
(4, 'Sagpon', '4 - Sagpon', 'Old Albay District'),
(5, 'Sagmin', '5 - Sagmin', 'Old Albay District'),
(6, 'Bañadero', '6 - Bañadero', 'Old Albay District'),
(7, 'Baño', '7 - Baño', 'Old Albay District'),
(8, 'Bagumbayan', '8 - Bagumbayan', 'Old Albay District'),
(9, 'Pinaric', '9 - Pinaric', 'Old Albay District'),
(10, 'Cabugao', '10 - Cabugao', 'Old Albay District'),
(11, 'Maoyod', '11 - Maoyod', 'Legazpi Port District'),
(12, 'Tula-Tula', '12 - Tula-Tula', 'Legazpi Port District'),
(13, 'Ilawod West', '13 - Ilawod West', 'Old Albay District'),
(14, 'Ilawod', '14 - Ilawod', 'Old Albay District'),
(15, 'Ilawod East', '15 - Ilawod East', 'Old Albay District'),
(16, 'Washington Drive', '16 - Washington Drive', 'Old Albay District'),
(17, 'Rizal St. Ilawod', '17 - Rizal St. Ilawod', 'Old Albay District'),
(18, 'Cabangan West', '18 - Cabangan West', 'Legazpi Port District'),
(19, 'Cabangan', '19 - Cabangan', 'Legazpi Port District'),
(20, 'Cabangan East', '20 - Cabangan East', 'Legazpi Port District'),
(21, 'Binanuahan East', '21 - Binanuahan East', 'Legazpi Port District'),
(22, 'Binanuahan West', '22 - Binanuahan West', 'Legazpi Port District'),
(23, 'Imperial Court', '23 - Imperial Court', 'Legazpi Port District'),
(24, 'Rizal St.', '24 - Rizal St.', 'Legazpi Port District'),
(25, 'Lapu-Lapu', '25 - Lapu-Lapu', 'Legazpi Port District'),
(26, 'Dinagaan', '26 - Dinagaan', 'Legazpi Port District'),
(27, 'Victory Village South', '27 - Victory Village South', 'Legazpi Port District'),
(28, 'Victory Village North', '28 - Victory Village North', 'Legazpi Port District'),
(29, 'Sabang', '29 - Sabang', 'Legazpi Port District'),
(30, 'Pigcale', '30 - Pigcale', 'Legazpi Port District'),
(31, 'Baybay', '31 - Baybay', 'Legazpi Port District'),
(32, 'San Roque', '32 - San Roque', 'Legazpi Port District'),
(33, 'PNR/Looban', '33 - PNR/Looban', 'Legazpi Port District'),
(34, 'Oro Site', '34 - Oro Site', 'Legazpi Port District'),
(35, 'Tinago', '35 - Tinago', 'Legazpi Port District'),
(36, 'Capantawan', '36 - Capantawan', 'Legazpi Port District'),
(37, 'Bitano', '37 - Bitano', 'Legazpi Port District'),
(38, 'Gogon', '38 - Gogon', 'Legazpi Port District'),
(39, 'Bonot', '39 - Bonot', 'Legazpi Port District'),
(40, 'Cruzada', '40 - Cruzada', 'Legazpi Port District')
ON DUPLICATE KEY UPDATE `brgy_name` = VALUES(`brgy_name`), `label` = VALUES(`label`);

-- ----------------------------------------------------------------------------
-- 3. All 25 City Government Departments (Internal_Office Module)
-- ----------------------------------------------------------------------------
INSERT INTO `departments` (`dept_no`, `dept_name`, `short_code`, `sector`) VALUES
(1, 'City Mayor''s Office (CMO)', 'CMO', 'Executive & Legislative'),
(2, 'Office of the Vice Mayor (VMO)', 'VMO', 'Executive & Legislative'),
(3, 'City Administrator''s Office', 'CAdmin', 'Executive & Legislative'),
(4, 'City Legal Office', 'CLO', 'Executive & Legislative'),
(5, 'Office of the Sangguniang Panlungsod (SP)', 'SP', 'Executive & Legislative'),
(6, 'City Planning and Development Office (CPDO)', 'CPDO', 'Planning & Fiscal'),
(7, 'City Human Resource Management Office (CHRMO)', 'CHRMO', 'Administrative & Support'),
(8, 'City Budget Office', 'CBO', 'Planning & Fiscal'),
(9, 'City Accountant''s Office', 'CAccO', 'Planning & Fiscal'),
(10, 'City General Services Office (CGSO)', 'CGSO', 'Administrative & Support'),
(11, 'City Disaster Risk Reduction and Management Office (CDRRMO)', 'CDRRMO', 'Public Safety & DRRM'),
(12, 'Information Technology Division (ITD)', 'ITD', 'Administrative & Support'),
(13, 'City Treasurer''s Office (CTO)', 'CTO', 'Planning & Fiscal'),
(14, 'City Assessor''s Office', 'CAssO', 'Planning & Fiscal'),
(15, 'Business Permits and Licensing Office (BPLO)', 'BPLO', 'Economic & Regulatory'),
(16, 'Economic & Investment Promotions Division', 'EIPD', 'Economic & Regulatory'),
(17, 'City Engineer''s Office (CEO)', 'CEO', 'Infrastructure & Environment'),
(18, 'Office of the City Environment and Natural Resources (City ENRO)', 'ENRO', 'Infrastructure & Environment'),
(19, 'City Health Office (CHO)', 'CHO', 'Health & Social Services'),
(20, 'Legazpi City Hospital', 'LCH', 'Health & Social Services'),
(21, 'City Social Welfare and Development Office (CSWDO)', 'CSWDO', 'Health & Social Services'),
(22, 'Public Employment Service Office (PESO)', 'PESO', 'Economic & Regulatory'),
(23, 'Civil Registrar''s Office', 'CCRO', 'Health & Social Services'),
(24, 'Office of the Senior Citizens Affairs (OSCA)', 'OSCA', 'Health & Social Services'),
(25, 'Gender and Development (GAD) Division', 'GAD', 'Health & Social Services')
ON DUPLICATE KEY UPDATE `dept_name` = VALUES(`dept_name`), `short_code` = VALUES(`short_code`);

-- ----------------------------------------------------------------------------
-- 4. GAD Categories & Subcategories (Categories 01 - 09)
-- ----------------------------------------------------------------------------
INSERT INTO `gad_categories` (`code`, `name`, `sheet_name`, `source_office`, `priority_tier`, `description`) VALUES
('01A', 'Government Personnel & Workforce (Barangay)', 'Barangay Personnel', 'CHRMO / DILG / Barangay', 1, 'Barangay officials, appointees, tanods, BHWs, BNS, day care workers, and COS/JO by sex'),
('01B', 'City Government Workforce by Residence', 'City Dept Workforce', 'CHRMO', 1, 'City government employees resident distribution by barangay and sex'),
('02', 'Civil Registration & Vital Statistics', 'Vital Statistics', 'Office of the City Civil Registrar', 1, 'Registered births, deaths, fetal deaths, marriage applications, adoptions, and nullity petitions'),
('03', 'Maternal and Child Health', 'Maternal & Child Health', 'City Hospital / City Health Office', 1, 'Maternal age admissions, delivery types, child nutrition status, and immunization'),
('04', 'Social Welfare Programs (CSWDO)', 'CSWDO Accomplishments', 'City Social Welfare and Development Office', 1, 'ECCD day care, supplemental feeding, Sulong Dunong youth scholarships, and certifications'),
('05', 'Household Infrastructure & Basic Services', 'Sanitation & Water Access', 'City Health Office', 3, 'Toilet and water supply facilities disaggregated by sex of household head'),
('06', 'Demographics and Population Profile', 'Demographics by Barangay', 'CPDO / PSA / Barangay', 2, 'Total population, household heads, voters, age cohorts, PWDs, solo parents, and 4Ps'),
('07', 'Education, Literacy, and Skills Training', 'Education & Literacy', 'DepEd / TESDA / LGU', 2, 'Basic & tertiary enrollment, OSCY, ALS, drop-outs, TVET trainees, and scholarships'),
('08', 'Employment and Economic Participation', 'Employment & Economy', 'PESO / BPLO', 2, 'Labor force status, formal/informal/agri/OFW workers, MSME owners, and livelihood aid'),
('09', 'Peace, Security, and Gender-Based Violence', 'VAWC & Protection', 'CSWDO / PNP-WCPD / Barangay VAW Desk', 2, 'Reported VAWC victims by offense type, perpetrators, BPOs, shelter, and support services')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `sheet_name` = VALUES(`sheet_name`);

-- Subcategories for 01A
INSERT INTO `gad_subcategories` (`category_id`, `group_header`, `name`, `sex_mode`, `sort_order`)
SELECT id, 'BARANGAY OFFICIALS & APPOINTEES', 'Elective Officials (Punong Brgy & Kagawads)', 'mfn', 1 FROM `gad_categories` WHERE code='01A'
UNION ALL SELECT id, 'BARANGAY OFFICIALS & APPOINTEES', 'Sangguniang Kabataan (SK) Officials', 'mfn', 2 FROM `gad_categories` WHERE code='01A'
UNION ALL SELECT id, 'BARANGAY OFFICIALS & APPOINTEES', 'Barangay Secretary & Treasurer', 'mfn', 3 FROM `gad_categories` WHERE code='01A'
UNION ALL SELECT id, 'BARANGAY WORKFORCE & SERVICE WORKERS', 'Barangay Tanods / Peacekeepers', 'mfn', 4 FROM `gad_categories` WHERE code='01A'
UNION ALL SELECT id, 'BARANGAY WORKFORCE & SERVICE WORKERS', 'Barangay Health Workers (BHW)', 'mfn', 5 FROM `gad_categories` WHERE code='01A'
UNION ALL SELECT id, 'BARANGAY WORKFORCE & SERVICE WORKERS', 'Barangay Nutrition Scholars (BNS)', 'mfn', 6 FROM `gad_categories` WHERE code='01A'
UNION ALL SELECT id, 'BARANGAY WORKFORCE & SERVICE WORKERS', 'Day Care / Child Dev. Workers', 'mfn', 7 FROM `gad_categories` WHERE code='01A'
UNION ALL SELECT id, 'BARANGAY WORKFORCE & SERVICE WORKERS', 'Contract of Service / Job Order', 'mfn', 8 FROM `gad_categories` WHERE code='01A'
-- 01B
UNION ALL SELECT id, 'CITY GOVERNMENT EMPLOYEES (CHRMO)', 'Permanent Employees', 'mfn', 1 FROM `gad_categories` WHERE code='01B'
UNION ALL SELECT id, 'CITY GOVERNMENT EMPLOYEES (CHRMO)', 'Co-Terminous Employees', 'mfn', 2 FROM `gad_categories` WHERE code='01B'
UNION ALL SELECT id, 'CITY GOVERNMENT EMPLOYEES (CHRMO)', 'Elective City Officials', 'mfn', 3 FROM `gad_categories` WHERE code='01B'
UNION ALL SELECT id, 'CITY GOVERNMENT EMPLOYEES (CHRMO)', 'Job Order (JO) Employees', 'mfn', 4 FROM `gad_categories` WHERE code='01B'
UNION ALL SELECT id, 'CITY GOVERNMENT EMPLOYEES (CHRMO)', 'Contract of Service (COS) Workers', 'mfn', 5 FROM `gad_categories` WHERE code='01B'
-- 02
UNION ALL SELECT id, 'BIRTH & DEATH REGISTRATION', 'Registered Live Births', 'mfn', 1 FROM `gad_categories` WHERE code='02'
UNION ALL SELECT id, 'BIRTH & DEATH REGISTRATION', 'Registered Deaths', 'mfn', 2 FROM `gad_categories` WHERE code='02'
UNION ALL SELECT id, 'BIRTH & DEATH REGISTRATION', 'Registered Fetal Deaths', 'mfn', 3 FROM `gad_categories` WHERE code='02'
UNION ALL SELECT id, 'MARRIAGE APPLICATION (BY AGE)', 'Applicants 18-20 yrs old', 'mfn', 4 FROM `gad_categories` WHERE code='02'
UNION ALL SELECT id, 'MARRIAGE APPLICATION (BY AGE)', 'Applicants 21-24 yrs old', 'mfn', 5 FROM `gad_categories` WHERE code='02'
UNION ALL SELECT id, 'MARRIAGE APPLICATION (BY AGE)', 'Applicants 25+ yrs old', 'mfn', 6 FROM `gad_categories` WHERE code='02'
UNION ALL SELECT id, 'SPECIAL REGISTRATION & CASES', 'Child Adoption Petitioners', 'mfn', 7 FROM `gad_categories` WHERE code='02'
UNION ALL SELECT id, 'SPECIAL REGISTRATION & CASES', 'Nullity of Marriage Petitioners', 'mfn', 8 FROM `gad_categories` WHERE code='02'
-- 03
UNION ALL SELECT id, 'MATERNAL ADMISSIONS & DELIVERIES', 'Teen Mothers (10-14 yrs)', 'female_only', 1 FROM `gad_categories` WHERE code='03'
UNION ALL SELECT id, 'MATERNAL ADMISSIONS & DELIVERIES', 'Adolescent Mothers (15-19 yrs)', 'female_only', 2 FROM `gad_categories` WHERE code='03'
UNION ALL SELECT id, 'MATERNAL ADMISSIONS & DELIVERIES', 'Adult Mothers (20-49 yrs)', 'female_only', 3 FROM `gad_categories` WHERE code='03'
UNION ALL SELECT id, 'MATERNAL ADMISSIONS & DELIVERIES', 'Normal Deliveries (NSD)', 'mfn', 4 FROM `gad_categories` WHERE code='03'
UNION ALL SELECT id, 'MATERNAL ADMISSIONS & DELIVERIES', 'Caesarean Sections (CS)', 'mfn', 5 FROM `gad_categories` WHERE code='03'
UNION ALL SELECT id, 'CHILD NUTRITION & HEALTH STATUS', 'Severely Underweight Children (0-59 mos)', 'mfn', 6 FROM `gad_categories` WHERE code='03'
UNION ALL SELECT id, 'CHILD NUTRITION & HEALTH STATUS', 'Stunted Children (0-59 mos)', 'mfn', 7 FROM `gad_categories` WHERE code='03'
UNION ALL SELECT id, 'CHILD NUTRITION & HEALTH STATUS', 'Fully Immunized Children (FIC)', 'mfn', 8 FROM `gad_categories` WHERE code='03'
-- 04
UNION ALL SELECT id, 'EARLY CHILDHOOD CARE & DEVELOPMENT (ECCD)', 'Day Care Children Registered', 'mfn', 1 FROM `gad_categories` WHERE code='04'
UNION ALL SELECT id, 'EARLY CHILDHOOD CARE & DEVELOPMENT (ECCD)', 'Supplemental Feeding Beneficiaries', 'mfn', 2 FROM `gad_categories` WHERE code='04'
UNION ALL SELECT id, 'EARLY CHILDHOOD CARE & DEVELOPMENT (ECCD)', 'Children Moving-Up Completers', 'mfn', 3 FROM `gad_categories` WHERE code='04'
UNION ALL SELECT id, 'YOUTH WELFARE & SCHOLARSHIPS (SULONG DUNONG)', 'OSY Educational Assistance', 'mfn', 4 FROM `gad_categories` WHERE code='04'
UNION ALL SELECT id, 'YOUTH WELFARE & SCHOLARSHIPS (SULONG DUNONG)', 'Cash Assistance for Schooling', 'mfn', 5 FROM `gad_categories` WHERE code='04'
UNION ALL SELECT id, 'YOUTH WELFARE & SCHOLARSHIPS (SULONG DUNONG)', 'CHED/LGU Scholarship Nominees', 'mfn', 6 FROM `gad_categories` WHERE code='04'
UNION ALL SELECT id, 'COMMUNITY & WELFARE CERTIFICATIONS', 'Certificate of Indigency Issued', 'mfn', 7 FROM `gad_categories` WHERE code='04'
UNION ALL SELECT id, 'COMMUNITY & WELFARE CERTIFICATIONS', 'Certificate of Guardianship Issued', 'mfn', 8 FROM `gad_categories` WHERE code='04'
UNION ALL SELECT id, 'COMMUNITY & WELFARE CERTIFICATIONS', 'Pag-Asa Youth (PYAP) Members', 'mfn', 9 FROM `gad_categories` WHERE code='04'
-- 05
UNION ALL SELECT id, 'TOILET FACILITIES ACCESS (BY HH HEAD SEX)', 'Sanitary Toilet with Septic Tank', 'hh_head', 1 FROM `gad_categories` WHERE code='05'
UNION ALL SELECT id, 'TOILET FACILITIES ACCESS (BY HH HEAD SEX)', 'Sanitary Toilet (No Septic)', 'hh_head', 2 FROM `gad_categories` WHERE code='05'
UNION ALL SELECT id, 'TOILET FACILITIES ACCESS (BY HH HEAD SEX)', 'Unsanitary Toilet Facility', 'hh_head', 3 FROM `gad_categories` WHERE code='05'
UNION ALL SELECT id, 'TOILET FACILITIES ACCESS (BY HH HEAD SEX)', 'No Toilet Facility (Open Defecation)', 'hh_head', 4 FROM `gad_categories` WHERE code='05'
UNION ALL SELECT id, 'WATER SUPPLY ACCESS (BY HH HEAD SEX)', 'Level I: Point Source Protected', 'hh_head', 5 FROM `gad_categories` WHERE code='05'
UNION ALL SELECT id, 'WATER SUPPLY ACCESS (BY HH HEAD SEX)', 'Level II: Communal Faucet', 'hh_head', 6 FROM `gad_categories` WHERE code='05'
UNION ALL SELECT id, 'WATER SUPPLY ACCESS (BY HH HEAD SEX)', 'Level III: Individual Pipe Connection', 'hh_head', 7 FROM `gad_categories` WHERE code='05'
UNION ALL SELECT id, 'WATER SUPPLY ACCESS (BY HH HEAD SEX)', 'Doubtful / Peddled Water Sources', 'hh_head', 8 FROM `gad_categories` WHERE code='05'
-- 06
UNION ALL SELECT id, 'GENERAL POPULATION', 'Total Population', 'mfn', 1 FROM `gad_categories` WHERE code='06'
UNION ALL SELECT id, 'GENERAL POPULATION', 'Household Heads', 'mfn', 2 FROM `gad_categories` WHERE code='06'
UNION ALL SELECT id, 'GENERAL POPULATION', 'Registered Voters', 'mfn', 3 FROM `gad_categories` WHERE code='06'
UNION ALL SELECT id, 'AGE COHORTS', 'Children (0-14 yrs)', 'mfn', 4 FROM `gad_categories` WHERE code='06'
UNION ALL SELECT id, 'AGE COHORTS', 'Youth (15-24 yrs)', 'mfn', 5 FROM `gad_categories` WHERE code='06'
UNION ALL SELECT id, 'AGE COHORTS', 'Working Age (25-59 yrs)', 'mfn', 6 FROM `gad_categories` WHERE code='06'
UNION ALL SELECT id, 'AGE COHORTS', 'Senior Citizens (60+ yrs)', 'mfn', 7 FROM `gad_categories` WHERE code='06'
UNION ALL SELECT id, 'SPECIAL & VULNERABLE SECTORS', 'Persons with Disabilities (PWD)', 'mfn', 8 FROM `gad_categories` WHERE code='06'
UNION ALL SELECT id, 'SPECIAL & VULNERABLE SECTORS', 'Solo Parents (RA 8972/11861)', 'mfn', 9 FROM `gad_categories` WHERE code='06'
UNION ALL SELECT id, 'SPECIAL & VULNERABLE SECTORS', 'Indigent / 4Ps Beneficiaries', 'mfn', 10 FROM `gad_categories` WHERE code='06'
-- 07
UNION ALL SELECT id, 'BASIC EDUCATION ENROLLMENT', 'Elementary Enrollees', 'mfn', 1 FROM `gad_categories` WHERE code='07'
UNION ALL SELECT id, 'BASIC EDUCATION ENROLLMENT', 'Junior High School Enrollees', 'mfn', 2 FROM `gad_categories` WHERE code='07'
UNION ALL SELECT id, 'BASIC EDUCATION ENROLLMENT', 'Senior High School Enrollees', 'mfn', 3 FROM `gad_categories` WHERE code='07'
UNION ALL SELECT id, 'BASIC EDUCATION ENROLLMENT', 'College / Tertiary Students', 'mfn', 4 FROM `gad_categories` WHERE code='07'
UNION ALL SELECT id, 'OUT-OF-SCHOOL & ALTERNATIVE LEARNING', 'Out-of-School Children & Youth (OSCY)', 'mfn', 5 FROM `gad_categories` WHERE code='07'
UNION ALL SELECT id, 'OUT-OF-SCHOOL & ALTERNATIVE LEARNING', 'Alternative Learning System (ALS)', 'mfn', 6 FROM `gad_categories` WHERE code='07'
UNION ALL SELECT id, 'OUT-OF-SCHOOL & ALTERNATIVE LEARNING', 'School Leavers / Drop-Outs', 'mfn', 7 FROM `gad_categories` WHERE code='07'
UNION ALL SELECT id, 'TECHNICAL-VOCATIONAL & SCHOLARSHIPS', 'TVET / TESDA Trainees', 'mfn', 8 FROM `gad_categories` WHERE code='07'
UNION ALL SELECT id, 'TECHNICAL-VOCATIONAL & SCHOLARSHIPS', 'LGU Scholarship Recipients', 'mfn', 9 FROM `gad_categories` WHERE code='07'
-- 08
UNION ALL SELECT id, 'LABOR FORCE PARTICIPATION (15+ YRS)', 'Employed Residents', 'mfn', 1 FROM `gad_categories` WHERE code='08'
UNION ALL SELECT id, 'LABOR FORCE PARTICIPATION (15+ YRS)', 'Underemployed Residents', 'mfn', 2 FROM `gad_categories` WHERE code='08'
UNION ALL SELECT id, 'LABOR FORCE PARTICIPATION (15+ YRS)', 'Unemployed Residents', 'mfn', 3 FROM `gad_categories` WHERE code='08'
UNION ALL SELECT id, 'ECONOMIC SECTORS & WORKER CLASS', 'Formal Sector Employees (Govt/Pvt)', 'mfn', 4 FROM `gad_categories` WHERE code='08'
UNION ALL SELECT id, 'ECONOMIC SECTORS & WORKER CLASS', 'Informal Sector Workers (Vendors, etc.)', 'mfn', 5 FROM `gad_categories` WHERE code='08'
UNION ALL SELECT id, 'ECONOMIC SECTORS & WORKER CLASS', 'Agriculture & Fisheries Workers', 'mfn', 6 FROM `gad_categories` WHERE code='08'
UNION ALL SELECT id, 'ECONOMIC SECTORS & WORKER CLASS', 'Overseas Filipino Workers (OFWs)', 'mfn', 7 FROM `gad_categories` WHERE code='08'
UNION ALL SELECT id, 'LOCAL BUSINESS & ENTREPRENEURSHIP', 'MSME Registered Business Owners', 'mfn', 8 FROM `gad_categories` WHERE code='08'
UNION ALL SELECT id, 'LOCAL BUSINESS & ENTREPRENEURSHIP', 'Livelihood Assistance Recipients', 'mfn', 9 FROM `gad_categories` WHERE code='08'
-- 09
UNION ALL SELECT id, 'REPORTED VAWC CASES BY NATURE OF OFFENSE (VICTIMS)', 'Physical Abuse Victims', 'mfn', 1 FROM `gad_categories` WHERE code='09'
UNION ALL SELECT id, 'REPORTED VAWC CASES BY NATURE OF OFFENSE (VICTIMS)', 'Psychological Abuse Victims', 'mfn', 2 FROM `gad_categories` WHERE code='09'
UNION ALL SELECT id, 'REPORTED VAWC CASES BY NATURE OF OFFENSE (VICTIMS)', 'Economic Abuse Victims', 'mfn', 3 FROM `gad_categories` WHERE code='09'
UNION ALL SELECT id, 'REPORTED VAWC CASES BY NATURE OF OFFENSE (VICTIMS)', 'Sexual Abuse & Harassment Victims', 'mfn', 4 FROM `gad_categories` WHERE code='09'
UNION ALL SELECT id, 'PERPETRATORS & OFFENDERS', 'Reported Perpetrators', 'mfn', 5 FROM `gad_categories` WHERE code='09'
UNION ALL SELECT id, 'PROTECTION ORDERS & SERVICES', 'Barangay Protection Orders (BPO) Issued', 'mfn', 6 FROM `gad_categories` WHERE code='09'
UNION ALL SELECT id, 'PROTECTION ORDERS & SERVICES', 'Shelter / Safe House Referrals', 'mfn', 7 FROM `gad_categories` WHERE code='09'
UNION ALL SELECT id, 'PROTECTION ORDERS & SERVICES', 'Legal / Psychosocial Support Clients', 'mfn', 8 FROM `gad_categories` WHERE code='09'
ON DUPLICATE KEY UPDATE `sort_order` = VALUES(`sort_order`);

-- ----------------------------------------------------------------------------
-- 5. Sample Anonymized Upload Batch & Repository Data (2026)
-- ----------------------------------------------------------------------------
INSERT INTO `upload_batches` (`id`, `module`, `category_code`, `file_name`, `calendar_year`, `reporting_period`, `total_rows_read`, `valid_rows_imported`, `error_count`, `status`, `uploaded_by`, `notes`) VALUES
(1, 'gad_repository', '06', '06_Demographics_Population_2026_Sample.xlsx', 2026, 'Annual', 40, 40, 0, 'imported', 1, 'Anonymized prototype sample population baseline across 40 barangays'),
(2, 'gad_repository', '01A', '01_Personnel_Government_Workforce_2026_Sample.xlsx', 2026, 'Annual', 40, 40, 0, 'imported', 2, 'Anonymized sample barangay officials and service workers'),
(3, 'internal_office', '01.1', '01.1_Personnel_Complement_Internal_Office_2026_Sample.xlsx', 2026, 'Annual', 25, 25, 0, 'imported', 1, 'Anonymized sample staffing complement across 25 city departments'),
(4, 'drrm', '10', '10_DRRM_Disaster_Sample.xlsx', 2026, 'Event', 16, 16, 0, 'imported', 2, 'Anonymized sample DRRM SADD drill/event baseline')
ON DUPLICATE KEY UPDATE `file_name` = VALUES(`file_name`);

-- Populate realistic anonymized Demographics (Category 06 -> Total Population & Senior Citizens & PWD & Solo Parents) across all 40 barangays
INSERT INTO `gad_records` (`barangay_id`, `subcategory_id`, `calendar_year`, `reporting_period`, `male_count`, `female_count`, `non_binary_count`, `batch_id`, `encoded_by`, `remarks`)
SELECT
  b.id,
  s.id,
  2026,
  'Annual',
  CASE s.name
    WHEN 'Total Population' THEN 950 + ((b.brgy_no * 73) % 1400)
    WHEN 'Senior Citizens (60+ yrs)' THEN 95 + ((b.brgy_no * 19) % 140)
    WHEN 'Persons with Disabilities (PWD)' THEN 22 + ((b.brgy_no * 7) % 35)
    WHEN 'Solo Parents (RA 8972/11861)' THEN 12 + ((b.brgy_no * 5) % 24)
    WHEN 'Indigent / 4Ps Beneficiaries' THEN 110 + ((b.brgy_no * 23) % 210)
  END,
  CASE s.name
    WHEN 'Total Population' THEN 980 + ((b.brgy_no * 79) % 1450)
    WHEN 'Senior Citizens (60+ yrs)' THEN 118 + ((b.brgy_no * 21) % 165)
    WHEN 'Persons with Disabilities (PWD)' THEN 20 + ((b.brgy_no * 6) % 32)
    WHEN 'Solo Parents (RA 8972/11861)' THEN 48 + ((b.brgy_no * 11) % 68)
    WHEN 'Indigent / 4Ps Beneficiaries' THEN 135 + ((b.brgy_no * 27) % 230)
  END,
  CASE s.name
    WHEN 'Total Population' THEN 8 + (b.brgy_no % 15)
    WHEN 'Senior Citizens (60+ yrs)' THEN 1 + (b.brgy_no % 3)
    WHEN 'Persons with Disabilities (PWD)' THEN (b.brgy_no % 3)
    WHEN 'Solo Parents (RA 8972/11861)' THEN 1 + (b.brgy_no % 4)
    WHEN 'Indigent / 4Ps Beneficiaries' THEN 2 + (b.brgy_no % 5)
  END,
  1, 1, 'Prototype sample baseline'
FROM `barangays` b
JOIN `gad_subcategories` s
JOIN `gad_categories` c ON s.category_id = c.id
WHERE c.code = '06'
  AND s.name IN ('Total Population', 'Senior Citizens (60+ yrs)', 'Persons with Disabilities (PWD)', 'Solo Parents (RA 8972/11861)', 'Indigent / 4Ps Beneficiaries')
ON DUPLICATE KEY UPDATE `male_count` = VALUES(`male_count`), `female_count` = VALUES(`female_count`), `non_binary_count` = VALUES(`non_binary_count`);

-- Sample Category 01A (Barangay Personnel) across all 40 barangays
INSERT INTO `gad_records` (`barangay_id`, `subcategory_id`, `calendar_year`, `reporting_period`, `male_count`, `female_count`, `non_binary_count`, `batch_id`, `encoded_by`, `remarks`)
SELECT
  b.id, s.id, 2026, 'Annual',
  CASE s.name
    WHEN 'Elective Officials (Punong Brgy & Kagawads)' THEN 4 + (b.brgy_no % 3)
    WHEN 'Sangguniang Kabataan (SK) Officials' THEN 4 + ((b.brgy_no + 1) % 3)
    WHEN 'Barangay Tanods / Peacekeepers' THEN 10 + (b.brgy_no % 8)
    WHEN 'Barangay Health Workers (BHW)' THEN 1 + (b.brgy_no % 2)
  END,
  CASE s.name
    WHEN 'Elective Officials (Punong Brgy & Kagawads)' THEN 2 + ((b.brgy_no + 1) % 3)
    WHEN 'Sangguniang Kabataan (SK) Officials' THEN 3 + (b.brgy_no % 3)
    WHEN 'Barangay Tanods / Peacekeepers' THEN 2 + (b.brgy_no % 4)
    WHEN 'Barangay Health Workers (BHW)' THEN 9 + (b.brgy_no % 6)
  END,
  CASE WHEN b.brgy_no % 5 = 0 THEN 1 ELSE 0 END,
  2, 2, 'Prototype sample baseline'
FROM `barangays` b
JOIN `gad_subcategories` s
JOIN `gad_categories` c ON s.category_id = c.id
WHERE c.code = '01A'
  AND s.name IN ('Elective Officials (Punong Brgy & Kagawads)', 'Sangguniang Kabataan (SK) Officials', 'Barangay Tanods / Peacekeepers', 'Barangay Health Workers (BHW)')
ON DUPLICATE KEY UPDATE `male_count` = VALUES(`male_count`), `female_count` = VALUES(`female_count`), `non_binary_count` = VALUES(`non_binary_count`);

-- Sample Category 02, 03, 04, 05, 07, 08, 09 across first 12 barangays for multi-category dashboard richness
INSERT INTO `gad_records` (`barangay_id`, `subcategory_id`, `calendar_year`, `reporting_period`, `male_count`, `female_count`, `non_binary_count`, `encoded_by`, `remarks`)
SELECT
  b.id, s.id, 2026, 'Annual',
  CASE WHEN s.sex_mode = 'female_only' THEN 0 ELSE 14 + ((b.brgy_no * 3 + s.sort_order * 5) % 45) END,
  18 + ((b.brgy_no * 4 + s.sort_order * 7) % 52),
  CASE WHEN s.sex_mode = 'female_only' THEN 0 ELSE ((b.brgy_no + s.sort_order) % 3) END,
  2, 'Prototype sample baseline'
FROM `barangays` b
JOIN `gad_subcategories` s
JOIN `gad_categories` c ON s.category_id = c.id
WHERE b.brgy_no <= 12
  AND c.code IN ('02', '03', '04', '05', '07', '08', '09')
  AND s.sort_order <= 3
ON DUPLICATE KEY UPDATE `male_count` = VALUES(`male_count`), `female_count` = VALUES(`female_count`), `non_binary_count` = VALUES(`non_binary_count`);

-- ----------------------------------------------------------------------------
-- 6. Sample Internal_Office Personnel Complement (All 25 City Departments)
-- ----------------------------------------------------------------------------
INSERT INTO `internal_office_records` (
  `department_id`, `calendar_year`, `reporting_period`,
  `perm_male`, `perm_female`, `perm_nb`,
  `coterm_male`, `coterm_female`, `coterm_nb`,
  `elective_male`, `elective_female`, `elective_nb`,
  `jo_male`, `jo_female`, `jo_nb`,
  `cos_male`, `cos_female`, `cos_nb`,
  `batch_id`, `encoded_by`, `remarks`
)
SELECT
  d.id, 2026, 'Annual',
  6 + (d.dept_no * 3) % 28,
  8 + (d.dept_no * 4) % 34,
  CASE WHEN d.dept_no % 4 = 0 THEN 1 ELSE 0 END,
  CASE WHEN d.dept_no IN (1,2,3,5) THEN 2 + (d.dept_no % 3) ELSE (d.dept_no % 2) END,
  CASE WHEN d.dept_no IN (1,2,3,5) THEN 2 + ((d.dept_no + 1) % 3) ELSE (d.dept_no % 2) END,
  0,
  CASE WHEN d.dept_no = 1 THEN 1 WHEN d.dept_no = 2 THEN 0 WHEN d.dept_no = 5 THEN 7 ELSE 0 END,
  CASE WHEN d.dept_no = 1 THEN 0 WHEN d.dept_no = 2 THEN 1 WHEN d.dept_no = 5 THEN 5 ELSE 0 END,
  0,
  5 + (d.dept_no * 5) % 26,
  6 + (d.dept_no * 4) % 24,
  CASE WHEN d.dept_no % 3 = 0 THEN 1 ELSE 0 END,
  2 + (d.dept_no * 2) % 10,
  3 + (d.dept_no * 3) % 12,
  CASE WHEN d.dept_no % 5 = 0 THEN 1 ELSE 0 END,
  3, 1, 'Anonymized prototype staffing baseline'
FROM `departments` d
ON DUPLICATE KEY UPDATE `perm_male` = VALUES(`perm_male`), `perm_female` = VALUES(`perm_female`);

-- ----------------------------------------------------------------------------
-- 7. Sample DRRM Events & Barangay SADD Evacuation / Relief Records
-- ----------------------------------------------------------------------------
INSERT INTO `drrm_events` (`id`, `disaster_name`, `disaster_type`, `disaster_date`, `alert_level`, `status`, `remarks`, `created_by`) VALUES
(1, 'Severe Tropical Storm Preparedness & Evacuation (Sample)', 'Typhoon / Flood', '2026-09-18', 'Signal No. 3', 'Recovery', 'Prototype sample typhoon SADD evacuation & relief dataset', 2),
(2, 'Mt. Mayon Alert Level 3 Pre-Emptive Evacuation (Sample)', 'Volcanic Activity', '2026-06-12', 'Alert Level 3', 'Closed', 'Prototype sample volcanic hazard pre-emptive evacuation dataset', 1)
ON DUPLICATE KEY UPDATE `disaster_name` = VALUES(`disaster_name`);

-- Event 1 records across coastal & flood-prone barangays
INSERT INTO `drrm_records` (`event_id`, `barangay_id`, `indicator_group`, `indicator_name`, `male_count`, `female_count`, `non_binary_count`, `batch_id`, `encoded_by`)
SELECT
  1, b.id, ind.grp, ind.name,
  ind.base_m + (b.brgy_no % 18),
  ind.base_f + (b.brgy_no % 21),
  ind.base_nb + (b.brgy_no % 2),
  4, 2
FROM `barangays` b
CROSS JOIN (
  SELECT 'DISASTER EVACUATION (SADD)' AS grp, 'Total Evacuees' AS name, 120 AS base_m, 134 AS base_f, 2 AS base_nb
  UNION ALL SELECT 'DISASTER EVACUATION (SADD)', 'Evacuated Children (0-17 yrs)', 42, 46, 1
  UNION ALL SELECT 'DISASTER EVACUATION (SADD)', 'Evacuated Adults (18-59 yrs)', 58, 64, 1
  UNION ALL SELECT 'DISASTER EVACUATION (SADD)', 'Evacuated Senior Citizens (60+ yrs)', 20, 24, 0
  UNION ALL SELECT 'DISASTER EVACUATION (SADD)', 'Evacuated PWDs', 7, 8, 0
  UNION ALL SELECT 'RELIEF & RECOVERY (BY HH HEAD SEX)', 'Food Pack Relief Recipients', 52, 26, 2
  UNION ALL SELECT 'RELIEF & RECOVERY (BY HH HEAD SEX)', 'Shelter Repair / Cash Beneficiaries', 18, 11, 1
  UNION ALL SELECT 'RELIEF & RECOVERY (BY HH HEAD SEX)', 'Livelihood Recovery Beneficiaries', 14, 16, 1
) ind
WHERE b.brgy_no IN (27, 28, 29, 30, 31, 32, 37, 38)
ON DUPLICATE KEY UPDATE `male_count` = VALUES(`male_count`), `female_count` = VALUES(`female_count`), `non_binary_count` = VALUES(`non_binary_count`);

-- Event 2 records across northern / Mayon-proximity barangays
INSERT INTO `drrm_records` (`event_id`, `barangay_id`, `indicator_group`, `indicator_name`, `male_count`, `female_count`, `non_binary_count`, `batch_id`, `encoded_by`)
SELECT
  2, b.id, ind.grp, ind.name,
  ind.base_m + (b.brgy_no % 14),
  ind.base_f + (b.brgy_no % 16),
  ind.base_nb,
  4, 1
FROM `barangays` b
CROSS JOIN (
  SELECT 'DISASTER EVACUATION (SADD)' AS grp, 'Total Evacuees' AS name, 95 AS base_m, 108 AS base_f, 2 AS base_nb
  UNION ALL SELECT 'DISASTER EVACUATION (SADD)', 'Evacuated Children (0-17 yrs)', 34, 38, 1
  UNION ALL SELECT 'DISASTER EVACUATION (SADD)', 'Evacuated Adults (18-59 yrs)', 44, 51, 1
  UNION ALL SELECT 'DISASTER EVACUATION (SADD)', 'Evacuated Senior Citizens (60+ yrs)', 17, 19, 0
  UNION ALL SELECT 'DISASTER EVACUATION (SADD)', 'Evacuated PWDs', 6, 7, 0
  UNION ALL SELECT 'RELIEF & RECOVERY (BY HH HEAD SEX)', 'Food Pack Relief Recipients', 44, 21, 1
) ind
WHERE b.brgy_no IN (1, 2, 3, 4, 39, 40)
ON DUPLICATE KEY UPDATE `male_count` = VALUES(`male_count`), `female_count` = VALUES(`female_count`), `non_binary_count` = VALUES(`non_binary_count`);

-- Initial Audit Log entry
INSERT INTO `audit_logs` (`user_id`, `username`, `action`, `module`, `details`, `ip_address`) VALUES
(1, 'admin', 'SYSTEM_SEED', 'admin', 'Initialized Legazpi GAD prototype database with 40 barangays, 25 departments, and anonymized sample data.', '127.0.0.1');
