<?php
declare(strict_types=1);

/*
 * HiDoctor – Hilfsfunktionen: Ausgabe, Weiterleitung, Meldungen, Formatierung
 */

// Jede Ausgabe von Nutzerdaten läuft über e() (Schutz vor XSS)
function e(?string $text): string
{
	return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function weiterleiten(string $ziel): never
{
	header('Location: ' . $ziel);
	exit;
}

// Einmalige Meldung nach einer Weiterleitung (Flash-Message)
function meldung_setzen(string $typ, string $text): void
{
	$_SESSION['meldung'] = ['typ' => $typ, 'text' => $text];
}

function meldung_html(): string
{
	if (empty($_SESSION['meldung'])) {
		return '';
	}
	$m = $_SESSION['meldung'];
	unset($_SESSION['meldung']);
	$klasse = $m['typ'] === 'error' ? 'meldung meldung-fehler' : 'meldung meldung-erfolg';
	return '<div class="' . $klasse . '" role="status">' . e($m['text']) . '</div>';
}

// Cache-Busting für CSS/JS: Dateiversion als Query-Parameter
function asset_url(string $pfad): string
{
	$datei = __DIR__ . '/../public/' . $pfad;
	$version = is_file($datei) ? (string) filemtime($datei) : '1';
	return $pfad . '?v=' . $version;
}

const ROLLE_LABEL = [
	'patient' => 'Patientin / Patient',
	'doctor'  => 'Ärztin / Arzt',
	'admin'   => 'Praxisverwaltung',
];

const STATUS_LABEL = [
	'gebucht'          => 'Gebucht',
	'bestaetigt'       => 'Bestätigt',
	'abgeschlossen'    => 'Abgeschlossen',
	'abgesagt'         => 'Abgesagt',
	'nicht_erschienen' => 'Nicht erschienen',
];

const WOCHENTAGE = [1 => 'Montag', 2 => 'Dienstag', 3 => 'Mittwoch', 4 => 'Donnerstag', 5 => 'Freitag', 6 => 'Samstag', 7 => 'Sonntag'];
const WOCHENTAGE_KURZ = [1 => 'Mo', 2 => 'Di', 3 => 'Mi', 4 => 'Do', 5 => 'Fr', 6 => 'Sa', 7 => 'So'];
const MONATE = [1 => 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'];

// '2026-12-14' -> 'Montag, 14. Dezember 2026'
function datum_lang(string $datum): string
{
	$ts = strtotime($datum);
	if ($ts === false) {
		return $datum;
	}
	return WOCHENTAGE[(int) date('N', $ts)] . ', ' . date('j', $ts) . '. ' . MONATE[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

// '2026-12-14' -> 'Mo, 14.12.'
function datum_kurz(string $datum): string
{
	$ts = strtotime($datum);
	if ($ts === false) {
		return $datum;
	}
	return WOCHENTAGE_KURZ[(int) date('N', $ts)] . ', ' . date('d.m.', $ts);
}

// '09:30:00' -> '09:30'
function zeit_kurz(?string $zeit): string
{
	return $zeit === null ? '' : substr($zeit, 0, 5);
}

function sterne(float $bewertung): string
{
	$voll = (int) round($bewertung);
	return str_repeat('★', $voll) . str_repeat('☆', max(0, 5 - $voll));
}

// Initialen für Avatar-Kreise, z. B. 'Sabine Klein' -> 'SK'
function initialen(string $name): string
{
	$teile = preg_split('/\s+/', trim($name)) ?: [];
	$buchstaben = '';
	foreach (array_slice($teile, 0, 2) as $teil) {
		$buchstaben .= mb_strtoupper(mb_substr($teil, 0, 1));
	}
	return $buchstaben;
}

// Foto der Ärztin: lokale Datei bevorzugen, sonst die Pexels-Quelle
// (Foto von Antoni Shkraba, siehe docs/Fotoquellen.md)
function foto_url(string $pfad): string
{
	if (is_file(__DIR__ . '/../public/' . $pfad)) {
		return $pfad;
	}
	return 'https://images.pexels.com/photos/6749773/pexels-photo-6749773.jpeg?auto=compress&cs=tinysrgb&w=1000';
}
