<?php
declare(strict_types=1);

/*
 * HiDoctor – Praxisverwaltung (Admin)
 * Ärzte anlegen und deaktivieren, Fachgebiete verwalten,
 * alle Termine der Praxis im Blick behalten.
 */

require_once __DIR__ . '/../src/bootstrap.php';

$benutzer = anmeldung_pflicht(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	csrf_pruefen();
	$aktion = (string) ($_POST['aktion'] ?? '');

	if ($aktion === 'arzt_anlegen') {
		$name = trim((string) ($_POST['name'] ?? ''));
		$email = trim((string) ($_POST['email'] ?? ''));
		$fachgebietId = (int) ($_POST['fachgebiet'] ?? 0);
		$titel = trim((string) ($_POST['titel'] ?? ''));
		$sprachen = trim((string) ($_POST['sprachen'] ?? 'Deutsch'));
		$raum = trim((string) ($_POST['raum'] ?? ''));
		$passwort = (string) ($_POST['passwort'] ?? '');

		if (mb_strlen($name) < 3 || !filter_var($email, FILTER_VALIDATE_EMAIL)
			|| $fachgebietId <= 0 || mb_strlen($passwort) < 10) {
			meldung_setzen('error', 'Bitte Name, gültige E-Mail, Fachgebiet und ein Passwort mit mindestens 10 Zeichen angeben.');
		} elseif (sql('SELECT id FROM users WHERE email = ?', [$email])->fetch() !== false) {
			meldung_setzen('error', 'Für diese E-Mail-Adresse gibt es bereits ein Konto.');
		} else {
			db()->beginTransaction();
			try {
				$rolleId = (int) sql("SELECT id FROM roles WHERE name = 'doctor'")->fetchColumn();
				sql('INSERT INTO users (role_id, name, email, password_hash) VALUES (?, ?, ?, ?)',
					[$rolleId, $name, $email, passwort_hashen($passwort)]);
				$userId = (int) db()->lastInsertId();
				sql('INSERT INTO doctors (user_id, specialty_id, title, languages, room) VALUES (?, ?, ?, ?, ?)',
					[$userId, $fachgebietId, $titel, $sprachen !== '' ? $sprachen : 'Deutsch', $raum]);
				$arztId = (int) db()->lastInsertId();
				// Standard-Sprechzeiten Montag bis Freitag, damit der Arzt sofort buchbar ist
				for ($tag = 1; $tag <= 5; $tag++) {
					sql('INSERT INTO working_hours (doctor_id, weekday, start_time, end_time, break_start, break_end, slot_minutes)
					     VALUES (?, ?, ?, ?, ?, ?, 20)',
						[$arztId, $tag, '08:00', $tag === 5 ? '13:00' : '17:00',
						 $tag === 5 ? null : '12:30', $tag === 5 ? null : '13:30']);
				}
				db()->commit();
				meldung_setzen('erfolg', $name . ' wurde angelegt und ist ab sofort online buchbar.');
			} catch (Throwable $e) {
				db()->rollBack();
				error_log('HiDoctor Arzt anlegen: ' . $e->getMessage());
				meldung_setzen('error', 'Der Arzt konnte nicht angelegt werden.');
			}
		}
	} elseif ($aktion === 'arzt_status') {
		$arztId = (int) ($_POST['arzt_id'] ?? 0);
		sql('UPDATE doctors SET is_active = 1 - is_active WHERE id = ?', [$arztId]);
		meldung_setzen('erfolg', 'Der Arztstatus wurde geändert.');
	} elseif ($aktion === 'fachgebiet_anlegen') {
		$name = trim((string) ($_POST['fach_name'] ?? ''));
		$beschreibung = trim((string) ($_POST['fach_beschreibung'] ?? ''));
		if ($name === '') {
			meldung_setzen('error', 'Bitte einen Namen für das Fachgebiet angeben.');
		} else {
			try {
				sql('INSERT INTO specialties (name, description) VALUES (?, ?)', [$name, $beschreibung]);
				meldung_setzen('erfolg', 'Fachgebiet „' . $name . '“ wurde angelegt.');
			} catch (PDOException) {
				meldung_setzen('error', 'Dieses Fachgebiet gibt es bereits.');
			}
		}
	}
	protokollieren((int) $benutzer['id'], 'admin_' . $aktion);
	weiterleiten('admin.php');
}

$aerzte = sql(
	'SELECT d.id, d.title, d.languages, d.room, d.is_active, d.image, u.name, u.email, s.name AS specialty_name
	 FROM doctors d
	 JOIN users u ON u.id = d.user_id
	 JOIN specialties s ON s.id = d.specialty_id
	 ORDER BY u.name'
)->fetchAll();
$fachgebiete = fachgebiete();
$termine = sql(
	'SELECT a.appointment_date, a.start_time, a.reason, a.status, a.code,
	        p.name AS patient_name, u.name AS arzt_name
	 FROM appointments a
	 JOIN users p ON p.id = a.patient_id
	 JOIN doctors d ON d.id = a.doctor_id
	 JOIN users u ON u.id = d.user_id
	 WHERE a.appointment_date >= CURDATE()
	 ORDER BY a.appointment_date, a.start_time
	 LIMIT 30'
)->fetchAll();

$seitenTitel = 'Praxisverwaltung';
$aktuelleSeite = 'admin.php';
require __DIR__ . '/../includes/header.php';
?>

