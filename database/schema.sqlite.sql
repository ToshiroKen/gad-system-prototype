-- ============================================================================
-- City Government of Legazpi - GAD Data Repository & Reporting System
-- SQLite schema for the JSON demo driver (SQLite 3.31+).
-- Translation of database/schema.sql: same tables, column order and names,
-- unique keys, foreign keys and ON DELETE actions.
--   ENUM            -> TEXT CHECK(col IN (...))
--   INT UNSIGNED    -> INTEGER CHECK(col >= 0)
--   generated total -> GENERATED ALWAYS AS (...) STORED
--   ON UPDATE CURRENT_TIMESTAMP -> AFTER UPDATE trigger
--   defaults use Manila time (UTC+8, no DST)
--   text keys use COLLATE NOCASE to match utf8mb4_unicode_ci lookups
-- ============================================================================

CREATE TABLE users (
  id INTEGER PRIMARY KEY,
  username TEXT NOT NULL COLLATE NOCASE,
  full_name TEXT NOT NULL,
  office_position TEXT NOT NULL DEFAULT 'GAD Staff',
  email TEXT DEFAULT NULL,
  password_hash TEXT NOT NULL,
  role TEXT NOT NULL DEFAULT 'staff' CHECK (role IN ('admin', 'staff', 'viewer')),
  is_active INTEGER NOT NULL DEFAULT 1,
  last_login_at TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now', '+8 hours')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now', '+8 hours')),
  CONSTRAINT uq_users_username UNIQUE (username)
);

CREATE TABLE barangays (
  id INTEGER PRIMARY KEY,
  brgy_no INTEGER NOT NULL CHECK (brgy_no >= 0),
  brgy_name TEXT NOT NULL,
  label TEXT NOT NULL COLLATE NOCASE,
  district TEXT DEFAULT NULL,
  CONSTRAINT uq_barangay_no UNIQUE (brgy_no),
  CONSTRAINT uq_barangay_label UNIQUE (label)
);

CREATE TABLE departments (
  id INTEGER PRIMARY KEY,
  dept_no INTEGER NOT NULL CHECK (dept_no >= 0),
  dept_name TEXT NOT NULL COLLATE NOCASE,
  short_code TEXT DEFAULT NULL,
  sector TEXT DEFAULT 'Administrative & Executive',
  CONSTRAINT uq_dept_no UNIQUE (dept_no),
  CONSTRAINT uq_dept_name UNIQUE (dept_name)
);

CREATE TABLE gad_categories (
  id INTEGER PRIMARY KEY,
  code TEXT NOT NULL COLLATE NOCASE,
  name TEXT NOT NULL,
  sheet_name TEXT NOT NULL,
  source_office TEXT DEFAULT NULL,
  priority_tier INTEGER NOT NULL DEFAULT 1 CHECK (priority_tier >= 0),
  description TEXT,
  CONSTRAINT uq_category_code UNIQUE (code)
);

CREATE TABLE gad_subcategories (
  id INTEGER PRIMARY KEY,
  category_id INTEGER NOT NULL CHECK (category_id >= 0),
  group_header TEXT NOT NULL COLLATE NOCASE,
  name TEXT NOT NULL COLLATE NOCASE,
  sex_mode TEXT NOT NULL DEFAULT 'mfn' CHECK (sex_mode IN ('mfn', 'female_only', 'hh_head')),
  sort_order INTEGER NOT NULL DEFAULT 1 CHECK (sort_order >= 0),
  CONSTRAINT uq_subcat_unique UNIQUE (category_id, group_header, name),
  CONSTRAINT fk_subcat_category FOREIGN KEY (category_id) REFERENCES gad_categories (id) ON DELETE CASCADE
);

CREATE TABLE upload_batches (
  id INTEGER PRIMARY KEY,
  module TEXT NOT NULL CHECK (module IN ('gad_repository', 'drrm', 'internal_office')),
  category_code TEXT DEFAULT NULL,
  file_name TEXT NOT NULL,
  calendar_year INTEGER NOT NULL DEFAULT 2026 CHECK (calendar_year >= 0),
  reporting_period TEXT NOT NULL DEFAULT 'Annual',
  total_rows_read INTEGER NOT NULL DEFAULT 0 CHECK (total_rows_read >= 0),
  valid_rows_imported INTEGER NOT NULL DEFAULT 0 CHECK (valid_rows_imported >= 0),
  error_count INTEGER NOT NULL DEFAULT 0 CHECK (error_count >= 0),
  status TEXT NOT NULL DEFAULT 'imported' CHECK (status IN ('validated', 'imported', 'rejected')),
  uploaded_by INTEGER DEFAULT NULL CHECK (uploaded_by >= 0),
  notes TEXT,
  created_at TEXT NOT NULL DEFAULT (datetime('now', '+8 hours')),
  CONSTRAINT fk_batches_user FOREIGN KEY (uploaded_by) REFERENCES users (id) ON DELETE SET NULL
);
CREATE INDEX idx_batches_module ON upload_batches (module, calendar_year);

