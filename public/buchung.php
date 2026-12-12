<?php
declare(strict_types=1);

/*
 * HiDoctor – Buchung abschließen
 * Schritt 2 und 3: Besuchsgrund und Versicherungsart angeben,
 * Zusammenfassung prüfen, Termin verbindlich buchen.
 * Nur für angemeldete Patienten – Gäste werden zur Anmeldung geleitet
 * und kommen danach automatisch hierher zurück.
 */

require_once __DIR__ . '/../src/bootstrap.php';

$benutzer = anmeldung_pflicht(['patient']);

$arztId = (int) ($_REQUEST['arzt'] ?? 0);
$datum = (string) ($_REQUEST['datum'] ?? '');
$zeit = (string) ($_REQUEST['zeit'] ?? '');
$arzt = arzt_laden($arztId);

if ($arzt === null || (int) $arzt['is_active'] !== 1
	|| !preg_match('/^\d{4}-\d{2}-\d{2}$/', $datum)
	|| !preg_match('/^\d{2}:\d{2}$/', $zeit)) {
	meldung_setzen('error', 'Dieser Termin ist nicht gültig. Bitte wählen Sie eine freie Zeit aus.');
	weiterleiten('index.php#aerzte');
}

$leistungen = leistungen_fuer_fachgebiet((int) $arzt['specialty_id']);
$fehler = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	csrf_pruefen();
	$leistungId = (int) ($_POST['leistung'] ?? 0);
	$versicherung = (string) ($_POST['versicherung'] ?? 'gesetzlich');
	$notiz = trim((string) ($_POST['notiz'] ?? ''));

	$leistung = null;
	foreach ($leistungen as $eintrag) {
		if ((int) $eintrag['id'] === $leistungId) {
			$leistung = $eintrag;
		}
	}
	if ($leistung === null) {
		$fehler = 'Bitte wählen Sie einen Besuchsgrund aus.';
	} elseif (!in_array($versicherung, ['gesetzlich', 'privat', 'selbstzahler'], true)) {
		$fehler = 'Bitte wählen Sie Ihre Versicherungsart aus.';
	} elseif (mb_strlen($notiz) > 1000) {
		$fehler = 'Die Nachricht an die Praxis ist zu lang (höchstens 1000 Zeichen).';
	} else {
		$ergebnis = termin_buchen($benutzer, $arztId, $leistungId, $datum, $zeit, $leistung['name'], $notiz, $versicherung);
		if ($ergebnis['ok']) {
			weiterleiten('buchung_erfolg.php?code=' . urlencode($ergebnis['code']));
		}
		$fehler = $ergebnis['fehler'];
	}
}

$seitenTitel = 'Termin buchen';
$aktuelleSeite = 'index.php';
require __DIR__ . '/../includes/header.php';
?>

<section class="abschnitt">
	<ol class="buchungs-schritte" aria-label="Buchungsschritte">
		<li class="fertig">1. Arzt &amp; Zeit ✓</li>
		<li class="aktiv" aria-current="step">2. Besuchsgrund</li>
		<li>3. Bestätigung</li>
	</ol>

	<h1>Termin bei <?= e($arzt['name']) ?></h1>
	<p><a href="arzt.php?id=<?= $arztId ?>">← Andere Uhrzeit wählen</a></p>

	<?php if ($fehler !== ''): ?>
		<div class="meldung meldung-fehler" role="alert" style="margin:0 0 1rem"><?= e($fehler) ?></div>
	<?php endif; ?>

	<div class="raster raster-2">
		<form class="karte" method="post" action="buchung.php" data-einmal>
			<?= csrf_feld() ?>
			<input type="hidden" name="arzt" value="<?= $arztId ?>">
			<input type="hidden" name="datum" value="<?= e($datum) ?>">
			<input type="hidden" name="zeit" value="<?= e($zeit) ?>">

			<div class="feld">
				<label for="leistung">Warum kommen Sie? *</label>
				<select id="leistung" name="leistung" required>
					<option value="">Bitte auswählen …</option>
					<?php foreach ($leistungen as $leistung): ?>
						<option value="<?= (int) $leistung['id'] ?>"
							<?= (int) ($_POST['leistung'] ?? 0) === (int) $leistung['id'] ? ' selected' : '' ?>>
							<?= e($leistung['name']) ?> (<?= (int) $leistung['duration_min'] ?> Min.)
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<fieldset>
				<legend>Versicherung *</legend>
				<div class="auswahl-zeile">
					<?php foreach (['gesetzlich' => 'Gesetzlich versichert', 'privat' => 'Privat versichert', 'selbstzahler' => 'Selbstzahler'] as $wert => $text): ?>
						<label>
							<input type="radio" name="versicherung" value="<?= e($wert) ?>"
								<?= (($_POST['versicherung'] ?? $benutzer['insurance_type']) === $wert) ? ' checked' : '' ?>>
							<?= e($text) ?>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>

			<div class="feld">
				<label for="notiz">Nachricht an die Praxis (optional)</label>
				<textarea id="notiz" name="notiz" rows="4" maxlength="1000"
				          placeholder="z. B. Symptome, Medikamente oder ob Sie eine Überweisung haben"><?= e((string) ($_POST['notiz'] ?? '')) ?></textarea>
				<p class="feld-hinweis">Bitte bringen Sie Ihre Versichertenkarte und – falls vorhanden – Ihre Überweisung mit.</p>
			</div>

			<button class="knopf knopf-gelb" type="submit" style="width:100%">
				Verbindlich buchen: <?= e(datum_kurz($datum)) ?> um <?= e($zeit) ?> Uhr
			</button>
		</form>

		<aside class="zusammenfassung" aria-label="Zusammenfassung">
			<h2>Ihr Termin</h2>
			<dl>
				<dt>Arzt</dt><dd><?= e($arzt['name']) ?></dd>
				<dt>Fachgebiet</dt><dd><?= e($arzt['specialty_name']) ?></dd>
				<dt>Datum</dt><dd><?= e(datum_lang($datum)) ?></dd>
				<dt>Uhrzeit</dt><dd><?= e($zeit) ?> Uhr</dd>
				<dt>Ort</dt><dd><?= e($arzt['room']) ?>, Georgstraße 12, 30159 Hannover</dd>
				<dt>Patient</dt><dd><?= e($benutzer['name']) ?></dd>
			</dl>
			<p style="margin-top:1rem">Bitte kommen Sie <strong>10 Minuten früher</strong> in die Praxis.
			Absagen können Sie jederzeit kostenlos unter <a href="meine_termine.php">Meine Termine</a>.</p>
		</aside>
	</div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
