# Legazpi City GAD Data Repository and Reporting System (Prototype)

Web-based Gender and Development (GAD) Data Repository and Reporting System developed for the **City Government of Legazpi — Gender and Development (GAD) Section** (Team Ikigai, MSIT 632).

## Stack
- **Frontend:** HTML5, CSS3, Vanilla JavaScript (ES6+, zero external CDN dependencies — works offline)
- **Backend:** PHP 8+ (PDO / MySQLi, prepared statements, session + CSRF + RBAC)
- **Database:** MySQL 8.0 / MariaDB 10.4+ (default). An optional JSON sample-data mode runs on SQLite with no database server; see "Run on JSON sample data" below.

## Key Features & Modules
1. **Central GAD Repository (`repository.php`)**: Search, filter, view, and manage sex-disaggregated data (`Male`, `Female`, `Non-Binary`) across all 40 Legazpi City barangays and Categories 01–09.
2. **Standardized Excel Upload & Validation (`upload.php`)**: Upload `.xlsx` workbooks matching `output_folder/initial_templates/` (or `.csv`), validate barangays/departments/headers and numeric values row-by-row before committing to MySQL, and download blank standardized templates.
3. **Separate Module — DRRM (`drrm.php`)**: Dedicated Disaster Risk Reduction and Management module tracking disaster events (typhoon, volcanic activity/Mayon, flood, etc.), Sex- and Age-Disaggregated evacuation data (SADD), and relief/recovery by household head sex across all 40 barangays.
4. **Separate Module — Internal Office (`internal_office.php`)**: Dedicated Internal Office Personnel Complement module covering all 25 City Government of Legazpi departments/offices across Permanent, Co-Terminous, Elective, Job Order, and Contract of Service categories (`01.1_Personnel_Complement_Internal_Office_by_Department.xlsx`).
5. **Interactive Dashboard (`index.php`)**: Real-time KPIs, sex distribution charts, category breakdowns, DRRM & Internal Office highlights, and top barangay comparisons.
6. **Multi-Format Reports (`reports.php`)**: View, print (print-ready official LGU layout), and export reports as genuine `.xlsx` or `.csv`.
7. **Administration, Security & Backup (`admin.php`)**: Role-based access control (`admin`, `staff`, `viewer`), user management, audit trail, and SQL/JSON database backup & restore.

## Quick Setup (Option A: Docker — Recommended)
1. Optionally copy `.env.example` to `.env` and adjust MySQL credentials or ports.
2. Start the Nginx proxy + PHP 8.3-Apache + MySQL 8.0 stack:
   ```powershell
   cd output_folder/legazpi_gad_system
   docker compose up -d --build
   ```
3. MySQL automatically initializes `database/schema.sql` and `database/seed.sql` on first boot.
4. Point your Cloudflare Tunnel at `http://localhost:8080` (or open `http://localhost:8080`). For direct SSL without Cloudflare Tunnel, see the HTTPS placeholder in `nginx/default.conf` and `docker-compose.yml`.
5. See `DOCKER_TEST_GUIDE.md` for full Docker CLI verification and troubleshooting commands.

## Quick Setup (Option B: XAMPP / Laragon / Local PHP + MySQL)
1. **Database Setup:**
   - Start MySQL / MariaDB.
   - Create and seed the database by importing `database/schema.sql` followed by `database/seed.sql` (via phpMyAdmin or MySQL CLI):
     ```sql
     SOURCE database/schema.sql;
     SOURCE database/seed.sql;
     ```
2. **Configuration:**
   - Check `config/config.php` and update `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` if your MySQL credentials differ (default: `127.0.0.1`, `legazpi_gad_db`, `root`, empty password).
3. **Run the Application:**
   - Place the `legazpi_gad_system` folder inside your web root (e.g., `C:\xampp\htdocs\legazpi_gad_system`), or run PHP's built-in server from inside `legazpi_gad_system`:
     ```powershell
     php -S localhost:8080
     ```
   - Open `http://localhost:8080` in your browser.

## Run on JSON sample data (no MySQL)
The JSON driver builds a SQLite database from `data/*.json` and `database/schema.sqlite.sql` the first time the server needs it. It needs PHP 8.1+ with `pdo_sqlite`, and no MySQL server. All people and numbers in `data/` are fictional.

1. With Docker (no local PHP needed), from the project folder:
   ```bash
   docker run --rm -e GAD_DATA_DRIVER=json -v "$PWD":/app -w /app -p 8080:8080 php:8.4-cli \
     php -d upload_max_filesize=6M -d post_max_size=8M -S 0.0.0.0:8080 api/vercel.php
   ```
