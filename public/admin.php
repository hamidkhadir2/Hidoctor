<?php
declare(strict_types=1);

/*
 * HiDoctor – Praxisverwaltung (Empfang)
 * Alle Termine und Patienten der Praxis Dr. Berger im Blick,
 * Termine bei Bedarf absagen.
 */

require_once __DIR__ . '/../src/bootstrap.php';

$benutzer = anmeldung_pflicht(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	csrf_pruefen();
	$terminId = (int) ($_POST['termin_id'] ?? 0);
	if ($terminId > 0) {
		termin_absagen($terminId);
		protokollieren((int) $benutzer['id'], 'admin_appointment_cancelled');
		meldung_setzen('erfolg', 'Der Termin wurde abgesagt. Das Zeitfenster ist wieder frei.');
	}
	weiterleiten('admin.php');
}

$termine = sql(
	'SELECT a.id, a.appointment_date, a.start_time, a.reason, a.status, a.code, a.insurance_type,
	        p.name AS patient_name, p.phone AS patient_phone
	 FROM appointments a
	 JOIN users p ON p.id = a.patient_id
	 WHERE a.appointment_date >= CURDATE()
	 ORDER BY a.appointment_date, a.start_time
	 LIMIT 50'
)->fetchAll();

$patienten = sql(
	"SELECT u.name, u.email, u.phone, u.birth_date, u.insurance_type,
	        COUNT(a.id) AS termine_anzahl
	 FROM users u
	 JOIN roles r ON r.id = u.role_id AND r.name = 'patient'
	 LEFT JOIN appointments a ON a.patient_id = u.id
	 GROUP BY u.id, u.name, u.email, u.phone, u.birth_date, u.insurance_type
	 ORDER BY u.name"
)->fetchAll();

$seitenTitel = 'Praxisverwaltung';
$aktuelleSeite = 'admin.php';
require __DIR__ . '/../includes/header.php';
?>

<section class="abschnitt">
	<h1>Praxisverwaltung</h1>
	<p>Empfang der Praxis Dr. Berger: kommende Termine und registrierte Patienten.</p>

	<h2 style="margin-top:2rem">Kommende Termine (<?= count($termine) ?>)</h2>
	<div class="karte tabelle-huelle">
		<table class="termine">
			<thead><tr><th>Datum</th><th>Patient</th><th>Grund</th><th>Versicherung</th><th>Status</th><th>Aktion</th></tr></thead>
			<tbody>
			<?php foreach ($termine as $termin): ?>
				<tr>
					<td><strong><?= e(datum_kurz($termin['appointment_date'])) ?></strong> <?= e(zeit_kurz($termin['start_time'])) ?> Uhr</td>
					<td><?= e($termin['patient_name']) ?>
						<?php if ($termin['patient_phone']): ?><br><span style="color:var(--text-leise)"><?= e($termin['patient_phone']) ?></span><?php endif; ?></td>
					<td><?= e($termin['reason']) ?> <span style="color:var(--text-leise)">(<?= e($termin['code']) ?>)</span></td>
					<td><?= e(ucfirst($termin['insurance_type'])) ?></td>
					<td><span class="status status-<?= e($termin['status']) ?>"><?= e(STATUS_LABEL[$termin['status']] ?? $termin['status']) ?></span></td>
					<td>
						<?php if (in_array($termin['status'], ['gebucht', 'bestaetigt'], true)): ?>
							<form method="post" data-rueckfrage="Termin wirklich absagen?"><?= csrf_feld() ?>
								<input type="hidden" name="termin_id" value="<?= (int) $termin['id'] ?>">
								<button class="knopf knopf-gefahr knopf-klein" type="submit">Absagen</button>
							</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			<?php if ($termine === []): ?>
				<tr><td colspan="6">Keine kommenden Termine.</td></tr>
			<?php endif; ?>
			</tbody>
		</table>
	</div>

	<h2 style="margin-top:2rem">Patienten (<?= count($patienten) ?>)</h2>
	<div class="karte tabelle-huelle">
		<table class="termine">
			<thead><tr><th>Name</th><th>E-Mail</th><th>Telefon</th><th>Geburtsdatum</th><th>Versicherung</th><th>Termine</th></tr></thead>
			<tbody>
			<?php foreach ($patienten as $patient): ?>
				<tr>
					<td><strong><?= e($patient['name']) ?></strong></td>
					<td><?= e($patient['email']) ?></td>
					<td><?= e($patient['phone'] ?? '—') ?></td>
					<td><?= $patient['birth_date'] ? e(date('d.m.Y', strtotime($patient['birth_date']))) : '—' ?></td>
					<td><?= e(ucfirst($patient['insurance_type'])) ?></td>
					<td><?= (int) $patient['termine_anzahl'] ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
