<?php
declare(strict_types=1);

/*
 * HiDoctor – Sprechstunde (Arzt)
 * Eigene Termine sehen, bestätigen, abschließen oder absagen.
 * Ärzte sehen nur Termine ihrer eigenen Sprechstunde.
 */

require_once __DIR__ . '/../src/bootstrap.php';

$benutzer = anmeldung_pflicht(['doctor']);
$arztId = (int) $benutzer['doctor_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	csrf_pruefen();
	$terminId = (int) ($_POST['termin_id'] ?? 0);
	$aktion = (string) ($_POST['aktion'] ?? '');
	$neuerStatus = [
		'bestaetigen' => 'bestaetigt',
		'abschliessen' => 'abgeschlossen',
		'nicht_erschienen' => 'nicht_erschienen',
	][$aktion] ?? null;

	// Nur eigene Termine ändern
	$termin = sql('SELECT id FROM appointments WHERE id = ? AND doctor_id = ?', [$terminId, $arztId])->fetch();
	if ($termin !== false && $aktion === 'absagen') {
		termin_absagen($terminId);
		meldung_setzen('erfolg', 'Der Termin wurde abgesagt. Das Zeitfenster ist wieder frei.');
	} elseif ($termin !== false && $neuerStatus !== null) {
		sql('UPDATE appointments SET status = ? WHERE id = ?', [$neuerStatus, $terminId]);
		meldung_setzen('erfolg', 'Status wurde geändert: ' . STATUS_LABEL[$neuerStatus] . '.');
	} else {
		meldung_setzen('error', 'Diese Aktion ist nicht möglich.');
	}
	protokollieren((int) $benutzer['id'], 'appointment_status_changed');
	weiterleiten('arzt_termine.php' . (isset($_POST['datum']) ? '?datum=' . urlencode((string) $_POST['datum']) : ''));
}

$datum = (string) ($_GET['datum'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $datum)) {
	$datum = date('Y-m-d');
}

$termine = sql(
	'SELECT a.*, u.name AS patient_name, u.phone AS patient_phone, u.birth_date
	 FROM appointments a
	 JOIN users u ON u.id = a.patient_id
	 WHERE a.doctor_id = ? AND a.appointment_date = ?
	 ORDER BY a.start_time',
	[$arztId, $datum]
)->fetchAll();

$seitenTitel = 'Meine Sprechstunde';
$aktuelleSeite = 'arzt_termine.php';
require __DIR__ . '/../includes/header.php';
?>

<section class="abschnitt">
	<h1>Meine Sprechstunde</h1>
	<p>Termine am <strong><?= e(datum_lang($datum)) ?></strong> – <?= count($termine) ?> Patient(en).</p>

	<form method="get" action="arzt_termine.php" style="display:flex;gap:.7rem;flex-wrap:wrap;margin-bottom:1.4rem">
		<div>
			<label for="datum">Tag auswählen</label>
			<input id="datum" name="datum" type="date" value="<?= e($datum) ?>">
		</div>
		<div style="align-self:end"><button class="knopf" type="submit">Anzeigen</button></div>
		<div style="align-self:end">
			<a class="knopf knopf-leise" href="arzt_termine.php?datum=<?= e(date('Y-m-d')) ?>">Heute</a>
			<a class="knopf knopf-leise" href="arzt_termine.php?datum=<?= e(date('Y-m-d', strtotime('+1 day'))) ?>">Morgen</a>
		</div>
	</form>

	<?php if ($termine === []): ?>
		<div class="karte"><p style="margin:0">An diesem Tag sind keine Termine gebucht.</p></div>
	<?php else: ?>
		<div class="karte tabelle-huelle">
			<table class="termine">
				<thead>
					<tr><th>Uhrzeit</th><th>Patient</th><th>Grund</th><th>Versicherung</th><th>Status</th><th>Aktion</th></tr>
				</thead>
				<tbody>
				<?php foreach ($termine as $termin): ?>
					<tr>
						<td><strong><?= e(zeit_kurz($termin['start_time'])) ?></strong>–<?= e(zeit_kurz($termin['end_time'])) ?></td>
						<td>
							<strong><?= e($termin['patient_name']) ?></strong><br>
							<span style="color:var(--text-leise)">
								<?= $termin['birth_date'] ? 'geb. ' . e(date('d.m.Y', strtotime($termin['birth_date']))) : '' ?>
								<?= $termin['patient_phone'] ? ' · ' . e($termin['patient_phone']) : '' ?>
							</span>
							<?php if (!empty($termin['notes'])): ?>
								<br><em>„<?= e($termin['notes']) ?>“</em>
							<?php endif; ?>
						</td>
						<td><?= e($termin['reason']) ?><br><span style="color:var(--text-leise)"><?= e($termin['code']) ?></span></td>
						<td><?= e(ucfirst($termin['insurance_type'])) ?></td>
						<td><span class="status status-<?= e($termin['status']) ?>"><?= e(STATUS_LABEL[$termin['status']] ?? $termin['status']) ?></span></td>
						<td>
							<?php if (in_array($termin['status'], ['gebucht', 'bestaetigt'], true)): ?>
								<div class="aktionen">
									<?php if ($termin['status'] === 'gebucht'): ?>
										<form method="post"><?= csrf_feld() ?>
											<input type="hidden" name="termin_id" value="<?= (int) $termin['id'] ?>">
											<input type="hidden" name="datum" value="<?= e($datum) ?>">
											<button class="knopf knopf-klein" name="aktion" value="bestaetigen">Bestätigen</button>
										</form>
									<?php endif; ?>
									<form method="post"><?= csrf_feld() ?>
										<input type="hidden" name="termin_id" value="<?= (int) $termin['id'] ?>">
										<input type="hidden" name="datum" value="<?= e($datum) ?>">
										<button class="knopf knopf-leise knopf-klein" name="aktion" value="abschliessen">Abgeschlossen</button>
									</form>
									<form method="post" data-rueckfrage="Termin wirklich absagen?"><?= csrf_feld() ?>
										<input type="hidden" name="termin_id" value="<?= (int) $termin['id'] ?>">
										<input type="hidden" name="datum" value="<?= e($datum) ?>">
										<button class="knopf knopf-gefahr knopf-klein" name="aktion" value="absagen">Absagen</button>
									</form>
								</div>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
