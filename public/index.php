<?php
declare(strict_types=1);

/*
 * HiDoctor – Startseite
 * Auf den ersten Blick: Arzttermin online buchen.
 * Suche nach Fachgebiet, Name und Sprache, dazu alle Ärzte mit
 * dem nächsten freien Termin.
 */

require_once __DIR__ . '/../src/bootstrap.php';

$suche = trim((string) ($_GET['suche'] ?? ''));
$fachgebietId = (int) ($_GET['fachgebiet'] ?? 0);
$sprache = trim((string) ($_GET['sprache'] ?? ''));

$fachgebiete = fachgebiete();
$aerzte = aerzte_suchen($suche, $fachgebietId, $sprache);
$sprachen = ['Deutsch', 'Englisch', 'Türkisch', 'Persisch', 'Arabisch', 'Polnisch'];

$seitenTitel = 'Arzttermin online buchen';
$aktuelleSeite = 'index.php';
require __DIR__ . '/../includes/header.php';
?>

<section class="hero">
	<div class="hero-innen">
		<div>
			<span class="hero-marke">✚ HiDoctor Praxiszentrum Hannover</span>
			<h1>Arzttermin online buchen – in wenigen Klicks</h1>
			<p class="gross">Fachgebiet wählen, freie Zeiten sehen und Ihren Termin sofort sichern.
			Ohne Warteschleife am Telefon, rund um die Uhr.</p>
			<p>
				<a class="knopf knopf-gelb" href="#aerzte">Freie Termine ansehen</a>
				<a class="knopf knopf-leise" href="#so-gehts">So funktioniert es</a>
			</p>
			<div class="hero-fakten">
				<div><strong><?= count($aerzte) ?></strong><span>Ärztinnen &amp; Ärzte</span></div>
				<div><strong><?= count($fachgebiete) ?></strong><span>Fachgebiete</span></div>
				<div><strong>24/7</strong><span>online buchbar</span></div>
			</div>
		</div>
		<img class="hero-bild" src="img/arzt-hero.svg" width="560" height="480"
		     alt="Ärztin mit Stethoskop neben einem Terminkalender mit freien Uhrzeiten">
	</div>
</section>

<div class="suche">
	<form method="get" action="index.php" role="search" aria-label="Arzt suchen">
		<div class="feld">
			<label for="suche">Name oder Fachgebiet</label>
			<input id="suche" name="suche" type="search" value="<?= e($suche) ?>"
			       placeholder="z. B. Zahnarzt oder Dr. Yilmaz">
		</div>
		<div class="feld">
			<label for="fachgebiet">Fachgebiet</label>
			<select id="fachgebiet" name="fachgebiet">
				<option value="0">Alle Fachgebiete</option>
				<?php foreach ($fachgebiete as $fach): ?>
					<option value="<?= (int) $fach['id'] ?>"<?= $fachgebietId === (int) $fach['id'] ? ' selected' : '' ?>>
						<?= e($fach['name']) ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="feld">
			<label for="sprache">Sprache</label>
			<select id="sprache" name="sprache">
				<option value="">Alle Sprachen</option>
				<?php foreach ($sprachen as $s): ?>
					<option value="<?= e($s) ?>"<?= $sprache === $s ? ' selected' : '' ?>><?= e($s) ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<button class="knopf" type="submit">Suchen</button>
	</form>
</div>

<section class="abschnitt" aria-labelledby="fachgebiete-titel">
	<div class="abschnitt-kopf">
		<h2 id="fachgebiete-titel">Wonach suchen Sie?</h2>
		<p>Wählen Sie ein Fachgebiet – wir zeigen Ihnen die passenden Ärzte mit freien Terminen.</p>
	</div>
	<div class="raster raster-3">
		<?php foreach ($fachgebiete as $fach): ?>
			<a class="karte fachgebiet" href="index.php?fachgebiet=<?= (int) $fach['id'] ?>#aerzte">
				<span class="symbol" aria-hidden="true"><?= e($fach['icon']) ?></span>
				<h3><?= e($fach['name']) ?></h3>
				<p><?= e($fach['description']) ?></p>
				<span class="anzahl"><?= (int) $fach['aerzte_anzahl'] ?> Ärztin/Arzt in der Praxis</span>
			</a>
		<?php endforeach; ?>
	</div>
