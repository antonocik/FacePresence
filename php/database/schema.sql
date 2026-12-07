-- FacePresence — schema MySQL/MariaDB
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
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_code VARCHAR(30)  NOT NULL,
    full_name     VARCHAR(120) NOT NULL,
    department    VARCHAR(80)  NOT NULL DEFAULT '',
    position      VARCHAR(80)  NOT NULL DEFAULT '',
    email         VARCHAR(120) NULL,
    phone         VARCHAR(30)  NULL,
    face_label    INT UNSIGNED NULL,
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_employees_code (employee_code),
    UNIQUE KEY uq_employees_face_label (face_label),
    KEY idx_employees_name (full_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS attendances (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id INT UNSIGNED NOT NULL,
    date        DATE         NOT NULL,
    check_in    DATETIME     NULL,
    check_out   DATETIME     NULL,
    status      VARCHAR(20)  NOT NULL DEFAULT 'hadir',
    method      VARCHAR(20)  NOT NULL DEFAULT 'face',
    confidence  FLOAT        NULL,
    note        TEXT         NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_attendance_employee_date (employee_id, date),
    KEY idx_attendance_date (date),
    CONSTRAINT fk_attendance_employee FOREIGN KEY (employee_id)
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
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decided_at  DATETIME     NULL,
    KEY idx_leave_status (status),
    CONSTRAINT fk_leave_employee FOREIGN KEY (employee_id)
        REFERENCES employees (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
    setting_key   VARCHAR(50) PRIMARY KEY,
    setting_value TEXT        NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO settings (setting_key, setting_value) VALUES
    ('company_name', 'PT Nusantara Digital'),
    ('work_start', '08:00'),
    ('work_end', '17:00'),
    ('late_tolerance', '10'),
    ('work_days', '1,2,3,4,5'),
    ('recognition_threshold', '60'),
    ('timezone', 'Asia/Jakarta'),
    ('kiosk_message', 'Hadapkan wajah Anda ke kamera untuk absen')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);
