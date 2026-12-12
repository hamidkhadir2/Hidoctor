<?php
declare(strict_types=1);

/*
 * HiDoctor – Anmeldung, Sitzung und Zugriffskontrolle
 * Rollen: patient, doctor, admin. Deny by default auf jeder geschützten Seite.
 */

function session_starten(): void
{
	session_set_cookie_params([
		'lifetime' => 0,
		'path'     => '/',
		'secure'   => !empty($_SERVER['HTTPS']),
		'httponly' => true,
		'samesite' => 'Lax',
	]);
	session_name('HIDOCTORSESSID');
	session_start();

	if (isset($_SESSION['letzte_aktivitaet']) && time() - $_SESSION['letzte_aktivitaet'] > SESSION_TIMEOUT) {
		$_SESSION = [];
		session_regenerate_id(true);
		$_SESSION['meldung'] = ['typ' => 'error', 'text' => 'Sie wurden wegen Inaktivität abgemeldet.'];
	}
	$_SESSION['letzte_aktivitaet'] = time();
}

function client_ip(): string
{
	return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function protokollieren(?int $userId, string $aktion): void
{
	sql('INSERT INTO activity_log (user_id, action, ip) VALUES (?, ?, ?)', [$userId, $aktion, client_ip()]);
}

function login_gesperrt(string $email): bool
{
	$anzahl = sql(
		'SELECT COUNT(*) FROM login_attempts
		 WHERE email = ? AND success = 0 AND attempted_at > NOW() - INTERVAL ' . LOGIN_SPERRE_MINUTEN . ' MINUTE',
		[$email]
	)->fetchColumn();
	return (int) $anzahl >= LOGIN_MAX_VERSUCHE;
}

/*
 * Prüft E-Mail und Passwort. Die Fehlermeldung ist bewusst immer gleich
 * (verrät nicht, ob es die E-Mail gibt).
 */
function anmelden(string $email, string $passwort): bool
{
	if (login_gesperrt($email)) {
		return false;
	}

	$benutzer = sql(
		'SELECT id, password_hash, is_active FROM users WHERE email = ?',
		[$email]
	)->fetch();

	$ok = $benutzer !== false
		&& (int) $benutzer['is_active'] === 1
		&& password_verify($passwort, $benutzer['password_hash']);

	sql('INSERT INTO login_attempts (email, ip, success) VALUES (?, ?, ?)', [$email, client_ip(), $ok ? 1 : 0]);

	if (!$ok) {
		protokollieren(isset($benutzer['id']) ? (int) $benutzer['id'] : null, 'login_failed');
		return false;
	}

	session_regenerate_id(true);   // gegen Session Fixation
	$_SESSION['user_id'] = (int) $benutzer['id'];
	protokollieren((int) $benutzer['id'], 'login_success');
	return true;
}

function abmelden(): void
{
	if (isset($_SESSION['user_id'])) {
		protokollieren((int) $_SESSION['user_id'], 'logout');
	}
	$_SESSION = [];
	session_regenerate_id(true);
}

// Angemeldeten Benutzer immer frisch aus der DB laden – Rolle nie aus dem Formular
function aktueller_benutzer(): ?array
{
	static $benutzer = false;
	if ($benutzer === false) {
		$benutzer = null;
		if (isset($_SESSION['user_id'])) {
			$zeile = sql(
				'SELECT u.id, u.name, u.email, u.phone, u.birth_date, u.insurance_type, u.is_active,
				        r.name AS rolle, d.id AS doctor_id
				 FROM users u
				 JOIN roles r ON r.id = u.role_id
				 LEFT JOIN doctors d ON d.user_id = u.id
				 WHERE u.id = ?',
				[$_SESSION['user_id']]
			)->fetch();
			if ($zeile !== false && (int) $zeile['is_active'] === 1) {
				$zeile['id'] = (int) $zeile['id'];
				$zeile['doctor_id'] = $zeile['doctor_id'] === null ? null : (int) $zeile['doctor_id'];
				$benutzer = $zeile;
			} else {
				$_SESSION = [];   // deaktiviert oder gelöscht → abmelden
			}
		}
	}
	return $benutzer;
}

/*
 * Am Anfang jeder geschützten Seite aufrufen.
 * $rollen = erlaubte Rollen, z. B. ['doctor', 'admin']. Leer = alle angemeldeten.
 */
function anmeldung_pflicht(array $rollen = []): array
{
	$benutzer = aktueller_benutzer();
	if ($benutzer === null) {
		// Nach der Anmeldung zur gewünschten Seite zurück
		$_SESSION['nach_login'] = basename($_SERVER['SCRIPT_NAME'] ?? 'dashboard.php')
			. (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');
		weiterleiten('login.php');
	}
	if ($rollen !== [] && !in_array($benutzer['rolle'], $rollen, true)) {
		http_response_code(403);
		exit('Keine Berechtigung für diese Seite.');
	}
	return $benutzer;
}

function passwort_hashen(string $passwort): string
{
	// Argon2id, falls verfügbar, sonst der PHP-Standard
	return password_hash($passwort, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT);
}
