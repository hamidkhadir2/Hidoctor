<?php
declare(strict_types=1);

/*
 * HiDoctor – Übersicht nach der Anmeldung
 * Jede Rolle sieht ihre wichtigsten Zahlen und nächsten Schritte.
 */

require_once __DIR__ . '/../src/bootstrap.php';

$benutzer = anmeldung_pflicht();
$rolle = $benutzer['rolle'];

$seitenTitel = 'Übersicht';
$aktuelleSeite = 'dashboard.php';
require __DIR__ . '/../includes/header.php';
?>

<section class="abschnitt">
	<h1>Guten Tag, <?= e($benutzer['name']) ?></h1>
	<p class="arzt-fach"><?= e(ROLLE_LABEL[$rolle] ?? '') ?> · HiDoctor Praxiszentrum Hannover</p>

	<?php if ($rolle === 'patient'): ?>
		<?php
		$naechster = sql(
			"SELECT a.appointment_date, a.start_time, u.name AS arzt_name
			 FROM appointments a
			 JOIN doctors d ON d.id = a.doctor_id
			 JOIN users u ON u.id = d.user_id
			 WHERE a.patient_id = ? AND a.status IN ('gebucht', 'bestaetigt')
			   AND CONCAT(a.appointment_date, ' ', a.start_time) > NOW()
			 ORDER BY a.appointment_date, a.start_time LIMIT 1",
			[$benutzer['id']]
		)->fetch();
		$anzahl = (int) sql(
			"SELECT COUNT(*) FROM appointments WHERE patient_id = ? AND status IN ('gebucht', 'bestaetigt')",
			[$benutzer['id']]
		)->fetchColumn();
		?>
		<div class="raster raster-3" style="margin:1.4rem 0">
			<div class="karte statistik"><strong><?= $anzahl ?></strong><span>aktive Termine</span></div>
			<div class="karte statistik">
				<strong><?= $naechster === false ? '—' : e(datum_kurz($naechster['appointment_date'])) ?></strong>
				<span><?= $naechster === false ? 'kein kommender Termin' : 'nächster Termin um ' . e(zeit_kurz($naechster['start_time'])) . ' Uhr bei ' . e($naechster['arzt_name']) ?></span>
			</div>
			<div class="karte statistik"><strong>24/7</strong><span>online buchbar</span></div>
		</div>
		<p>
			<a class="knopf knopf-gelb" href="index.php#termin">Neuen Termin buchen</a>
			<a class="knopf knopf-leise" href="meine_termine.php">Meine Termine verwalten</a>
		</p>

	<?php elseif ($rolle === 'doctor'): ?>
		<?php
		$heute = (int) sql(
			"SELECT COUNT(*) FROM appointments
			 WHERE doctor_id = ? AND appointment_date = CURDATE() AND status IN ('gebucht', 'bestaetigt')",
			[$benutzer['doctor_id']]
		)->fetchColumn();
		$woche = (int) sql(
			"SELECT COUNT(*) FROM appointments
			 WHERE doctor_id = ? AND appointment_date BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY
			   AND status IN ('gebucht', 'bestaetigt')",
			[$benutzer['doctor_id']]
		)->fetchColumn();
		$offen = (int) sql(
			"SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND status = 'gebucht'",
			[$benutzer['doctor_id']]
		)->fetchColumn();
		?>
		<div class="raster raster-3" style="margin:1.4rem 0">
			<div class="karte statistik"><strong><?= $heute ?></strong><span>Patienten heute</span></div>
			<div class="karte statistik"><strong><?= $woche ?></strong><span>Termine in 7 Tagen</span></div>
			<div class="karte statistik"><strong><?= $offen ?></strong><span>noch zu bestätigen</span></div>
		</div>
		<p><a class="knopf" href="arzt_termine.php">Zur Sprechstunde</a></p>

	<?php else: /* admin */ ?>
		<?php
		$patienten = (int) sql("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = 'patient'")->fetchColumn();
		$aerzte = (int) sql("SELECT COUNT(*) FROM appointments WHERE status = 'gebucht'")->fetchColumn();
		$heute = (int) sql("SELECT COUNT(*) FROM appointments WHERE appointment_date = CURDATE() AND status IN ('gebucht', 'bestaetigt')")->fetchColumn();
		?>
		<div class="raster raster-3" style="margin:1.4rem 0">
			<div class="karte statistik"><strong><?= $patienten ?></strong><span>registrierte Patienten</span></div>
			<div class="karte statistik"><strong><?= $aerzte ?></strong><span>offene Buchungen</span></div>
			<div class="karte statistik"><strong><?= $heute ?></strong><span>Termine heute</span></div>
		</div>
		<p><a class="knopf" href="admin.php">Zur Praxisverwaltung</a></p>
	<?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
