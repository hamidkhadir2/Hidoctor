<?php
declare(strict_types=1);

/*
 * HiDoctor – Installation in einem Schritt
 * Entwickelt von Hamid Khadir.
 *
 * Aufruf im Browser:  http://localhost/hidoctor/install.php?mode=install
 * Aufruf in der Konsole:  php install.php install
 * Neu aufsetzen (löscht die Datenbank):  php install.php reinstall
 *
 * Legt config/config.php an (falls sie fehlt), erstellt die Datenbank
 * mit allen Tabellen, Demo-Konten und Beispieldaten.
 * Demo-Passwort für alle Konten (nur lokal verwenden): HiDoctor2026!
 * Danach diese Datei löschen oder umbenennen.
 */

$modus = PHP_SAPI === 'cli' ? ($argv[1] ?? '') : (string) ($_GET['mode'] ?? '');
$istCli = PHP_SAPI === 'cli';

function ausgabe(string $text, bool $istCli): void
{
	echo $istCli ? $text . PHP_EOL : '<p>' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</p>';
}

if (!in_array($modus, ['install', 'reinstall'], true)) {
	if ($istCli) {
		echo "Aufruf: php install.php install   (oder: reinstall)\n";
	} else {
		echo '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><title>HiDoctor installieren</title></head><body>'
			. '<h1>HiDoctor installieren</h1>'
			. '<p><a href="install.php?mode=install">Installation starten</a></p>'
			. '</body></html>';
	}
	exit;
}

if (!$istCli) {
	echo '<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><title>HiDoctor installieren</title>'
		. '<style>body{font-family:system-ui,sans-serif;max-width:640px;margin:8vh auto;padding:0 16px;color:#0B2E4F;line-height:1.5}'
		. 'a.knopf{display:inline-block;background:#0E7C86;color:#fff;padding:10px 16px;border-radius:10px;text-decoration:none;font-weight:600}</style>'
		. '</head><body><h1>HiDoctor Installation</h1>';
}

// 1) Konfiguration anlegen, falls sie fehlt
$konfigDatei = __DIR__ . '/config/config.php';
if (!is_file($konfigDatei)) {
	copy(__DIR__ . '/config/config.example.php', $konfigDatei);
	ausgabe('config/config.php wurde aus der Vorlage erstellt.', $istCli);
}
require_once $konfigDatei;

// 2) Mit dem Datenbankserver verbinden (noch ohne Datenbank)
try {
	$pdo = new PDO(
		'mysql:host=' . DB_HOST . ';charset=utf8mb4',
		DB_USER,
		DB_PASS,
		[PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
	);
} catch (PDOException $e) {
	ausgabe('Verbindung zum Datenbankserver fehlgeschlagen: ' . $e->getMessage(), $istCli);
	ausgabe('Läuft MySQL/MariaDB (in XAMPP: MySQL starten)? Stimmen die Zugangsdaten in config/config.php?', $istCli);
	exit(1);
}

if ($modus === 'reinstall') {
	$pdo->exec('DROP DATABASE IF EXISTS `' . DB_NAME . '`');
	ausgabe('Alte Datenbank wurde gelöscht.', $istCli);
}
$pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$pdo->exec('USE `' . DB_NAME . '`');

// 3) Tabellen anlegen
$schema = (string) file_get_contents(__DIR__ . '/database/schema.sql');
foreach (array_filter(array_map('trim', explode(";\n", $schema))) as $anweisung) {
	// Kommentare überspringen, echte Anweisungen ausführen
	$zeilen = array_filter(explode("\n", $anweisung), static fn ($z) => !str_starts_with(trim($z), '--'));
	if (trim(implode("\n", $zeilen)) !== '') {
		$pdo->exec($anweisung);
	}
}
ausgabe('Tabellen wurden angelegt.', $istCli);

// 4) Rollen und Demo-Konten (Passwörter werden gehasht gespeichert)
$pdo->exec("INSERT IGNORE INTO roles (id, name) VALUES (1, 'patient'), (2, 'doctor'), (3, 'admin')");

$demoPasswort = 'HiDoctor2026!';
$hash = password_hash($demoPasswort, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT);

$konten = [
	// id, rolle, name, e-mail, telefon, geburtsdatum, versicherung
	[1, 3, 'Praxisverwaltung',      'verwaltung@hidoctor.example',    '0511 123456', null,         'gesetzlich'],
	[2, 2, 'Dr. med. Anna Berger',  'anna.berger@hidoctor.example',   '0511 123401', null,         'gesetzlich'],
	[3, 2, 'Dr. med. dent. Emre Yilmaz', 'emre.yilmaz@hidoctor.example', '0511 123402', null,      'gesetzlich'],
	[4, 2, 'Dr. med. Sara Ahmadi',  'sara.ahmadi@hidoctor.example',   '0511 123403', null,         'gesetzlich'],
	[5, 2, 'Dr. med. Thomas Weber', 'thomas.weber@hidoctor.example',  '0511 123404', null,         'gesetzlich'],
	[6, 2, 'Dr. med. Katarzyna Nowak', 'katarzyna.nowak@hidoctor.example', '0511 123405', null,    'gesetzlich'],
	[7, 2, 'Dr. med. Omar Haddad',  'omar.haddad@hidoctor.example',   '0511 123406', null,         'gesetzlich'],
	[8, 1, 'Sabine Klein',          'sabine.klein@hidoctor.example',  '0171 2345678', '1985-04-12', 'gesetzlich'],
	[9, 1, 'Max Mustermann',        'max.mustermann@hidoctor.example', '0172 3456789', '1992-09-03', 'privat'],
];

$stmt = $pdo->prepare(
	'INSERT IGNORE INTO users (id, role_id, name, email, password_hash, phone, birth_date, insurance_type)
	 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);
foreach ($konten as [$id, $rolle, $name, $email, $telefon, $geburt, $versicherung]) {
	$stmt->execute([$id, $rolle, $name, $email, $hash, $telefon, $geburt, $versicherung]);
}
ausgabe('Demo-Konten wurden angelegt (Passwort für alle: ' . $demoPasswort . ').', $istCli);

// 5) Beispieldaten: Fachgebiete, Ärzte, Leistungen, Sprechzeiten, Termine
$seed = (string) file_get_contents(__DIR__ . '/database/seed.sql');
foreach (array_filter(array_map('trim', explode(";\n", $seed))) as $anweisung) {
	$zeilen = array_filter(explode("\n", $anweisung), static fn ($z) => !str_starts_with(trim($z), '--'));
	if (trim(implode("\n", $zeilen)) !== '') {
		try {
			$pdo->exec($anweisung);
		} catch (PDOException $e) {
			// Bei erneuter Installation ohne reinstall sind die Daten schon da
			if ((string) $e->getCode() !== '23000') {
				throw $e;
			}
		}
	}
}
ausgabe('Beispieldaten wurden eingefügt: 6 Ärzte, 6 Fachgebiete, Sprechzeiten und Beispieltermine.', $istCli);

ausgabe('Fertig! Bitte install.php jetzt löschen oder umbenennen.', $istCli);
if ($istCli) {
	echo "Start: php -S 127.0.0.1:8000 -t public   →   http://127.0.0.1:8000/\n";
} else {
	echo '<p><a class="knopf" href="public/index.php">Zur HiDoctor Startseite</a></p></body></html>';
}