CREATE TABLE gad_records (
  id INTEGER PRIMARY KEY,
  barangay_id INTEGER NOT NULL CHECK (barangay_id >= 0),
  subcategory_id INTEGER NOT NULL CHECK (subcategory_id >= 0),
  calendar_year INTEGER NOT NULL DEFAULT 2026 CHECK (calendar_year >= 0),
  reporting_period TEXT NOT NULL DEFAULT 'Annual' COLLATE NOCASE,
  male_count INTEGER NOT NULL DEFAULT 0 CHECK (male_count >= 0),
  female_count INTEGER NOT NULL DEFAULT 0 CHECK (female_count >= 0),
  non_binary_count INTEGER NOT NULL DEFAULT 0 CHECK (non_binary_count >= 0),
  total_count INTEGER GENERATED ALWAYS AS (male_count + female_count + non_binary_count) STORED,
  batch_id INTEGER DEFAULT NULL CHECK (batch_id >= 0),
  encoded_by INTEGER DEFAULT NULL CHECK (encoded_by >= 0),
  remarks TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now', '+8 hours')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now', '+8 hours')),
  CONSTRAINT uq_gad_record_key UNIQUE (barangay_id, subcategory_id, calendar_year, reporting_period),
  CONSTRAINT fk_gad_barangay FOREIGN KEY (barangay_id) REFERENCES barangays (id) ON DELETE CASCADE,
  CONSTRAINT fk_gad_subcat FOREIGN KEY (subcategory_id) REFERENCES gad_subcategories (id) ON DELETE CASCADE,
  CONSTRAINT fk_gad_batch FOREIGN KEY (batch_id) REFERENCES upload_batches (id) ON DELETE SET NULL,
  CONSTRAINT fk_gad_user FOREIGN KEY (encoded_by) REFERENCES users (id) ON DELETE SET NULL
);
CREATE INDEX idx_gad_year_period ON gad_records (calendar_year, reporting_period);
CREATE INDEX idx_gad_subcat ON gad_records (subcategory_id);

