PRAGMA foreign_keys = ON;

CREATE TABLE fixture_schema_version (
    version INTEGER PRIMARY KEY,
    description TEXT NOT NULL
);
INSERT INTO fixture_schema_version (version, description)
VALUES (1, 'Synthetic authorization tables for PHPUnit and isolated E2E');
PRAGMA user_version = 1;

CREATE TABLE anggota (
    idAnggota INTEGER PRIMARY KEY,
    noAnggota TEXT NULL,
    nama TEXT NOT NULL,
    nomorPekerja TEXT NOT NULL UNIQUE,
    level TEXT NOT NULL,
    login_status TEXT NOT NULL DEFAULT 'active'
);

CREATE TABLE hr_roles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL UNIQUE,
    name TEXT NOT NULL,
    workspace TEXT NOT NULL DEFAULT 'hrd',
    is_system INTEGER NOT NULL DEFAULT 0,
    is_active INTEGER NOT NULL DEFAULT 1,
    deleted_at TEXT NULL
);

CREATE TABLE hr_permissions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL UNIQUE,
    name TEXT NOT NULL,
    description TEXT NULL,
    workspace TEXT NOT NULL,
    module TEXT NOT NULL DEFAULT '',
    group_label TEXT NOT NULL DEFAULT '',
    risk_level TEXT NOT NULL DEFAULT 'medium',
    sort_order INTEGER NOT NULL DEFAULT 100,
    is_system INTEGER NOT NULL DEFAULT 1,
    is_active INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE hr_role_permissions (
    role_id INTEGER NOT NULL,
    permission_id INTEGER NOT NULL,
    assigned_by INTEGER NULL,
    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id) REFERENCES hr_roles (id) ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES hr_permissions (id) ON DELETE CASCADE
);

CREATE TABLE hr_account_roles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    idAnggota INTEGER NOT NULL,
    role_id INTEGER NOT NULL,
    effective_from TEXT NOT NULL,
    effective_until TEXT NULL,
    assigned_by INTEGER NULL,
    FOREIGN KEY (idAnggota) REFERENCES anggota (idAnggota) ON DELETE RESTRICT,
    FOREIGN KEY (role_id) REFERENCES hr_roles (id) ON DELETE RESTRICT,
    FOREIGN KEY (assigned_by) REFERENCES anggota (idAnggota) ON DELETE SET NULL
);

CREATE TABLE hr_employees (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    idAnggota INTEGER NOT NULL UNIQUE,
    employee_number TEXT NOT NULL UNIQUE,
    employment_status TEXT NOT NULL DEFAULT 'active',
    deleted_at TEXT NULL,
    FOREIGN KEY (idAnggota) REFERENCES anggota (idAnggota) ON DELETE RESTRICT
);

CREATE TABLE hr_superadmin_whitelist (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nomorPekerja TEXT NOT NULL UNIQUE,
    idAnggota INTEGER NULL,
    is_active INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE access_audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    workspace TEXT NOT NULL,
    actor_id INTEGER NOT NULL,
    action TEXT NOT NULL,
    target_type TEXT NOT NULL,
    target_id INTEGER NOT NULL,
    before_payload TEXT NULL,
    after_payload TEXT NULL,
    ip_address TEXT NULL,
    user_agent TEXT NULL,
    correlation_id TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE user_session (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    idAnggota INTEGER NOT NULL,
    token_otp TEXT NOT NULL,
    cookie TEXT NOT NULL UNIQUE,
    batas_otp TEXT NOT NULL,
    tgl_pertama TEXT NOT NULL,
    tgl_terakhir TEXT NOT NULL,
    agent TEXT NOT NULL,
    ip TEXT NOT NULL,
    kota TEXT NOT NULL
);
