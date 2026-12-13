-- =====================================================================
-- HiDoctor – Beispieldaten für die Praxis von Dr. med. Anna Berger
-- Ein Arzt, eine Praxis: Fachgebiet, Leistungen, Sprechzeiten, Termine.
-- Die Benutzerkonten legt install.php vorher mit gehashten Passwörtern
-- an. Benutzer-IDs: 1 = Verwaltung, 2 = Dr. Berger, 3–4 = Patienten.
-- =====================================================================
SET NAMES utf8mb4;

INSERT IGNORE INTO roles (id, name) VALUES
    (1, 'patient'),
    (2, 'doctor'),
    (3, 'admin');

INSERT INTO specialties (id, name, description, icon) VALUES
    (1, 'Allgemeinmedizin', 'Hausärztliche Versorgung, Vorsorge, Impfungen und Überweisungen', '✚');

INSERT INTO doctors (id, user_id, specialty_id, title, bio, languages, rating, reviews_count, room, image) VALUES
    (1, 2, 1, 'Fachärztin für Allgemeinmedizin',
     'Seit 2012 Ihre Hausärztin in Hannover. Meine Schwerpunkte sind Vorsorge, Diabetes und Bluthochdruck. Ich nehme mir Zeit für Ihre Fragen und erkläre jeden Schritt in Ruhe.',
     'Deutsch, Englisch', 4.9, 312, 'Praxisraum 1', 'img/dr-berger-quadrat.jpg');

INSERT INTO services (id, specialty_id, name, duration_min, description) VALUES
    (1, 1, 'Ersttermin / Neupatient',    30, 'Erstes Kennenlernen, Untersuchung und Besprechung Ihrer Vorgeschichte'),
    (2, 1, 'Kontrolltermin',             20, 'Besprechung von Befunden oder Verlaufskontrolle'),
    (3, 1, 'Vorsorgeuntersuchung',       40, 'Check-up mit Blutabnahme und Beratung'),
    (4, 1, 'Impfung',                    10, 'Auffrischung oder Reiseimpfung'),
    (5, 1, 'Akute Beschwerden',          20, 'Fieber, Schmerzen oder andere akute Probleme'),
    (6, 1, 'Blutabnahme',                10, 'Laborwerte, nüchtern nach Absprache'),
    (7, 1, 'EKG',                        20, 'Ruhe-EKG mit Auswertung'),
    (8, 1, 'Überweisung / Rezept',       10, 'Folgeverordnung oder Überweisung an einen Facharzt');

-- Sprechzeiten: Montag bis Donnerstag 08:00–17:00, Freitag 08:00–13:00,
-- Mittagspause 12:30–13:30, Zeitraster 20 Minuten. Wochentag 1 = Montag.
INSERT INTO working_hours (doctor_id, weekday, start_time, end_time, break_start, break_end, slot_minutes)
SELECT 1, w.weekday, '08:00',
       CASE WHEN w.weekday = 5 THEN '13:00' ELSE '17:00' END,
       CASE WHEN w.weekday = 5 THEN NULL ELSE '12:30' END,
       CASE WHEN w.weekday = 5 THEN NULL ELSE '13:30' END,
       20
FROM (SELECT 1 AS weekday UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5) w;

-- Zwei Beispieltermine für die Beispielpatientin (Benutzer-ID 3)
INSERT INTO appointments
    (code, patient_id, doctor_id, service_id, appointment_date, start_time, end_time,
     reason, notes, insurance_type, status, active_slot)
VALUES
    ('HD-DEMO01', 3, 1, 2, CURDATE() + INTERVAL 2 DAY, '09:00:00', '09:20:00',
     'Kontrolltermin', 'Blutwerte bitte besprechen.', 'gesetzlich', 'bestaetigt',
     CONCAT('1-', CURDATE() + INTERVAL 2 DAY, '-09:00')),
    ('HD-DEMO02', 3, 1, 4, CURDATE() + INTERVAL 6 DAY, '10:20:00', '10:30:00',
     'Impfung', '', 'gesetzlich', 'gebucht',
     CONCAT('1-', CURDATE() + INTERVAL 6 DAY, '-10:20'));
