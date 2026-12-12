<?php
declare(strict_types=1);

/*
 * HiDoctor – Datenbankverbindung (PDO)
 * Nur Prepared Statements, Fehler als Exception, keine Emulation.
 */

function db(): PDO
{
	static $pdo = null;   // eine Verbindung pro Seitenaufruf

	if ($pdo === null) {
		$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

		$optionen = [
			PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
			PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
			PDO::ATTR_EMULATE_PREPARES => false,
		];

		try {
			$pdo = new PDO($dsn, DB_USER, DB_PASS, $optionen);
		} catch (PDOException $e) {
			// Details nur ins Log, Nutzer sieht eine allgemeine Meldung
			error_log('HiDoctor DB-Verbindung: ' . $e->getMessage());
			http_response_code(500);
			exit('Die Anwendung ist gerade nicht erreichbar. Bitte später erneut versuchen.');
		}
	}

	return $pdo;
}

// Kurzform: Abfrage vorbereiten, ausführen, Statement zurückgeben
function sql(string $abfrage, array $werte = []): PDOStatement
{
	$stmt = db()->prepare($abfrage);
	$stmt->execute($werte);
	return $stmt;
}
