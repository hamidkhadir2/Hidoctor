<?php
declare(strict_types=1);

/* HiDoctor – Registrierung für neue Patienten */

require_once __DIR__ . '/../src/bootstrap.php';

if (aktueller_benutzer() !== null) {
	weiterleiten('dashboard.php');
}

$fehler = [];
$werte = ['name' => '', 'email' => '', 'phone' => '', 'birth_date' => '', 'versicherung' => 'gesetzlich'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	csrf_pruefen();
	foreach (array_keys($werte) as $feld) {
		$werte[$feld] = trim((string) ($_POST[$feld] ?? ''));
	}
	$passwort = (string) ($_POST['passwort'] ?? '');
	$passwort2 = (string) ($_POST['passwort2'] ?? '');

	if (mb_strlen($werte['name']) < 3) {
		$fehler[] = 'Bitte geben Sie Ihren vollständigen Namen an.';
	}
	if (!filter_var($werte['email'], FILTER_VALIDATE_EMAIL)) {
		$fehler[] = 'Bitte geben Sie eine gültige E-Mail-Adresse an.';
	}
	if ($werte['birth_date'] !== '' && strtotime($werte['birth_date']) === false) {
		$fehler[] = 'Das Geburtsdatum ist nicht gültig.';
	}
	if (!in_array($werte['versicherung'], ['gesetzlich', 'privat', 'selbstzahler'], true)) {
		$fehler[] = 'Bitte wählen Sie Ihre Versicherungsart aus.';
	}
	if (mb_strlen($passwort) < 10) {
		$fehler[] = 'Das Passwort muss mindestens 10 Zeichen lang sein.';
	}
	if ($passwort !== $passwort2) {
		$fehler[] = 'Die beiden Passwörter stimmen nicht überein.';
	}
	if ($fehler === [] && sql('SELECT id FROM users WHERE email = ?', [$werte['email']])->fetch() !== false) {
		$fehler[] = 'Für diese E-Mail-Adresse gibt es bereits ein Konto. Bitte melden Sie sich an.';
	}

	if ($fehler === []) {
		$rolleId = (int) sql("SELECT id FROM roles WHERE name = 'patient'")->fetchColumn();
		sql(
			'INSERT INTO users (role_id, name, email, password_hash, phone, birth_date, insurance_type)
			 VALUES (?, ?, ?, ?, ?, ?, ?)',
			[
				$rolleId, $werte['name'], $werte['email'], passwort_hashen($passwort),
				$werte['phone'] !== '' ? $werte['phone'] : null,
				$werte['birth_date'] !== '' ? $werte['birth_date'] : null,
				$werte['versicherung'],
			]
		);
		protokollieren((int) db()->lastInsertId(), 'patient_registered');
		anmelden($werte['email'], $passwort);
		meldung_setzen('erfolg', 'Ihr Konto wurde erstellt. Sie können jetzt einen Termin buchen.');
		weiterleiten('index.php#aerzte');
	}
}

$seitenTitel = 'Konto erstellen';
$aktuelleSeite = 'registrieren.php';
require __DIR__ . '/../includes/header.php';
?>

<section class="auth-huelle" style="max-width:560px">
	<div class="karte">
		<h1>Konto erstellen</h1>
		<p>Mit einem kostenlosen Konto buchen Sie Termine und sehen alle Buchungen an einem Ort.</p>

		<?php if ($fehler !== []): ?>
			<div class="meldung meldung-fehler" role="alert" style="margin:0 0 1rem">
				<?php foreach ($fehler as $eintrag): ?><?= e($eintrag) ?><br><?php endforeach; ?>
			</div>
		<?php endif; ?>

		<form method="post" action="registrieren.php">
			<?= csrf_feld() ?>
			<div class="feld">
				<label for="name">Vor- und Nachname *</label>
				<input id="name" name="name" required autocomplete="name" value="<?= e($werte['name']) ?>">
			</div>
			<div class="formular-zeile">
				<div class="feld">
					<label for="email">E-Mail-Adresse *</label>
					<input id="email" name="email" type="email" required autocomplete="email" value="<?= e($werte['email']) ?>">
				</div>
				<div class="feld">
					<label for="phone">Telefon</label>
					<input id="phone" name="phone" type="tel" autocomplete="tel" value="<?= e($werte['phone']) ?>">
				</div>
			</div>
			<div class="formular-zeile">
				<div class="feld">
					<label for="birth_date">Geburtsdatum</label>
					<input id="birth_date" name="birth_date" type="date" value="<?= e($werte['birth_date']) ?>">
				</div>
				<div class="feld">
					<label for="versicherung">Versicherung *</label>
					<select id="versicherung" name="versicherung">
						<option value="gesetzlich"<?= $werte['versicherung'] === 'gesetzlich' ? ' selected' : '' ?>>Gesetzlich versichert</option>
						<option value="privat"<?= $werte['versicherung'] === 'privat' ? ' selected' : '' ?>>Privat versichert</option>
						<option value="selbstzahler"<?= $werte['versicherung'] === 'selbstzahler' ? ' selected' : '' ?>>Selbstzahler</option>
					</select>
				</div>
			</div>
			<div class="formular-zeile">
				<div class="feld">
					<label for="passwort">Passwort *</label>
					<input id="passwort" name="passwort" type="password" required minlength="10" autocomplete="new-password">
					<p class="feld-hinweis">Mindestens 10 Zeichen.</p>
				</div>
				<div class="feld">
					<label for="passwort2">Passwort wiederholen *</label>
					<input id="passwort2" name="passwort2" type="password" required autocomplete="new-password">
				</div>
			</div>
			<button class="knopf knopf-gelb" type="submit" style="width:100%">Konto erstellen &amp; Termin buchen</button>
		</form>

		<p style="margin-top:1rem">Schon ein Konto? <a href="login.php">Anmelden</a></p>
	</div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
