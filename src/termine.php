<?php
declare(strict_types=1);

/*
 * HiDoctor – Terminlogik
 * Freie Zeitfenster entstehen aus den Sprechzeiten (working_hours) eines Arztes,
 * abzüglich Mittagspause, bereits gebuchter Termine und vergangener Zeiten.
 */

// Alle aktiven Ärzte mit Fachgebiet, optional gefiltert
function aerzte_suchen(string $suche = '', int $fachgebietId = 0, string $sprache = ''): array
{
	$bedingungen = ['d.is_active = 1', 'u.is_active = 1'];
	$werte = [];

	if ($suche !== '') {
		$bedingungen[] = '(u.name LIKE ? OR s.name LIKE ?)';
		$werte[] = '%' . $suche . '%';
		$werte[] = '%' . $suche . '%';
	}
	if ($fachgebietId > 0) {
		$bedingungen[] = 'd.specialty_id = ?';
		$werte[] = $fachgebietId;
	}
	if ($sprache !== '') {
		$bedingungen[] = 'd.languages LIKE ?';
		$werte[] = '%' . $sprache . '%';
	}

	return sql(
		'SELECT d.id, d.title, d.bio, d.languages, d.rating, d.reviews_count, d.room, d.image,
		        u.name, s.id AS specialty_id, s.name AS specialty_name
		 FROM doctors d
		 JOIN users u ON u.id = d.user_id
		 JOIN specialties s ON s.id = d.specialty_id
		 WHERE ' . implode(' AND ', $bedingungen) . '
		 ORDER BY d.rating DESC, u.name',
		$werte
	)->fetchAll();
}

function arzt_laden(int $arztId): ?array
{
	$arzt = sql(
		'SELECT d.id, d.title, d.bio, d.languages, d.rating, d.reviews_count, d.room, d.image, d.is_active,
		        u.name, u.email, s.id AS specialty_id, s.name AS specialty_name, s.description AS specialty_description
		 FROM doctors d
		 JOIN users u ON u.id = d.user_id
		 JOIN specialties s ON s.id = d.specialty_id
		 WHERE d.id = ?',
		[$arztId]
	)->fetch();
	return $arzt === false ? null : $arzt;
}

function fachgebiete(): array
{
	return sql(
		'SELECT s.id, s.name, s.description, s.icon, COUNT(d.id) AS aerzte_anzahl
		 FROM specialties s
		 LEFT JOIN doctors d ON d.specialty_id = s.id AND d.is_active = 1
		 GROUP BY s.id, s.name, s.description, s.icon
		 ORDER BY s.name'
	)->fetchAll();
}

function leistungen_fuer_fachgebiet(int $fachgebietId): array
{
	return sql(
		'SELECT id, name, duration_min, description FROM services WHERE specialty_id = ? ORDER BY name',
		[$fachgebietId]
	)->fetchAll();
}

function sprechzeiten(int $arztId): array
{
	$zeiten = [];
	foreach (sql('SELECT * FROM working_hours WHERE doctor_id = ? ORDER BY weekday', [$arztId])->fetchAll() as $zeile) {
		$zeiten[(int) $zeile['weekday']] = $zeile;
	}
	return $zeiten;
}

/*
 * Freie Zeitfenster eines Arztes an einem Tag.
 * Rückgabe: Liste von 'HH:MM'-Zeiten, z. B. ['08:00', '08:20', ...]
 */
function freie_zeiten(int $arztId, string $datum): array
{
	$ts = strtotime($datum);
	if ($ts === false) {
		return [];
	}
	// Nur heute bis BUCHUNG_TAGE_VORAUS Tage im Voraus
	$heute = strtotime(date('Y-m-d'));
	if ($ts < $heute || $ts > $heute + BUCHUNG_TAGE_VORAUS * 86400) {
		return [];
	}

	$sprechzeit = sql(
		'SELECT * FROM working_hours WHERE doctor_id = ? AND weekday = ?',
		[$arztId, (int) date('N', $ts)]
	)->fetch();
	if ($sprechzeit === false) {
		return [];   // an diesem Wochentag keine Sprechzeit
	}

	$gebucht = [];
	foreach (sql(
		"SELECT start_time FROM appointments
		 WHERE doctor_id = ? AND appointment_date = ? AND status IN ('gebucht', 'bestaetigt')",
		[$arztId, $datum]
	)->fetchAll() as $termin) {
		$gebucht[zeit_kurz($termin['start_time'])] = true;
	}

	$schritt = max(5, (int) $sprechzeit['slot_minutes']) * 60;
	$beginn = strtotime($datum . ' ' . $sprechzeit['start_time']);
	$ende = strtotime($datum . ' ' . $sprechzeit['end_time']);
	$pauseVon = $sprechzeit['break_start'] ? strtotime($datum . ' ' . $sprechzeit['break_start']) : null;
	$pauseBis = $sprechzeit['break_end'] ? strtotime($datum . ' ' . $sprechzeit['break_end']) : null;
	$jetzt = time() + 3600;   // mindestens eine Stunde Vorlauf

	$frei = [];
	for ($zeit = $beginn; $zeit + $schritt <= $ende; $zeit += $schritt) {
		if ($pauseVon !== null && $zeit >= $pauseVon && $zeit < $pauseBis) {
			continue;
		}
		if ($zeit < $jetzt) {
			continue;
		}
		$uhrzeit = date('H:i', $zeit);
		if (!isset($gebucht[$uhrzeit])) {
			$frei[] = $uhrzeit;
		}
	}
	return $frei;
}