2. With PHP already installed (the router script `api/vercel.php` serves every page, API and asset):
   ```bash
   GAD_DATA_DRIVER=json php -S localhost:8080 api/vercel.php
   ```
   On Windows PowerShell, run `$env:GAD_DATA_DRIVER = 'json'` first, then `php -S localhost:8080 api/vercel.php`.
3. Open `http://localhost:8080` and sign in with a demo account below.

Changes made in this mode live in a SQLite file under the system temp folder and are rebuilt from `data/*.json` whenever those files or the schema change. Treat it as sample data: it can reset.

To regenerate the sample data, run `php tools/generate_sample_data.php`. The output is deterministic. The file shapes are in `data/README.md`.

## Keep using MySQL
Nothing changes. MySQL stays the default everywhere except Vercel, so Option A (Docker) and Option B (XAMPP / Laragon / local PHP + MySQL) work exactly as before. The Docker stack also sets `GAD_DATA_DRIVER: mysql` in `docker-compose.yml`. To force MySQL anywhere, set `GAD_DATA_DRIVER=mysql`. The related variables (`GAD_DATA_DRIVER`, `GAD_SESSION_DRIVER`, `GAD_SESSION_SECRET`, `GAD_JSON_DB_PATH`) are listed in `.env.example`.

## Deploy the demo to Vercel
Live demo: https://gad-system-prototype-demo.vercel.app (sample data, changes may reset; accounts are in "Demo Accounts" below).

The demo runs on the community runtime `vercel-php@0.8.0` (PHP 8.4). `vercel.json` sends every path except `/assets/*` to one function, `api/vercel.php`, which looks the path up in a fixed list of pages and APIs and answers 404 for everything else. Source files, `data/*.json`, `config/` and `includes/` are never served directly. `.vercelignore` keeps the MySQL files, tests, tools and docs out of the upload.

1. Set the session secret once per Vercel environment. Use at least 32 random characters, for example the output of `openssl rand -hex 32`:
   ```bash
   npx vercel@50 env add GAD_SESSION_SECRET production --value "<secret>" --yes
   ```
   Vercel sets `VERCEL` itself, which switches on the JSON data driver and signed-cookie sessions. Cookie sessions refuse to run without the secret.
2. Deploy: `npx vercel@50 deploy --prod`.

Limits to know about:
- **Per-instance data.** Each serverless instance builds its own SQLite copy under `/tmp`. Saved records, uploads and audit rows live on that instance and reset when it is replaced. The site shows sample data and says so. Durable writes would need a hosted database.
- **4.5 MB upload cap.** Vercel rejects larger request bodies before PHP runs, so a bigger upload gets a Vercel error page instead of the app's JSON message.
- **No `api/php.ini`.** The runtime did not show that file applies, so none is shipped. PHP runs with the runtime's own settings and the time zone is set in `config/config.php`.
- **Fallback.** If the community runtime stops working, the project's Docker image can run on a container host instead.

## Demo lock
On the JSON driver (the Vercel demo, or any local run with `GAD_DATA_DRIVER=json`), these admin actions are refused by the server with HTTP 403 and the message "Disabled in the demo": creating a user, activating or deactivating a user, changing a role, resetting a password, the sample-data cleanup, and restoring a JSON backup. Records, DRRM, internal office and upload changes still work, and backup downloads stay available. The MySQL path has no lock.

## Client Handover Checklist
- **Official Seal / Logo:** Replace `assets/img/legazpi-seal-placeholder.svg` (or update `APP_LOGO_PATH` in `config/config.php`) with the official City Government of Legazpi / GAD seal image.
- **Remove Sample Data:** Go to **Admin & Backups → Production Handover — Sample Data Cleanup** (`admin.php`) and type `CLEANUP` to remove all prototype sample rows while preserving the 40 barangays, 25 departments, categories, and admin account (or run `database/cleanup_sample_data.sql` directly).
- **Future Refinement Note:** Generated `.xlsx` downloads from `api/upload.php?action=download_template` and `api/reports.php` use a lightweight pure-PHP writer; future refinement is planned to match the full merged-cell formatting, column widths, borders, and `=SUM()` formulas of `output_folder/initial_templates/*.xlsx`.

## Demo Accounts (Anonymized Prototype Accounts)
| Role | Username | Password | Permissions |
|---|---|---|---|
| **Admin (GAD OIC / IT Admin)** | `admin` | `LegazpiGAD@2026` | Full access, User Management, Backup/Restore, Audit Logs |
| **GAD Staff (Encoder)** | `staff` | `StaffGAD@2026` | Upload Excel/CSV, Add/Edit/Delete records, DRRM & Internal Office updates, Reports |
| **Viewer (Researcher / Stakeholder)** | `viewer` | `ViewerGAD@2026` | Read-only Dashboard, Search, View & Export/Print summary reports |