<section class="abschnitt">
	<h1>Praxisverwaltung</h1>
	<p>Ärzte und Fachgebiete verwalten und alle kommenden Termine der Praxis sehen.</p>

	<h2 style="margin-top:2rem">Ärzte (<?= count($aerzte) ?>)</h2>
	<div class="karte tabelle-huelle">
		<table class="termine">
			<thead><tr><th>Arzt</th><th>Fachgebiet</th><th>Sprachen</th><th>Raum</th><th>Status</th><th>Aktion</th></tr></thead>
			<tbody>
			<?php foreach ($aerzte as $arzt): ?>
				<tr>
					<td>
						<div class="arzt-kopf">
							<img src="<?= e($arzt['image']) ?>" width="44" height="44" alt="">
							<div><strong><?= e($arzt['name']) ?></strong><br>
							<span style="color:var(--text-leise)"><?= e($arzt['email']) ?></span></div>
						</div>
					</td>
					<td><?= e($arzt['specialty_name']) ?><br><span style="color:var(--text-leise)"><?= e($arzt['title']) ?></span></td>
					<td><?= e($arzt['languages']) ?></td>
					<td><?= e($arzt['room']) ?></td>
					<td><span class="status <?= (int) $arzt['is_active'] === 1 ? 'status-bestaetigt' : 'status-abgesagt' ?>">
						<?= (int) $arzt['is_active'] === 1 ? 'Buchbar' : 'Deaktiviert' ?></span></td>
					<td>
						<form method="post"><?= csrf_feld() ?>
							<input type="hidden" name="aktion" value="arzt_status">
							<input type="hidden" name="arzt_id" value="<?= (int) $arzt['id'] ?>">
							<button class="knopf knopf-leise knopf-klein" type="submit">
								<?= (int) $arzt['is_active'] === 1 ? 'Deaktivieren' : 'Aktivieren' ?>
							</button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<div class="raster raster-2" style="margin-top:1.4rem">
		<form class="karte" method="post">
			<?= csrf_feld() ?>
			<input type="hidden" name="aktion" value="arzt_anlegen">
			<h2>Neuen Arzt anlegen</h2>
			<div class="feld"><label for="name">Name *</label>
				<input id="name" name="name" required placeholder="Dr. med. …"></div>
			<div class="feld"><label for="email">E-Mail-Adresse *</label>
				<input id="email" name="email" type="email" required></div>
			<div class="feld"><label for="fachgebiet">Fachgebiet *</label>
				<select id="fachgebiet" name="fachgebiet" required>
					<?php foreach ($fachgebiete as $fach): ?>
						<option value="<?= (int) $fach['id'] ?>"><?= e($fach['name']) ?></option>
					<?php endforeach; ?>
				</select></div>
			<div class="formular-zeile">
				<div class="feld"><label for="titel">Titel</label>
					<input id="titel" name="titel" placeholder="Facharzt für …"></div>
				<div class="feld"><label for="raum">Raum</label>
					<input id="raum" name="raum" placeholder="Raum 1.05"></div>
			</div>
			<div class="feld"><label for="sprachen">Sprachen</label>
				<input id="sprachen" name="sprachen" value="Deutsch, Englisch"></div>
			<div class="feld"><label for="passwort">Startpasswort *</label>
				<input id="passwort" name="passwort" type="password" required minlength="10">
				<p class="feld-hinweis">Mindestens 10 Zeichen. Der Arzt kann es später ändern.</p></div>
			<button class="knopf" type="submit">Arzt anlegen</button>
		</form>

		<form class="karte" method="post">
			<?= csrf_feld() ?>
			<input type="hidden" name="aktion" value="fachgebiet_anlegen">
			<h2>Neues Fachgebiet</h2>
			<div class="feld"><label for="fach_name">Name *</label>
				<input id="fach_name" name="fach_name" required placeholder="z. B. Augenheilkunde"></div>
			<div class="feld"><label for="fach_beschreibung">Beschreibung</label>
				<input id="fach_beschreibung" name="fach_beschreibung" placeholder="Sehtest, Brille, Vorsorge"></div>
			<button class="knopf knopf-leise" type="submit">Fachgebiet anlegen</button>

			<h3 style="margin-top:1.6rem">Vorhandene Fachgebiete</h3>
			<div class="meta-zeile">
				<?php foreach ($fachgebiete as $fach): ?>
					<span class="chip"><?= e($fach['icon']) ?> <?= e($fach['name']) ?> (<?= (int) $fach['aerzte_anzahl'] ?>)</span>
				<?php endforeach; ?>
			</div>
		</form>
	</div>

	<h2 style="margin-top:2rem">Nächste Termine der Praxis</h2>
	<div class="karte tabelle-huelle">
		<table class="termine">
			<thead><tr><th>Datum</th><th>Patient</th><th>Arzt</th><th>Grund</th><th>Status</th></tr></thead>
			<tbody>
			<?php foreach ($termine as $termin): ?>
				<tr>
					<td><strong><?= e(datum_kurz($termin['appointment_date'])) ?></strong> <?= e(zeit_kurz($termin['start_time'])) ?> Uhr</td>
					<td><?= e($termin['patient_name']) ?></td>
					<td><?= e($termin['arzt_name']) ?></td>
					<td><?= e($termin['reason']) ?> <span style="color:var(--text-leise)">(<?= e($termin['code']) ?>)</span></td>
					<td><span class="status status-<?= e($termin['status']) ?>"><?= e(STATUS_LABEL[$termin['status']] ?? $termin['status']) ?></span></td>
				</tr>
			<?php endforeach; ?>
			<?php if ($termine === []): ?>
				<tr><td colspan="5">Keine kommenden Termine.</td></tr>
			<?php endif; ?>
			</tbody>
		</table>
	</div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
