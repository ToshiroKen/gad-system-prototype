# Legazpi City GAD Data Repository and Reporting System (Prototype)

Web-based Gender and Development (GAD) Data Repository and Reporting System developed for the **City Government of Legazpi — Gender and Development (GAD) Section** (Team Ikigai, MSIT 632).

## Stack
- **Frontend:** HTML5, CSS3, Vanilla JavaScript (ES6+, zero external CDN dependencies — works offline)
- **Backend:** PHP 8+ (PDO / MySQLi, prepared statements, session + CSRF + RBAC)
- **Database:** MySQL 8.0 / MariaDB 10.4+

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
