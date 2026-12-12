# HiDoctor – Arzttermin online buchen

**Entwickelt von Hamid Khadir**

HiDoctor ist ein webbasiertes System zur Online-Terminbuchung für Arztpraxen.
Patienten finden Ärzte nach Fachgebiet, sehen nur wirklich freie Zeiten und
buchen ihren Termin in wenigen Klicks. Ärzte verwalten ihre Sprechstunde,
die Praxisverwaltung pflegt Ärzte und Fachgebiete.

Auf den ersten Blick ist klar, worum es geht: große Überschrift
„Arzttermin online buchen“, Bild einer Ärztin mit Terminkalender,
Suchleiste wie bei großen Terminportalen und Arztkarten mit Porträt,
Bewertung, Sprachen und dem nächsten freien Termin.

## Funktionen

### Patienten
- Ärzte suchen und filtern (Name, Fachgebiet, Sprache)
- Arztprofile mit Porträt, Bewertung, Sprachen, Raum und Sprechzeiten
- Freie Termine der nächsten 14 Tage – belegte Zeiten werden ausgeblendet
- Buchung mit Besuchsgrund, Versicherungsart (gesetzlich / privat / Selbstzahler)
  und Nachricht an die Praxis
- Sofortige Bestätigung mit Buchungscode (z. B. `HD-7K2QX9`)
- Eigene Termine einsehen und kostenlos absagen (Platz wird wieder frei)
- Registrierung und Anmeldung

### Ärzte
- Eigene Sprechstunde pro Tag mit Patienten, Grund und Notizen
- Termine bestätigen, abschließen oder absagen
- Übersicht mit Patientenzahlen für heute und die nächsten 7 Tage

### Praxisverwaltung (Admin)
- Neue Ärzte anlegen (mit Standard-Sprechzeiten, sofort buchbar)
- Ärzte deaktivieren / aktivieren
- Neue Fachgebiete anlegen
- Alle kommenden Termine der Praxis im Überblick

## Technik

- PHP 8.1+ (getestet mit XAMPP: PHP 8.2, MariaDB 10.4)
- MySQL 8 oder MariaDB 10.4+
- Kein Framework, keine externen Dienste, keine CDNs – alles lokal
- Responsives Design für Handy, Tablet und Desktop

## Installation (lokal)

Ein Schritt wie bei meinem Projekt Ticko – `install.php` richtet alles ein:

1. Projekt nach `C:\xampp\htdocs\hidoctor` kopieren, in XAMPP **Apache** und **MySQL** starten.
2. **`http://localhost/hidoctor/install.php?mode=install`** öffnen
   - erstellt `config/config.php` automatisch aus `config/config.example.php`,
   - erstellt die Datenbank `hidoctor` mit 9 Tabellen und Beispieldaten
     (6 Ärzte, 6 Fachgebiete, Sprechzeiten, Beispieltermine).
3. Auf **„Zur HiDoctor Startseite“** klicken und mit einem Demo-Konto anmelden.
4. Danach `install.php` löschen oder umbenennen.

**Ohne XAMPP (eingebauter PHP-Server)** – im Projektordner ausführen:

```
php install.php install
php -S 127.0.0.1:8000 -t public
```

Dann `http://127.0.0.1:8000/` öffnen. (MySQL/MariaDB muss laufen.)

**Hinweise**

- Anderer Datenbank-Login als `root` ohne Passwort? In `config/config.php`
  anpassen und die Installation erneut ausführen.
- `mode=reinstall` (oder `php install.php reinstall`) löscht die Datenbank
  `hidoctor` und baut sie neu auf.
- `config/config.php` enthält die Zugangsdaten und wird nie eingecheckt (`.gitignore`).
- Alternative ohne `install.php`: phpMyAdmin → Importieren →
  `database/schema.sql`, danach `database/seed.sql`
  (Demo-Konten legt dann `install.php` an, weil Passwörter gehasht gespeichert werden).

## Demo-Konten

Passwort für alle Konten (nur lokal verwenden): `HiDoctor2026!`

| Rolle | E-Mail |
|---|---|
| Patientin | `sabine.klein@hidoctor.example` |
| Patient | `max.mustermann@hidoctor.example` |
| Ärztin (Allgemeinmedizin) | `anna.berger@hidoctor.example` |
| Zahnarzt | `emre.yilmaz@hidoctor.example` |
| Praxisverwaltung | `verwaltung@hidoctor.example` |

## Projektstruktur

```
HiDoctor/
├── public/              Web-Root – der einzige Ordner, den der Server ausliefert
│   ├── index.php        Startseite: Suche, Fachgebiete, Arztkarten
│   ├── arzt.php         Arztprofil mit freien Terminen (14 Tage)
│   ├── buchung.php      Buchung abschließen (Grund, Versicherung)
│   ├── buchung_erfolg.php  Bestätigung mit Buchungscode
│   ├── meine_termine.php   Termine des Patienten (absagen möglich)
│   ├── arzt_termine.php    Sprechstunde des Arztes
│   ├── admin.php        Praxisverwaltung
│   ├── login.php / registrieren.php / dashboard.php
│   ├── impressum.php / datenschutz.php / 404.php
│   └── css/ js/ img/    Stylesheet, Skript, Logo und Arztbilder (SVG)
├── includes/            Gemeinsame Seitenteile: Kopf- und Fußbereich
├── src/                 Logik: Bootstrap, Datenbank (PDO), Auth, CSRF, Terminlogik
├── config/              config.example.php (Vorlage) – config.php erstellt install.php
├── database/            schema.sql und seed.sql
├── docs/                Benutzerhandbuch und Anforderungen
└── install.php          Installation in einem Schritt
```

## Wie die Terminlogik funktioniert

Freie Zeitfenster entstehen aus den Sprechzeiten eines Arztes
(`working_hours`: Wochentag, Beginn, Ende, Mittagspause, Zeitraster),
abzüglich bereits gebuchter Termine und vergangener Zeiten
(mindestens eine Stunde Vorlauf).

Gegen Doppelbuchungen schützt die Spalte `active_slot` in `appointments`:
Sie enthält z. B. `1-2026-12-14-09:00` und ist `UNIQUE` – zwei Patienten
können dasselbe Zeitfenster nicht bekommen, auch nicht bei gleichzeitigem
Klicken. Bei einer Absage wird sie auf `NULL` gesetzt, damit der Platz
wieder frei wird.

## Sicherheit & Qualität

- PDO Prepared Statements, Ausgabe mit `htmlspecialchars` escaped,
  CSRF-Token in jedem Formular
- Passwörter mit Argon2id gehasht, Sperre nach 5 Fehlversuchen (15 Minuten)
- Rollenprüfung auf dem Server für jede Seite; Patienten und Ärzte sehen
  nur ihre eigenen Termine
- Sicherheits-Header (CSP ohne `unsafe-inline`, X-Frame-Options, nosniff,
  Referrer-Policy)
- Barrierefreiheit: Tastaturbedienung, Skip-Link, ARIA-Beschriftungen,
  sichtbarer Fokus, `prefers-reduced-motion`
- Datenschutz: keine externen Dienste, kein Tracking, nur Session-Cookie

## Dokumentation

- `docs/Benutzerhandbuch.md` – was jede Rolle (Patient, Arzt, Verwaltung) tun kann
- `docs/Anforderungen.md` – Anforderungen und Datenmodell

## Autor

**Hamid Khadir** – Hannover
Webentwicklung mit PHP/MySQL. Weiteres Projekt: Ticko (IT-Ticketsystem).
