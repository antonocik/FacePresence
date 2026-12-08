-- FacePresence HTML + MySQL — schema
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS admins (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    name          VARCHAR(100) NOT NULL DEFAULT 'Administrator',
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_admins_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS employees (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_code  VARCHAR(30)  NOT NULL,
    full_name      VARCHAR(120) NOT NULL,
    department     VARCHAR(80)  NOT NULL DEFAULT '',
    position       VARCHAR(80)  NOT NULL DEFAULT '',
    email          VARCHAR(120) NULL,
    phone          VARCHAR(30)  NULL,
    is_active      TINYINT(1)   NOT NULL DEFAULT 1,
    photo          LONGTEXT     NULL,
    descriptors    LONGTEXT     NULL,
    sample_photos  LONGTEXT     NULL,
    sample_count   INT UNSIGNED NOT NULL DEFAULT 0,
    created_at     VARCHAR(40)  NOT NULL DEFAULT '',
    UNIQUE KEY uq_employees_code (employee_code),
    KEY idx_employees_name (full_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS attendances (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id INT UNSIGNED NOT NULL,
    date        DATE         NOT NULL,
    check_in    VARCHAR(5)   NULL,
    check_out   VARCHAR(5)   NULL,
    status      VARCHAR(20)  NOT NULL DEFAULT 'hadir',
    method      VARCHAR(20)  NOT NULL DEFAULT 'face',
    confidence  FLOAT        NULL,
    note        TEXT         NULL,
    UNIQUE KEY uq_attendance_employee_date (employee_id, date),
    KEY idx_attendance_date (date),
    CONSTRAINT fk_html_attendance_employee FOREIGN KEY (employee_id)
        REFERENCES employees (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS leave_requests (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id INT UNSIGNED NOT NULL,
    leave_type  VARCHAR(20)  NOT NULL DEFAULT 'izin',
    start_date  DATE         NOT NULL,
    end_date    DATE         NOT NULL,
    reason      TEXT         NULL,
    status      VARCHAR(20)  NOT NULL DEFAULT 'pending',
    created_at  VARCHAR(40)  NOT NULL DEFAULT '',
    KEY idx_leave_status (status),
    CONSTRAINT fk_html_leave_employee FOREIGN KEY (employee_id)
        REFERENCES employees (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
    setting_key   VARCHAR(50) PRIMARY KEY,
    setting_value LONGTEXT    NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_meta (
    meta_key   VARCHAR(50) PRIMARY KEY,
    meta_value LONGTEXT    NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