CREATE TABLE drrm_events (
  id INTEGER PRIMARY KEY,
  disaster_name TEXT NOT NULL,
  disaster_type TEXT NOT NULL,
  disaster_date TEXT NOT NULL,
  alert_level TEXT DEFAULT NULL,
  status TEXT NOT NULL DEFAULT 'Closed' CHECK (status IN ('Active Monitoring', 'Response', 'Recovery', 'Closed')),
  remarks TEXT,
  created_by INTEGER DEFAULT NULL CHECK (created_by >= 0),
  created_at TEXT NOT NULL DEFAULT (datetime('now', '+8 hours')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now', '+8 hours')),
  CONSTRAINT fk_drrm_event_user FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
);
CREATE INDEX idx_drrm_event_date ON drrm_events (disaster_date);

CREATE TABLE drrm_records (
  id INTEGER PRIMARY KEY,
  event_id INTEGER NOT NULL CHECK (event_id >= 0),
  barangay_id INTEGER NOT NULL CHECK (barangay_id >= 0),
  indicator_group TEXT NOT NULL CHECK (indicator_group IN ('DISASTER EVACUATION (SADD)', 'RELIEF & RECOVERY (BY HH HEAD SEX)')),
  indicator_name TEXT NOT NULL COLLATE NOCASE,
  male_count INTEGER NOT NULL DEFAULT 0 CHECK (male_count >= 0),
  female_count INTEGER NOT NULL DEFAULT 0 CHECK (female_count >= 0),
  non_binary_count INTEGER NOT NULL DEFAULT 0 CHECK (non_binary_count >= 0),
  total_count INTEGER GENERATED ALWAYS AS (male_count + female_count + non_binary_count) STORED,
  batch_id INTEGER DEFAULT NULL CHECK (batch_id >= 0),
  encoded_by INTEGER DEFAULT NULL CHECK (encoded_by >= 0),
  created_at TEXT NOT NULL DEFAULT (datetime('now', '+8 hours')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now', '+8 hours')),
  CONSTRAINT uq_drrm_record UNIQUE (event_id, barangay_id, indicator_name),
  CONSTRAINT fk_drrm_event FOREIGN KEY (event_id) REFERENCES drrm_events (id) ON DELETE CASCADE,
  CONSTRAINT fk_drrm_barangay FOREIGN KEY (barangay_id) REFERENCES barangays (id) ON DELETE CASCADE,
  CONSTRAINT fk_drrm_batch FOREIGN KEY (batch_id) REFERENCES upload_batches (id) ON DELETE SET NULL,
  CONSTRAINT fk_drrm_user FOREIGN KEY (encoded_by) REFERENCES users (id) ON DELETE SET NULL
);
CREATE INDEX idx_drrm_brgy ON drrm_records (barangay_id);

CREATE TABLE internal_office_records (
  id INTEGER PRIMARY KEY,
  department_id INTEGER NOT NULL CHECK (department_id >= 0),
  calendar_year INTEGER NOT NULL DEFAULT 2026 CHECK (calendar_year >= 0),
  reporting_period TEXT NOT NULL DEFAULT 'Annual' COLLATE NOCASE,
  perm_male INTEGER NOT NULL DEFAULT 0 CHECK (perm_male >= 0),
  perm_female INTEGER NOT NULL DEFAULT 0 CHECK (perm_female >= 0),
  perm_nb INTEGER NOT NULL DEFAULT 0 CHECK (perm_nb >= 0),
  coterm_male INTEGER NOT NULL DEFAULT 0 CHECK (coterm_male >= 0),
  coterm_female INTEGER NOT NULL DEFAULT 0 CHECK (coterm_female >= 0),
  coterm_nb INTEGER NOT NULL DEFAULT 0 CHECK (coterm_nb >= 0),
  elective_male INTEGER NOT NULL DEFAULT 0 CHECK (elective_male >= 0),
  elective_female INTEGER NOT NULL DEFAULT 0 CHECK (elective_female >= 0),
  elective_nb INTEGER NOT NULL DEFAULT 0 CHECK (elective_nb >= 0),
  jo_male INTEGER NOT NULL DEFAULT 0 CHECK (jo_male >= 0),
  jo_female INTEGER NOT NULL DEFAULT 0 CHECK (jo_female >= 0),
  jo_nb INTEGER NOT NULL DEFAULT 0 CHECK (jo_nb >= 0),
  cos_male INTEGER NOT NULL DEFAULT 0 CHECK (cos_male >= 0),
  cos_female INTEGER NOT NULL DEFAULT 0 CHECK (cos_female >= 0),
  cos_nb INTEGER NOT NULL DEFAULT 0 CHECK (cos_nb >= 0),
  grand_male INTEGER GENERATED ALWAYS AS (perm_male + coterm_male + elective_male + jo_male + cos_male) STORED,
  grand_female INTEGER GENERATED ALWAYS AS (perm_female + coterm_female + elective_female + jo_female + cos_female) STORED,
  grand_nb INTEGER GENERATED ALWAYS AS (perm_nb + coterm_nb + elective_nb + jo_nb + cos_nb) STORED,
  grand_total INTEGER GENERATED ALWAYS AS (
    perm_male + perm_female + perm_nb +
    coterm_male + coterm_female + coterm_nb +
    elective_male + elective_female + elective_nb +
    jo_male + jo_female + jo_nb +
    cos_male + cos_female + cos_nb
  ) STORED,
  batch_id INTEGER DEFAULT NULL CHECK (batch_id >= 0),
  encoded_by INTEGER DEFAULT NULL CHECK (encoded_by >= 0),
  remarks TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now', '+8 hours')),
  updated_at TEXT NOT NULL DEFAULT (datetime('now', '+8 hours')),
  CONSTRAINT uq_internal_dept_year UNIQUE (department_id, calendar_year, reporting_period),
  CONSTRAINT fk_io_department FOREIGN KEY (department_id) REFERENCES departments (id) ON DELETE CASCADE,
  CONSTRAINT fk_io_batch FOREIGN KEY (batch_id) REFERENCES upload_batches (id) ON DELETE SET NULL,
  CONSTRAINT fk_io_user FOREIGN KEY (encoded_by) REFERENCES users (id) ON DELETE SET NULL
);

CREATE TABLE audit_logs (
  id INTEGER PRIMARY KEY,
  user_id INTEGER DEFAULT NULL CHECK (user_id >= 0),
  username TEXT DEFAULT NULL,
  action TEXT NOT NULL,
  module TEXT NOT NULL,
  details TEXT,
  ip_address TEXT DEFAULT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now', '+8 hours')),
  CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
);
CREATE INDEX idx_audit_created ON audit_logs (created_at);

-- ON UPDATE CURRENT_TIMESTAMP: touch updated_at when an UPDATE did not set it itself.
CREATE TRIGGER trg_users_updated_at AFTER UPDATE ON users
FOR EACH ROW WHEN NEW.updated_at IS OLD.updated_at
BEGIN
  UPDATE users SET updated_at = datetime('now', '+8 hours') WHERE id = NEW.id;
END;

CREATE TRIGGER trg_gad_records_updated_at AFTER UPDATE ON gad_records
FOR EACH ROW WHEN NEW.updated_at IS OLD.updated_at
BEGIN
  UPDATE gad_records SET updated_at = datetime('now', '+8 hours') WHERE id = NEW.id;
END;

CREATE TRIGGER trg_drrm_events_updated_at AFTER UPDATE ON drrm_events
FOR EACH ROW WHEN NEW.updated_at IS OLD.updated_at
BEGIN
  UPDATE drrm_events SET updated_at = datetime('now', '+8 hours') WHERE id = NEW.id;
END;

CREATE TRIGGER trg_drrm_records_updated_at AFTER UPDATE ON drrm_records
FOR EACH ROW WHEN NEW.updated_at IS OLD.updated_at
BEGIN
  UPDATE drrm_records SET updated_at = datetime('now', '+8 hours') WHERE id = NEW.id;
END;

CREATE TRIGGER trg_internal_office_records_updated_at AFTER UPDATE ON internal_office_records
FOR EACH ROW WHEN NEW.updated_at IS OLD.updated_at
BEGIN
  UPDATE internal_office_records SET updated_at = datetime('now', '+8 hours') WHERE id = NEW.id;
END;
