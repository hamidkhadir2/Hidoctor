<?php
declare(strict_types=1);

/*
 * HiDoctor – Meine Termine (Patient)
 * Kommende Termine absagen, vergangene Termine einsehen.
 * Patienten sehen nur ihre eigenen Termine.
 */

require_once __DIR__ . '/../src/bootstrap.php';

$benutzer = anmeldung_pflicht(['patient']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	csrf_pruefen();
	$terminId = (int) ($_POST['termin_id'] ?? 0);
	// Nur eigene, noch aktive Termine können abgesagt werden
	$termin = sql(
		"SELECT id, appointment_date, start_time FROM appointments
		 WHERE id = ? AND patient_id = ? AND status IN ('gebucht', 'bestaetigt')",
		[$terminId, $benutzer['id']]
	)->fetch();
	if ($termin !== false && strtotime($termin['appointment_date'] . ' ' . $termin['start_time']) > time()) {
		termin_absagen($terminId);
		protokollieren((int) $benutzer['id'], 'appointment_cancelled');
		meldung_setzen('erfolg', 'Ihr Termin wurde abgesagt. Das Zeitfenster ist wieder frei.');
	} else {
		meldung_setzen('error', 'Dieser Termin kann nicht mehr abgesagt werden.');
	}
	weiterleiten('meine_termine.php');
}

$termine = sql(
	'SELECT a.*, u.name AS arzt_name, s.name AS specialty_name, d.room, d.image, d.id AS arzt_id
	 FROM appointments a
	 JOIN doctors d ON d.id = a.doctor_id
	 JOIN users u ON u.id = d.user_id
	 JOIN specialties s ON s.id = d.specialty_id
	 WHERE a.patient_id = ?
	 ORDER BY a.appointment_date DESC, a.start_time DESC',
	[$benutzer['id']]
)->fetchAll();

$kommende = array_filter($termine, static fn ($t) =>
	in_array($t['status'], ['gebucht', 'bestaetigt'], true)
	&& strtotime($t['appointment_date'] . ' ' . $t['start_time']) > time());
$vergangene = array_diff_key($termine, $kommende);

$seitenTitel = 'Meine Termine';
$aktuelleSeite = 'meine_termine.php';
require __DIR__ . '/../includes/header.php';

function termin_karte(array $termin, bool $absagbar): void
{
	?>
	<article class="karte" style="margin-bottom:1rem">
		<div class="arzt-kopf">
			<img src="<?= e($termin['image']) ?>" width="64" height="64" alt="">
			<div>
				<h3 style="margin:0"><?= e($termin['arzt_name']) ?></h3>
				<div class="arzt-fach"><?= e($termin['specialty_name']) ?> · <?= e($termin['reason']) ?></div>
			</div>
			<span class="status status-<?= e($termin['status']) ?>" style="margin-left:auto">
				<?= e(STATUS_LABEL[$termin['status']] ?? $termin['status']) ?>
			</span>
		</div>
		<p style="margin:.8rem 0">
			<strong>📅 <?= e(datum_lang($termin['appointment_date'])) ?></strong>,
			<?= e(zeit_kurz($termin['start_time'])) ?>–<?= e(zeit_kurz($termin['end_time'])) ?> Uhr ·
			📍 <?= e($termin['room']) ?>, Georgstraße 12 ·
			Code: <strong><?= e($termin['code']) ?></strong>
		</p>
		<?php if ($absagbar): ?>
			<div class="aktionen">
				<form method="post" action="meine_termine.php"
				      data-rueckfrage="Möchten Sie diesen Termin wirklich absagen?">
					<?= csrf_feld() ?>
					<input type="hidden" name="termin_id" value="<?= (int) $termin['id'] ?>">
					<button class="knopf knopf-gefahr knopf-klein" type="submit">Termin absagen</button>
				</form>
				<a class="knopf knopf-leise knopf-klein" href="arzt.php?id=<?= (int) $termin['arzt_id'] ?>">Neuen Termin wählen</a>
			</div>
		<?php endif; ?>
	</article>
	<?php
}
?>

<section class="abschnitt">
	<h1>Meine Termine</h1>
	<p><a class="knopf knopf-gelb" href="index.php#aerzte">+ Neuen Termin buchen</a></p>

	<h2 style="margin-top:2rem">Kommende Termine (<?= count($kommende) ?>)</h2>
	<?php if ($kommende === []): ?>
		<div class="karte"><p style="margin:0">Sie haben zurzeit keinen kommenden Termin.
		<a href="index.php#aerzte">Jetzt einen Termin buchen</a></p></div>
	<?php else: ?>
		<?php foreach ($kommende as $termin) { termin_karte($termin, true); } ?>
	<?php endif; ?>

	<?php if ($vergangene !== []): ?>
		<h2 style="margin-top:2rem">Frühere &amp; abgesagte Termine</h2>
		<?php foreach ($vergangene as $termin) { termin_karte($termin, false); } ?>
	<?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