</section>

<section class="abschnitt" id="aerzte" aria-labelledby="aerzte-titel">
	<div class="abschnitt-kopf">
		<h2 id="aerzte-titel">Unsere Ärzte &amp; nächste freie Termine</h2>
		<p><?= count($aerzte) ?> Ärztin/Arzt gefunden. Klicken Sie auf „Termin buchen“, um alle freien Zeiten zu sehen.</p>
	</div>

	<?php if ($aerzte === []): ?>
		<div class="karte">
			<h3>Kein Arzt gefunden</h3>
			<p>Für diese Suche gibt es leider keinen Treffer. <a href="index.php">Alle Ärzte anzeigen</a></p>
		</div>
	<?php else: ?>
		<div class="raster raster-2">
			<?php foreach ($aerzte as $arzt): ?>
				<?php $naechster = naechster_termin((int) $arzt['id']); ?>
				<article class="karte arzt-karte">
					<div class="arzt-kopf">
						<img src="<?= e($arzt['image']) ?>" width="84" height="84" alt="Porträt von <?= e($arzt['name']) ?>">
						<div>
							<h3><?= e($arzt['name']) ?></h3>
							<div class="arzt-fach"><?= e($arzt['specialty_name']) ?></div>
							<div class="bewertung" aria-label="Bewertung <?= e(number_format((float) $arzt['rating'], 1, ',', '.')) ?> von 5">
								<?= e(sterne((float) $arzt['rating'])) ?>
								<span><?= e(number_format((float) $arzt['rating'], 1, ',', '.')) ?> (<?= (int) $arzt['reviews_count'] ?> Bewertungen)</span>
							</div>
						</div>
					</div>
					<p class="bio"><?= e($arzt['bio']) ?></p>
					<div class="meta-zeile">
						<span class="chip">🌐 <?= e($arzt['languages']) ?></span>
						<span class="chip">📍 <?= e($arzt['room']) ?>, Georgstraße 12</span>
						<?php if ($naechster !== null): ?>
							<span class="chip chip-frei">✓ Nächster Termin: <?= e(datum_kurz($naechster['datum'])) ?> um <?= e($naechster['zeit']) ?> Uhr</span>
						<?php else: ?>
							<span class="chip">Zurzeit keine freien Termine</span>
						<?php endif; ?>
					</div>
					<div class="arzt-fuss">
						<a class="knopf" href="arzt.php?id=<?= (int) $arzt['id'] ?>">Termin buchen</a>
						<a class="knopf knopf-leise" href="arzt.php?id=<?= (int) $arzt['id'] ?>#profil">Profil ansehen</a>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</section>

<section class="abschnitt" id="so-gehts" aria-labelledby="schritte-titel">
	<div class="abschnitt-kopf">
		<h2 id="schritte-titel">In drei Schritten zum Termin</h2>
	</div>
	<div class="raster raster-3 schritte">
		<div class="karte schritt">
			<h3>Arzt &amp; Grund wählen</h3>
			<p>Fachgebiet aussuchen und angeben, warum Sie kommen – zum Beispiel Kontrolle, Vorsorge oder Schmerzen.</p>
		</div>
		<div class="karte schritt">
			<h3>Freie Zeit aussuchen</h3>
			<p>Sie sehen nur Zeiten, die wirklich frei sind. Belegte Termine werden automatisch ausgeblendet.</p>
		</div>
		<div class="karte schritt">
			<h3>Bestätigung erhalten</h3>
			<p>Sie bekommen sofort einen Buchungscode. Absagen oder neu buchen geht jederzeit unter „Meine Termine“.</p>
		</div>
	</div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
