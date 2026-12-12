-- =====================================================================
-- HiDoctor – Beispieldaten (Fachgebiete, Ärzte, Sprechzeiten, Termine)
-- Die Benutzerkonten (Admin, Ärzte, Beispielpatienten) legt install.php
-- vorher mit gehashten Passwörtern an – deshalb stehen hier keine
-- Passwörter. Benutzer-IDs: 1 = Verwaltung, 2–7 = Ärzte, 8–9 = Patienten.
-- =====================================================================
SET NAMES utf8mb4;

INSERT IGNORE INTO roles (id, name) VALUES
    (1, 'patient'),
    (2, 'doctor'),
    (3, 'admin');

INSERT INTO specialties (id, name, description, icon) VALUES
    (1, 'Allgemeinmedizin', 'Hausarzt, Vorsorge, Impfungen und Überweisungen', '✚'),
    (2, 'Zahnmedizin',      'Kontrolle, Zahnreinigung, Füllungen und Zahnersatz', '🦷'),
    (3, 'Dermatologie',     'Haut, Allergien und Hautkrebsvorsorge', '◎'),
    (4, 'Kardiologie',      'Herz, Kreislauf, EKG und Blutdruck', '♥'),
    (5, 'Orthopädie',       'Rücken, Gelenke, Sportverletzungen', '⬢'),
    (6, 'Kinderheilkunde',  'U-Untersuchungen, Impfungen und Kinderkrankheiten', '☺');

INSERT INTO doctors (id, user_id, specialty_id, title, bio, languages, rating, reviews_count, room, image) VALUES
    (1, 2, 1, 'Fachärztin für Allgemeinmedizin',
     'Seit 2012 Ihre Hausärztin in Hannover. Schwerpunkte: Vorsorge, Diabetes und Bluthochdruck. Ich nehme mir Zeit für Ihre Fragen.',
     'Deutsch, Englisch', 4.9, 312, 'Raum 1.04', 'img/arzt-1.svg'),
    (2, 3, 2, 'Zahnarzt',
     'Moderne Zahnmedizin ohne Angst: schmerzarme Behandlung, digitale Röntgentechnik und ehrliche Beratung zu Zahnersatz.',
     'Deutsch, Englisch, Türkisch', 4.8, 428, 'Raum 2.01', 'img/arzt-2.svg'),
    (3, 4, 3, 'Fachärztin für Dermatologie',
     'Hautkrebsvorsorge, Allergiediagnostik und Behandlung von Ekzemen und Akne – mit modernen Untersuchungsgeräten.',
     'Deutsch, Persisch, Englisch', 5.0, 196, 'Raum 1.12', 'img/arzt-3.svg'),
    (4, 5, 4, 'Facharzt für Kardiologie',
     'Herz- und Kreislaufdiagnostik: Belastungs-EKG, Herzultraschall und Langzeit-Blutdruckmessung in unserer Praxis.',
     'Deutsch, Englisch', 4.7, 254, 'Raum 3.02', 'img/arzt-4.svg'),
    (5, 6, 5, 'Fachärztin für Orthopädie',
     'Rücken- und Gelenkschmerzen behandle ich möglichst ohne Operation: Physiotherapie, Injektionen und Bewegungspläne.',
     'Deutsch, Polnisch', 4.8, 301, 'Raum 2.07', 'img/arzt-5.svg'),
    (6, 7, 6, 'Facharzt für Kinderheilkunde',
     'Vom Neugeborenen bis zum Teenager: U-Untersuchungen, Impfungen und ein offenes Ohr für Elternfragen.',
     'Deutsch, Arabisch, Englisch', 4.9, 389, 'Raum 1.01', 'img/arzt-6.svg');

INSERT INTO services (id, specialty_id, name, duration_min, description) VALUES
    (1,  1, 'Ersttermin / Neupatient',   30, 'Erstes Kennenlernen und Untersuchung'),
    (2,  1, 'Kontrolltermin',            20, 'Besprechung von Befunden oder Verlauf'),
    (3,  1, 'Vorsorgeuntersuchung',      40, 'Check-up mit Blutabnahme'),
    (4,  1, 'Impfung',                   10, 'Auffrischung oder Reiseimpfung'),
    (5,  2, 'Kontrolle',                 20, 'Halbjährliche Zahnkontrolle'),
    (6,  2, 'Professionelle Zahnreinigung', 45, 'Reinigung und Politur'),
    (7,  2, 'Zahnschmerzen',             30, 'Akute Beschwerden'),
    (8,  3, 'Hautkrebsvorsorge',         30, 'Ganzkörperuntersuchung der Haut'),
    (9,  3, 'Allergietest',              40, 'Pricktest und Beratung'),
    (10, 3, 'Hautproblem besprechen',    20, 'Ekzem, Akne, Ausschlag'),
    (11, 4, 'EKG und Beratung',          30, 'Ruhe-EKG mit Auswertung'),
    (12, 4, 'Herzultraschall',           40, 'Echokardiografie'),
    (13, 4, 'Blutdruckkontrolle',        20, 'Messung und Medikamentenplan'),
    (14, 5, 'Rückenschmerzen',           30, 'Untersuchung und Therapieplan'),
    (15, 5, 'Gelenkuntersuchung',        30, 'Knie, Schulter oder Hüfte'),
    (16, 5, 'Sportverletzung',           20, 'Akute Verletzung beim Sport'),
    (17, 6, 'U-Untersuchung',            30, 'Vorsorge für Kinder'),
    (18, 6, 'Impfung für Kinder',        15, 'Nach Impfkalender'),
    (19, 6, 'Kind krank',                20, 'Fieber, Husten, Ohrenschmerzen');

-- Sprechzeiten: Montag bis Freitag, jeder Arzt mit eigenen Zeiten.
-- Wochentag 1 = Montag ... 5 = Freitag.
INSERT INTO working_hours (doctor_id, weekday, start_time, end_time, break_start, break_end, slot_minutes)
SELECT d.id, w.weekday,
       CASE d.id WHEN 2 THEN '09:00' WHEN 4 THEN '08:30' ELSE '08:00' END,
       CASE WHEN w.weekday = 5 THEN '13:00'
            WHEN d.id = 2 THEN '18:00' ELSE '17:00' END,
       CASE WHEN w.weekday = 5 THEN NULL ELSE '12:30' END,
       CASE WHEN w.weekday = 5 THEN NULL ELSE '13:30' END,
       CASE d.id WHEN 2 THEN 30 WHEN 6 THEN 15 ELSE 20 END
FROM doctors d
JOIN (SELECT 1 AS weekday UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5) w;

-- Zwei Beispieltermine für die Beispielpatientin (Benutzer-ID 8)
INSERT INTO appointments
    (code, patient_id, doctor_id, service_id, appointment_date, start_time, end_time,
     reason, notes, insurance_type, status, active_slot)
VALUES
    ('HD-DEMO01', 8, 1, 2, CURDATE() + INTERVAL 2 DAY, '09:00:00', '09:20:00',
     'Kontrolltermin', 'Blutwerte bitte besprechen.', 'gesetzlich', 'bestaetigt',
     CONCAT('1-', CURDATE() + INTERVAL 2 DAY, '-09:00')),
    ('HD-DEMO02', 8, 2, 5, CURDATE() + INTERVAL 6 DAY, '10:30:00', '10:50:00',
     'Kontrolle', '', 'gesetzlich', 'gebucht',
     CONCAT('2-', CURDATE() + INTERVAL 6 DAY, '-10:30'));
