<?php
declare(strict_types=1);

/*
 * HiDoctor – Schutz vor CSRF
 * Jedes POST-Formular enthält ein zufälliges Token aus der Session.
 */

function csrf_token(): string
{
	if (empty($_SESSION['csrf'])) {
		$_SESSION['csrf'] = bin2hex(random_bytes(32));
	}
	return $_SESSION['csrf'];
}

function csrf_feld(): string
{
	return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

// Bei jedem POST aufrufen – bricht ab, wenn das Token fehlt oder falsch ist
function csrf_pruefen(): void
{
	$gesendet = $_POST['csrf_token'] ?? '';
	if (!is_string($gesendet) || !hash_equals(csrf_token(), $gesendet)) {
		http_response_code(403);
		exit('Ungültige Anfrage. Bitte die Seite neu laden und erneut versuchen.');
	}
}
