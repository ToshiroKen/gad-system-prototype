# Sample data (`data/*.json`)

The demo driver (`GAD_DATA_DRIVER=json`, the default on Vercel) builds a SQLite database from these files and `database/schema.sqlite.sql` once per server instance. Each file is a JSON array with one row object per line. Keys follow the table's column order and `id` is explicit.

All person names are fictional; barangay and office names are public geography and organisation names. Users, passwords and the sample numbers exist only for the demo.

**Regenerate:** `php tools/generate_sample_data.php` (optional `--out <dir>`). The output is deterministic: the generator seeds one random stream with `mt_srand(20261214)`, so the same code always writes the same bytes. Check the files with `php tests/check_json_db.php`.

Generated columns (`total_count`, `grand_*`) are written for readability. The loader skips them and SQLite recomputes them.

## `users.json` (3 rows)

Purpose: the three demo accounts (`admin`, `staff`, `viewer`). Password hashes are the README's published demo passwords.

| Column | Type |
|---|---|
| `id` | integer |
| `username`, `full_name`, `office_position`, `email`, `password_hash` | string |
| `role` | `admin`, `staff` or `viewer` |
| `is_active` | 0 or 1 |
| `last_login_at` | datetime string or null |
| `created_at`, `updated_at` | datetime string |

Example: `{"id":1,"username":"admin","full_name":"GAD Demo Administrator","office_position":"Officer-in-Charge, GAD Office (demo)","email":"admin@gad-demo.example","password_hash":"$2y$12$…","role":"admin","is_active":1,"last_login_at":null,"created_at":"2026-01-05 08:00:00","updated_at":"2026-01-05 08:00:00"}`

## `barangays.json` (40 rows)

Purpose: the team's 40 barangays. Ids and labels match `database/seed.sql`, because the upload validator checks the labels.

| Column | Type |
|---|---|
| `id`, `brgy_no` | integer |
| `brgy_name`, `label`, `district` | string |

Example: `{"id":1,"brgy_no":1,"brgy_name":"Em's Bo. N.","label":"1 - Em's Bo. N.","district":"Legazpi Poblacion"}`

## `departments.json` (25 rows)

Purpose: city government departments for the internal office module.

| Column | Type |
|---|---|
| `id`, `dept_no` | integer |
| `dept_name`, `short_code`, `sector` | string |

Example: `{"id":1,"dept_no":1,"dept_name":"City Mayor's Office (CMO)","short_code":"CMO","sector":"Executive & Legislative"}`

## `gad_categories.json` (10 rows)

Purpose: the ten repository categories (template codes `01A` to `09`), in seed order.

| Column | Type |
|---|---|
| `id`, `priority_tier` | integer |
| `code`, `name`, `sheet_name`, `source_office`, `description` | string |

Example: `{"id":1,"code":"01A","name":"Government Personnel & Workforce (Barangay)","sheet_name":"Barangay Personnel","source_office":"CHRMO / DILG / Barangay","priority_tier":1,"description":"Barangay officials, appointees, tanods, BHWs, BNS, day care workers, and COS/JO by sex"}`

## `gad_subcategories.json` (82 rows)

Purpose: the indicators inside each category. Ids follow the seed `UNION ALL` order and `sort_order` restarts at 1 in each category.

| Column | Type |
|---|---|
| `id`, `category_id`, `sort_order` | integer |
| `group_header`, `name` | string |
| `sex_mode` | `mfn` (male, female, non-binary), `female_only` or `hh_head` (household head sex) |

Example: `{"id":1,"category_id":1,"group_header":"BARANGAY OFFICIALS & APPOINTEES","name":"Elective Officials (Punong Brgy & Kagawads)","sex_mode":"mfn","sort_order":1}`

## `upload_batches.json` (8 rows)

Purpose: upload history with real template codes. Six batches are imported, one is rejected (7 validation errors) and one is a validation preview. The records of an imported batch point back to it through `batch_id`.

| Column | Type |
|---|---|
| `id`, `calendar_year`, `total_rows_read`, `valid_rows_imported`, `error_count`, `uploaded_by` | integer |
| `module` | `gad_repository`, `drrm` or `internal_office` |
| `category_code`, `file_name`, `reporting_period`, `notes` | string |
| `status` | `validated`, `imported` or `rejected` |
| `created_at` | datetime string |

Example: `{"id":1,"module":"gad_repository","category_code":"06","file_name":"06_Demographics_Population_2026.xlsx","calendar_year":2026,"reporting_period":"Annual","total_rows_read":40,"valid_rows_imported":400,"error_count":0,"status":"imported","uploaded_by":1,"notes":"Validated & committed via standardized uploader","created_at":"2026-10-06 09:42:18"}`

## `gad_records.json` (6,560 rows)

Purpose: the repository counts, sex-disaggregated: 40 barangays × 82 subcategories × years 2025 and 2026, period `Annual`. Each 2025 value is the 2026 value times a factor between 0.94 and 1.0. Rows of `female_only` subcategories have male and non-binary counts of 0. Counts follow plausible rates per barangay population (seniors about 9%, PWD about 1.5%, solo parents mostly female, VAWC victims mostly female, tanods mostly male). Male, female and non-binary counts above 100 never end in `00`.

