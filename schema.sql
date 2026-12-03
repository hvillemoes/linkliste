-- Linkliste – MariaDB-skema
-- Kør fx:  mysql -u root -p < schema.sql

CREATE DATABASE IF NOT EXISTS linkliste
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'linkliste'@'localhost' IDENTIFIED BY 'SKIFT_MIG';
GRANT ALL PRIVILEGES ON linkliste.* TO 'linkliste'@'localhost';
FLUSH PRIVILEGES;

USE linkliste;

CREATE TABLE IF NOT EXISTS links (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(255)  NOT NULL,
    url        VARCHAR(2000) NOT NULL,
    title        VARCHAR(300)  NOT NULL DEFAULT '',
    comment      VARCHAR(1000) NOT NULL DEFAULT '',
    login        VARCHAR(255)  NOT NULL DEFAULT '',
    password_enc TEXT          NOT NULL,
    created_at TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Opgradering fra version uden login/adgangskode (u-kommentér):
-- ALTER TABLE links
--     ADD COLUMN login VARCHAR(255) NOT NULL DEFAULT '' AFTER comment,
--     ADD COLUMN password_enc TEXT NOT NULL AFTER login;
-- ---------------------------------------------------------------