// Die nächsten Tage mit mindestens einem freien Termin (für die Arztseite)
function naechste_tage(int $arztId, int $anzahlTage = 14): array
{
	$tage = [];
	for ($i = 0; $i <= $anzahlTage; $i++) {
		$datum = date('Y-m-d', strtotime('+' . $i . ' days'));
		$tage[] = ['datum' => $datum, 'zeiten' => freie_zeiten($arztId, $datum)];
	}
	return $tage;
}

// Erster freier Termin eines Arztes, z. B. für die Arztkarte auf der Startseite
function naechster_termin(int $arztId): ?array
{
	foreach (naechste_tage($arztId) as $tag) {
		if ($tag['zeiten'] !== []) {
			return ['datum' => $tag['datum'], 'zeit' => $tag['zeiten'][0]];
		}
	}
	return null;
}

function buchungscode(): string
{
	// Gut lesbarer Code ohne verwechselbare Zeichen (kein 0/O, 1/I)
	$zeichen = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
	$code = 'HD-';
	for ($i = 0; $i < 6; $i++) {
		$code .= $zeichen[random_int(0, strlen($zeichen) - 1)];
	}
	return $code;
}

/*
 * Termin buchen. Die Spalte active_slot ist UNIQUE und verhindert,
 * dass zwei Patienten dasselbe Zeitfenster bekommen – auch bei
 * gleichzeitigem Klicken. Bei einer Absage wird sie auf NULL gesetzt,
 * damit der Platz wieder frei wird.
 */
function termin_buchen(array $patient, int $arztId, int $leistungId, string $datum, string $zeit, string $grund, string $notiz, string $versicherung): array
{
	if (!in_array($zeit, freie_zeiten($arztId, $datum), true)) {
		return ['ok' => false, 'fehler' => 'Dieses Zeitfenster ist leider gerade vergeben. Bitte wählen Sie eine andere Uhrzeit.'];
	}

	$leistung = sql('SELECT duration_min FROM services WHERE id = ?', [$leistungId])->fetch();
	$dauer = $leistung === false ? 20 : (int) $leistung['duration_min'];
	$ende = date('H:i:s', strtotime($datum . ' ' . $zeit) + $dauer * 60);
	$code = buchungscode();

	try {
		sql(
			'INSERT INTO appointments
			 (code, patient_id, doctor_id, service_id, appointment_date, start_time, end_time,
			  reason, notes, insurance_type, status, active_slot)
			 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
			[
				$code, $patient['id'], $arztId, $leistungId, $datum, $zeit . ':00', $ende,
				$grund, $notiz, $versicherung, 'gebucht',
				$arztId . '-' . $datum . '-' . $zeit,
			]
		);
	} catch (PDOException $e) {
		if ((string) $e->getCode() === '23000') {   // UNIQUE-Verletzung: Platz gerade vergeben
			return ['ok' => false, 'fehler' => 'Dieses Zeitfenster wurde gerade von jemand anderem gebucht. Bitte wählen Sie eine andere Uhrzeit.'];
		}
		throw $e;
	}

	protokollieren((int) $patient['id'], 'appointment_booked');
	return ['ok' => true, 'code' => $code, 'id' => (int) db()->lastInsertId()];
}

// Termin absagen und das Zeitfenster wieder freigeben
function termin_absagen(int $terminId): void
{
	sql("UPDATE appointments SET status = 'abgesagt', active_slot = NULL WHERE id = ?", [$terminId]);
}