| Column | Type |
|---|---|
| `id`, `barangay_id`, `subcategory_id`, `calendar_year` | integer |
| `reporting_period`, `remarks`, `created_at`, `updated_at` | string (`remarks` may be null) |
| `male_count`, `female_count`, `non_binary_count`, `total_count` | integer |
| `batch_id`, `encoded_by` | integer or null |

Example: `{"id":1,"barangay_id":1,"subcategory_id":1,"calendar_year":2025,"reporting_period":"Annual","male_count":5,"female_count":3,"non_binary_count":0,"total_count":8,"batch_id":null,"encoded_by":2,"remarks":null,"created_at":"2026-10-02 10:15:00","updated_at":"2026-10-02 10:15:00"}`

## `drrm_events.json` (5 rows)

Purpose: five fictional events: a typhoon evacuation (`Recovery`), a Mayon Alert Level 3 pre-emptive evacuation (`Closed`), a Yawa River flash flood (`Response`), a Mayon lahar warning (`Active Monitoring`) and an earthquake drill (`Closed`). No real storm names. Every `remarks` starts with "Sample:".

| Column | Type |
|---|---|
| `id`, `created_by` | integer |
| `disaster_name`, `disaster_type`, `alert_level`, `remarks` | string |
| `disaster_date` | date string |
| `status` | `Active Monitoring`, `Response`, `Recovery` or `Closed` |
| `created_at`, `updated_at` | datetime string |

Example: `{"id":1,"disaster_name":"Typhoon Evacuation (Signal No. 3)","disaster_type":"Typhoon","disaster_date":"2026-10-27","alert_level":"Signal No. 3","status":"Recovery","remarks":"Sample: forced evacuation of low-lying coastal barangays; relief and shelter repair ongoing.","created_by":2,"created_at":"2026-10-28 08:30:00","updated_at":"2026-10-28 08:30:00"}`

## `drrm_records.json` (376 rows)

Purpose: the eight indicators from `includes/template_registry.php` for every barangay an event affected (47 event-barangay pairs). Children, adults and seniors add up to Total Evacuees for each sex. PWDs never exceed total evacuees, and relief recipients never exceed the barangay's households.

| Column | Type |
|---|---|
| `id`, `event_id`, `barangay_id` | integer |
| `indicator_group` | `DISASTER EVACUATION (SADD)` or `RELIEF & RECOVERY (BY HH HEAD SEX)` |
| `indicator_name` | string |
| `male_count`, `female_count`, `non_binary_count`, `total_count` | integer |
| `batch_id`, `encoded_by` | integer or null |
| `created_at`, `updated_at` | datetime string |

Example: `{"id":1,"event_id":1,"barangay_id":11,"indicator_group":"DISASTER EVACUATION (SADD)","indicator_name":"Total Evacuees","male_count":397,"female_count":437,"non_binary_count":12,"total_count":846,"batch_id":5,"encoded_by":2,"created_at":"2026-11-03 11:20:36","updated_at":"2026-11-03 11:20:36"}`

## `internal_office_records.json` (50 rows)

Purpose: the personnel complement of the 25 departments for 2025 and 2026, by employment type (permanent, co-terminous, elective, job order, contract of service) and sex. Elective seats exist only in the Mayor's Office, the Vice Mayor's Office and the Sangguniang Panlungsod. The City Health Office and the City Hospital are female-majority.

| Column | Type |
|---|---|
| `id`, `department_id`, `calendar_year` | integer |
| `reporting_period`, `remarks`, `created_at`, `updated_at` | string (`remarks` may be null) |
| `perm_*`, `coterm_*`, `elective_*`, `jo_*`, `cos_*` (each `male`, `female`, `nb`) | integer |
| `grand_male`, `grand_female`, `grand_nb`, `grand_total` | integer |
| `batch_id`, `encoded_by` | integer or null |

Example: `{"id":2,"department_id":1,"calendar_year":2026,"reporting_period":"Annual","perm_male":19,"perm_female":19,"perm_nb":0,"coterm_male":1,"coterm_female":1,"coterm_nb":0,"elective_male":1,"elective_female":0,"elective_nb":0,"jo_male":4,"jo_female":4,"jo_nb":0,"cos_male":3,"cos_female":3,"cos_nb":0,"grand_male":28,"grand_female":27,"grand_nb":0,"grand_total":55,"batch_id":4,"encoded_by":1,"remarks":null,"created_at":"2026-10-20 16:12:44","updated_at":"2026-10-20 16:12:44"}`

## `audit_logs.json` (30 rows)

Purpose: sample activity from October to December 2026 by `admin` and `staff`: logins, uploads, record saves, event creation and exports. IP addresses use the documentation range `192.0.2.0/24`.

| Column | Type |
|---|---|
| `id`, `user_id` | integer |
| `username`, `action`, `module`, `details`, `ip_address` | string |
| `created_at` | datetime string |

Example: `{"id":1,"user_id":1,"username":"admin","action":"LOGIN_SUCCESS","module":"auth","details":"User logged in (admin)","ip_address":"192.0.2.17","created_at":"2026-10-06 09:30:12"}`
