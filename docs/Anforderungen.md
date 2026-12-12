# HiDoctor – Anforderungen und Datenmodell

Von Hamid Khadir

## Ziel

Ein Online-Terminbuchungssystem für eine Arztpraxis in Hannover, angelehnt
an große Terminportale (Arztsuche, Fachgebiet- und Sprachfilter,
Versicherungsart, Besuchsgrund, sofortige Bestätigung), aber als eigenes,
überschaubares PHP/MySQL-Projekt ohne Framework.

## Rollen

| Rolle | Darf |
|---|---|
| Patient | Ärzte suchen, Termine buchen und absagen, eigene Termine sehen |
| Arzt | Eigene Sprechstunde sehen, Termine bestätigen / abschließen / absagen |
| Verwaltung | Ärzte und Fachgebiete verwalten, alle Termine sehen |

## Kernregeln

1. Ein Zeitfenster kann nur einmal gebucht werden – auch nicht bei
   gleichzeitigem Klicken zweier Patienten (UNIQUE-Spalte `active_slot`).
2. Abgesagte Termine geben ihr Zeitfenster wieder frei.
3. Termine sind bis 14 Tage im Voraus buchbar, mit mindestens einer
   Stunde Vorlauf.
4. Mittagspausen und geschlossene Wochentage erzeugen keine Zeitfenster.
5. Patienten und Ärzte sehen nur ihre eigenen Daten (Serverprüfung).

## Datenmodell (9 Tabellen)

- `roles` – patient, doctor, admin
- `users` – Konten aller Rollen (Passwort nur als Argon2id-Hash)
- `specialties` – Fachgebiete mit Beschreibung und Symbol
- `doctors` – Arztprofil zu einem Benutzerkonto (Bio, Sprachen, Bewertung, Raum, Bild)
- `services` – Behandlungsarten je Fachgebiet mit Dauer
- `working_hours` – Sprechzeiten je Arzt und Wochentag inkl. Pause und Zeitraster
- `appointments` – Termine mit Code, Status und `active_slot` gegen Doppelbuchung
- `login_attempts` – Schutz vor Passwort-Raten
- `activity_log` – Sicherheitsprotokoll ohne Passwörter

Status eines Termins: `gebucht` → `bestaetigt` → `abgeschlossen`,
oder `abgesagt` / `nicht_erschienen`.

## Nicht im Umfang (mögliche Erweiterungen)

- E-Mail- und SMS-Erinnerungen vor dem Termin
- Online-Videosprechstunde
- Rezepte und Befunde im Patientenkonto
- Mehrere Praxisstandorte
