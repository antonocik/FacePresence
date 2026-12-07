-- Jalankan sebagai root: mysql -u root -p < database/setup.sql
-- Ganti password sebelum dipakai di produksi, lalu sesuaikan DB_PASS di .env
-- Alternatif otomatis: php bin/setup.php

CREATE DATABASE IF NOT EXISTS facepresence
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'facepresence'@'localhost' IDENTIFIED BY 'facepresence123';
CREATE USER IF NOT EXISTS 'facepresence'@'127.0.0.1' IDENTIFIED BY 'facepresence123';
CREATE USER IF NOT EXISTS 'facepresence'@'%' IDENTIFIED BY 'facepresence123';

-- Pastikan password selalu sama walau user sudah pernah dibuat sebelumnya.
ALTER USER 'facepresence'@'localhost' IDENTIFIED BY 'facepresence123';
ALTER USER 'facepresence'@'127.0.0.1' IDENTIFIED BY 'facepresence123';
ALTER USER 'facepresence'@'%' IDENTIFIED BY 'facepresence123';

GRANT ALL PRIVILEGES ON facepresence.* TO 'facepresence'@'localhost';
GRANT ALL PRIVILEGES ON facepresence.* TO 'facepresence'@'127.0.0.1';
GRANT ALL PRIVILEGES ON facepresence.* TO 'facepresence'@'%';

FLUSH PRIVILEGES;
