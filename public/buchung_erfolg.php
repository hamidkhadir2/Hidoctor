<?php
declare(strict_types=1);

/* HiDoctor – Buchungsbestätigung mit Buchungscode */

require_once __DIR__ . '/../src/bootstrap.php';

$benutzer = anmeldung_pflicht(['patient']);
$code = (string) ($_GET['code'] ?? '');

$termin = sql(
	'SELECT a.*, u.name AS arzt_name, s.name AS specialty_name, d.room
	 FROM appointments a
	 JOIN doctors d ON d.id = a.doctor_id
	 JOIN users u ON u.id = d.user_id
	 JOIN specialties s ON s.id = d.specialty_id
	 WHERE a.code = ? AND a.patient_id = ?',
	[$code, $benutzer['id']]
)->fetch();

if ($termin === false) {
	meldung_setzen('error', 'Diese Buchung wurde nicht gefunden.');
	weiterleiten('meine_termine.php');
}

$seitenTitel = 'Termin gebucht';
$aktuelleSeite = 'meine_termine.php';
require __DIR__ . '/../includes/header.php';
?>

<section class="abschnitt">
	<ol class="buchungs-schritte" aria-label="Buchungsschritte">
		<li class="fertig">1. Arzt &amp; Zeit ✓</li>
		<li class="fertig">2. Besuchsgrund ✓</li>
		<li class="aktiv" aria-current="step">3. Bestätigung</li>
	</ol>

	<div class="karte" style="max-width:640px;margin:0 auto;text-align:center">
		<p style="font-size:3rem;margin:0" aria-hidden="true">✓</p>
		<h1>Ihr Termin ist gebucht!</h1>
		<p>Vielen Dank, <?= e($benutzer['name']) ?>. Ihr Buchungscode lautet:</p>
		<div class="buchungscode" data-buchungscode><?= e($termin['code']) ?></div>

		<div class="zusammenfassung" style="text-align:left">
			<dl>
				<dt>Arzt</dt><dd><?= e($termin['arzt_name']) ?> (<?= e($termin['specialty_name']) ?>)</dd>
				<dt>Datum</dt><dd><?= e(datum_lang($termin['appointment_date'])) ?></dd>
				<dt>Uhrzeit</dt><dd><?= e(zeit_kurz($termin['start_time'])) ?>–<?= e(zeit_kurz($termin['end_time'])) ?> Uhr</dd>
				<dt>Grund</dt><dd><?= e($termin['reason']) ?></dd>
				<dt>Ort</dt><dd><?= e($termin['room']) ?>, Georgstraße 12, 30159 Hannover</dd>
				<dt>Status</dt><dd><span class="status status-<?= e($termin['status']) ?>"><?= e(STATUS_LABEL[$termin['status']] ?? $termin['status']) ?></span></dd>
			</dl>
		</div>

		<p style="margin-top:1rem">Bitte bringen Sie Ihre Versichertenkarte mit und kommen Sie 10 Minuten früher.</p>
		<p>
			<a class="knopf" href="meine_termine.php">Meine Termine ansehen</a>
			<a class="knopf knopf-leise" href="index.php">Weiteren Termin buchen</a>
		</p>
	</div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
