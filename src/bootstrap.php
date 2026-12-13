<?php
declare(strict_types=1);

/*
 * HiDoctor – wird als Erstes von jeder Seite eingebunden.
 * Lädt Konfiguration und Funktionen, sendet Sicherheits-Header, startet die Session.
 * Entwickelt von Hamid Khadir.
 */

$konfig = __DIR__ . '/../config/config.php';
if (!is_file($konfig)) {
	// Noch nicht installiert (z. B. frisch geklont): freundlicher Hinweis statt Fehlermeldung.
	http_response_code(503);
	header('Content-Type: text/html; charset=utf-8');
	exit('<!DOCTYPE html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
		. '<title>HiDoctor einrichten</title><style>body{font-family:system-ui,sans-serif;max-width:560px;margin:10vh auto;padding:0 16px;color:#0B2E4F;line-height:1.5}'
		. 'a.knopf{display:inline-block;background:#0E7C86;color:#fff;padding:10px 16px;border-radius:10px;text-decoration:none;font-weight:600}'
		. 'code{background:#E6F4F5;padding:2px 5px;border-radius:4px}</style></head><body>'
		. '<h1>HiDoctor ist noch nicht eingerichtet</h1>'
		. '<p>Die Installation legt die Konfiguration und die Datenbank mit Beispieldaten in einem Schritt an.</p>'
		. '<p><a class="knopf" href="../install.php?mode=install">Jetzt installieren</a></p>'
		. '<p>Läuft HiDoctor mit dem eingebauten PHP-Server, im Projektordner ausführen:<br><code>php install.php install</code></p>'
		. '</body></html>');
}
require_once $konfig;

require_once __DIR__ . '/hilfsfunktionen.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/termine.php';

// Fehler nie im Browser anzeigen, nur protokollieren
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Sicherheits-Header
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://images.pexels.com; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: DENY');

session_starten();
