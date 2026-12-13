<?php
declare(strict_types=1);

/* HiDoctor – Anmeldung für Patienten, Ärzte und Praxisverwaltung */

require_once __DIR__ . '/../src/bootstrap.php';

if (aktueller_benutzer() !== null) {
	weiterleiten('dashboard.php');
}

$fehler = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	csrf_pruefen();
	$email = trim((string) ($_POST['email'] ?? ''));
	$passwort = (string) ($_POST['passwort'] ?? '');

	if (anmelden($email, $passwort)) {
		$ziel = $_SESSION['nach_login'] ?? 'dashboard.php';
		unset($_SESSION['nach_login']);
		// Nur eigene Seiten als Ziel zulassen (kein offenes Redirect)
		if (!preg_match('/^[a-z_]+\.php(\?[a-zA-Z0-9=&%._:-]+)?$/', $ziel)) {
			$ziel = 'dashboard.php';
		}
		meldung_setzen('erfolg', 'Willkommen zurück!');
		weiterleiten($ziel);
	}
	$fehler = 'E-Mail oder Passwort ist falsch – oder das Konto ist kurz gesperrt. Bitte versuchen Sie es erneut.';
}

$seitenTitel = 'Anmelden';
$aktuelleSeite = 'login.php';
require __DIR__ . '/../includes/header.php';
?>

<section class="auth-huelle">
	<div class="karte">
		<h1>Anmelden</h1>
		<p>Melden Sie sich an, um Termine zu buchen und zu verwalten.</p>

		<?php if ($fehler !== ''): ?>
			<div class="meldung meldung-fehler" role="alert" style="margin:0 0 1rem"><?= e($fehler) ?></div>
		<?php endif; ?>

		<form method="post" action="login.php">
			<?= csrf_feld() ?>
			<div class="feld">
				<label for="email">E-Mail-Adresse</label>
				<input id="email" name="email" type="email" required autocomplete="email"
				       value="<?= e((string) ($_POST['email'] ?? '')) ?>">
			</div>
			<div class="feld">
				<label for="passwort">Passwort</label>
				<input id="passwort" name="passwort" type="password" required autocomplete="current-password">
			</div>
			<button class="knopf" type="submit" style="width:100%">Anmelden</button>
		</form>

		<p style="margin-top:1rem">Noch kein Konto? <a href="registrieren.php">Kostenlos registrieren</a></p>

		<div class="demo-zugaenge">
			<strong>Demo-Zugänge</strong> (nur zum Ausprobieren, Passwort für alle: <code>HiDoctor2026!</code>)<br>
			Patientin: <code>sabine.klein@hidoctor.example</code><br>
			Dr. Berger: <code>anna.berger@hidoctor.example</code><br>
			Verwaltung: <code>verwaltung@hidoctor.example</code>
		</div>
	</div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
