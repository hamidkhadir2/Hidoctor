-- =====================================================================
-- HiDoctor – Online-Terminbuchung für Arztpraxen
-- Datei: schema.sql  (Struktur der Datenbank)
-- DBMS: MySQL 8 / MariaDB 10.4+ (z. B. XAMPP)
-- Entwickelt von Hamid Khadir
-- Import: phpMyAdmin → Importieren → schema.sql, danach seed.sql
-- =====================================================================
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1) roles – Rollen für die Zugriffskontrolle (patient, doctor, admin)
-- ---------------------------------------------------------------------
CREATE TABLE roles (
    id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(30) NOT NULL UNIQUE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ---------------------------------------------------------------------
-- 2) users – Benutzerkonten aller Rollen
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id        INT UNSIGNED NOT NULL,
    name           VARCHAR(120) NOT NULL,
    email          VARCHAR(190) NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    phone          VARCHAR(40)  NULL,
    birth_date     DATE         NULL,
    insurance_type ENUM('gesetzlich', 'privat', 'selbstzahler') NOT NULL DEFAULT 'gesetzlich',
    is_active      TINYINT(1)   NOT NULL DEFAULT 1,
    created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ---------------------------------------------------------------------
-- 3) specialties – Fachgebiete (Allgemeinmedizin, Zahnmedizin, ...)
-- ---------------------------------------------------------------------
CREATE TABLE specialties (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(80)  NOT NULL UNIQUE,
    description VARCHAR(255) NOT NULL DEFAULT '',
    icon        VARCHAR(10)  NOT NULL DEFAULT '✚'
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ---------------------------------------------------------------------
-- 4) doctors – Arztprofil, gehört zu einem Benutzerkonto
-- ---------------------------------------------------------------------
CREATE TABLE doctors (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL UNIQUE,
    specialty_id  INT UNSIGNED NOT NULL,
    title         VARCHAR(80)  NOT NULL DEFAULT '',
    bio           TEXT         NULL,
    languages     VARCHAR(160) NOT NULL DEFAULT 'Deutsch',
    rating        DECIMAL(2,1) NOT NULL DEFAULT 5.0,
    reviews_count INT UNSIGNED NOT NULL DEFAULT 0,
    room          VARCHAR(60)  NOT NULL DEFAULT '',
    image         VARCHAR(120) NOT NULL DEFAULT 'img/dr-berger-quadrat.jpg',
    is_active     TINYINT(1)   NOT NULL DEFAULT 1,
    CONSTRAINT fk_doctors_user      FOREIGN KEY (user_id)      REFERENCES users (id),
    CONSTRAINT fk_doctors_specialty FOREIGN KEY (specialty_id) REFERENCES specialties (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ---------------------------------------------------------------------
-- 5) services – Behandlungsarten je Fachgebiet (Besuchsgrund + Dauer)
-- ---------------------------------------------------------------------
CREATE TABLE services (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    specialty_id INT UNSIGNED NOT NULL,
    name         VARCHAR(120) NOT NULL,
    duration_min INT UNSIGNED NOT NULL DEFAULT 20,
    description  VARCHAR(255) NOT NULL DEFAULT '',
    CONSTRAINT fk_services_specialty FOREIGN KEY (specialty_id) REFERENCES specialties (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ---------------------------------------------------------------------
-- 6) working_hours – Sprechzeiten je Arzt und Wochentag (1 = Montag)
--    Aus diesen Zeiten entstehen die buchbaren Zeitfenster.
-- ---------------------------------------------------------------------
CREATE TABLE working_hours (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    doctor_id    INT UNSIGNED NOT NULL,
    weekday      TINYINT UNSIGNED NOT NULL,
    start_time   TIME NOT NULL,
    end_time     TIME NOT NULL,
    break_start  TIME NULL,
    break_end    TIME NULL,
    slot_minutes INT UNSIGNED NOT NULL DEFAULT 20,
    UNIQUE KEY uq_working_hours (doctor_id, weekday),
    CONSTRAINT fk_working_hours_doctor FOREIGN KEY (doctor_id) REFERENCES doctors (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ---------------------------------------------------------------------
-- 7) appointments – gebuchte Termine
--    active_slot ist UNIQUE: kein Zeitfenster kann doppelt gebucht
--    werden. Bei einer Absage wird active_slot auf NULL gesetzt,
--    damit der Platz wieder frei wird (NULL ist nie doppelt).
-- ---------------------------------------------------------------------
CREATE TABLE appointments (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code             VARCHAR(12) NOT NULL UNIQUE,
    patient_id       INT UNSIGNED NOT NULL,
    doctor_id        INT UNSIGNED NOT NULL,
    service_id       INT UNSIGNED NOT NULL,
    appointment_date DATE NOT NULL,
    start_time       TIME NOT NULL,
    end_time         TIME NOT NULL,
    reason           VARCHAR(160) NOT NULL DEFAULT '',
    notes            TEXT NULL,
    insurance_type   ENUM('gesetzlich', 'privat', 'selbstzahler') NOT NULL DEFAULT 'gesetzlich',
    status           ENUM('gebucht', 'bestaetigt', 'abgeschlossen', 'abgesagt', 'nicht_erschienen')
                     NOT NULL DEFAULT 'gebucht',
    active_slot      VARCHAR(40) NULL UNIQUE,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_appointments_doctor_date (doctor_id, appointment_date),
    INDEX idx_appointments_patient (patient_id),
    CONSTRAINT fk_appointments_patient FOREIGN KEY (patient_id) REFERENCES users (id),
    CONSTRAINT fk_appointments_doctor  FOREIGN KEY (doctor_id)  REFERENCES doctors (id),
    CONSTRAINT fk_appointments_service FOREIGN KEY (service_id) REFERENCES services (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ---------------------------------------------------------------------
-- 8) login_attempts – Schutz vor Passwort-Raten (5 Fehlversuche → Sperre)
-- ---------------------------------------------------------------------
CREATE TABLE login_attempts (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email        VARCHAR(190) NOT NULL,
    ip           VARCHAR(45)  NOT NULL,
    success      TINYINT(1)   NOT NULL DEFAULT 0,
    attempted_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_attempts_email (email, attempted_at)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ---------------------------------------------------------------------
-- 9) activity_log – Sicherheitsprotokoll, ohne Passwörter
-- ---------------------------------------------------------------------
CREATE TABLE activity_log (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NULL,
    action     VARCHAR(60) NOT NULL,
    ip         VARCHAR(45) NOT NULL,
    created_at TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_activity_log_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
