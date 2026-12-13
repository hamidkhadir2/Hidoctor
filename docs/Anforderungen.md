# HiDoctor – Anforderungen und Datenmodell

Von Hamid Khadir

## Ziel

Das Online-Portal einer einzelnen Arztpraxis in Hannover (Praxis
Dr. med. Anna Berger, Allgemeinmedizin): Vorstellung der Ärztin mit Foto,
Leistungen, Sprechzeiten und direkte Terminbuchung mit Besuchsgrund,
Versicherungsart und sofortiger Bestätigung – als eigenes, überschaubares
PHP/MySQL-Projekt ohne Framework.

## Rollen

| Rolle | Darf |
|---|---|
| Patient | Leistungen und freie Zeiten sehen, Termine buchen und absagen, eigene Termine sehen |
| Ärztin | Sprechstunde sehen, Termine bestätigen / abschließen / absagen |
| Verwaltung (Empfang) | Alle Termine und Patienten sehen, Termine absagen |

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
