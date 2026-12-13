<?php
declare(strict_types=1);

/*
 * HiDoctor – Praxisportal von Dr. med. Anna Berger
 * Eine Ärztin, eine Praxis: Vorstellung, Leistungen, Sprechzeiten
 * und direkte Online-Terminbuchung auf einer Seite.
 */

require_once __DIR__ . '/../src/bootstrap.php';

$arzt = arzt_laden(1);
if ($arzt === null) {
	http_response_code(503);
	exit('Die Praxis ist zurzeit nicht erreichbar.');
}
$leistungen = leistungen_fuer_fachgebiet((int) $arzt['specialty_id']);
$sprechzeiten = sprechzeiten(1);
$tage = naechste_tage(1);
$naechster = naechster_termin(1);

$seitenTitel = 'Praxis Dr. med. Anna Berger – Termin online buchen';
$aktuelleSeite = 'index.php';
require __DIR__ . '/../includes/header.php';
?>

<section class="hero">
	<div class="hero-innen">
		<div>
			<span class="hero-marke">✚ Hausarztpraxis in Hannover</span>
			<h1>Dr. med. Anna Berger</h1>
			<p class="gross">Ihre Hausärztin für Allgemeinmedizin in der Georgstraße.
			Buchen Sie Ihren Termin direkt online – freie Zeiten sehen Sie unten,
			ohne Warteschleife am Telefon.</p>
			<p>
				<a class="knopf knopf-gelb" href="#termin">Termin online buchen</a>
				<a class="knopf knopf-leise" href="#leistungen">Leistungen ansehen</a>
			</p>
			<div class="hero-fakten">
				<div><strong><?= e(number_format((float) $arzt['rating'], 1, ',', '.')) ?> ★</strong>
					<span><?= (int) $arzt['reviews_count'] ?> Patientenbewertungen</span></div>
				<div><strong>Seit 2012</strong><span>in Hannover tätig</span></div>
				<div>
					<strong><?= $naechster === null ? '—' : e(datum_kurz($naechster['datum'])) . ' ' . e($naechster['zeit']) ?></strong>
					<span>nächster freier Termin</span>
				</div>
			</div>
		</div>
		<img class="hero-bild" src="<?= e(foto_url('img/dr-berger.jpg')) ?>" width="1000" height="1250"
		     alt="Dr. med. Anna Berger in ihrer Praxis, mit Stethoskop und weißem Kittel">
	</div>
</section>

<section class="abschnitt" id="ueber-mich" aria-labelledby="ueber-titel">
	<div class="arzt-profil">
		<img src="<?= e(foto_url('img/dr-berger-quadrat.jpg')) ?>" width="700" height="700" alt="Porträt von Dr. med. Anna Berger">
		<div class="karte">
			<h2 id="ueber-titel">Über mich</h2>
			<p class="arzt-fach"><?= e($arzt['title']) ?></p>
			<p><?= e($arzt['bio']) ?></p>
			<div class="meta-zeile">
				<span class="chip">🌐 <?= e($arzt['languages']) ?></span>
				<span class="chip">📍 Georgstraße 12, 30159 Hannover</span>
				<span class="chip">🪪 Gesetzlich &amp; privat versichert</span>
				<span class="chip">♿ Barrierefreier Zugang</span>
			</div>
			<h3 style="margin-top:1.4rem">Sprechzeiten</h3>
			<table class="sprechzeiten">
				<?php for ($tag = 1; $tag <= 7; $tag++): ?>
					<tr>
						<td><?= e(WOCHENTAGE[$tag]) ?></td>
						<td>
							<?php if (isset($sprechzeiten[$tag])): ?>
								<?= e(zeit_kurz($sprechzeiten[$tag]['start_time'])) ?>–<?= e(zeit_kurz($sprechzeiten[$tag]['end_time'])) ?> Uhr
							<?php else: ?>
								geschlossen
							<?php endif; ?>
						</td>
					</tr>
				<?php endfor; ?>
			</table>
			<p class="feld-hinweis">Mittagspause Montag bis Donnerstag 12:30–13:30 Uhr.
			Im Notfall wählen Sie bitte 112, ärztlicher Bereitschaftsdienst: 116 117.</p>
		</div>
	</div>
</section>

<section class="abschnitt" id="leistungen" aria-labelledby="leistungen-titel">
	<div class="abschnitt-kopf">
		<h2 id="leistungen-titel">Meine Leistungen</h2>
		<p>Von der Vorsorge bis zur akuten Erkrankung – wählen Sie beim Buchen einfach den passenden Grund.</p>
	</div>
	<div class="raster raster-3">
		<?php foreach ($leistungen as $leistung): ?>
			<div class="karte">
				<h3><?= e($leistung['name']) ?></h3>
				<p style="color:var(--text-leise)"><?= e($leistung['description']) ?></p>
				<span class="chip">⏱ <?= (int) $leistung['duration_min'] ?> Minuten</span>
			</div>
		<?php endforeach; ?>
	</div>
</section>

<section class="abschnitt" id="termin" aria-labelledby="termin-titel">
	<div class="abschnitt-kopf">
		<h2 id="termin-titel">Termin bei Dr. Berger buchen</h2>
		<p>Wählen Sie eine freie Uhrzeit in den nächsten 14 Tagen. Belegte Zeiten werden nicht angezeigt.
		Danach geben Sie nur noch den Besuchsgrund an.</p>
	</div>

	<?php $irgendwoFrei = false; ?>
	<?php foreach ($tage as $tag): ?>
		<?php if ($tag['zeiten'] === []) { continue; } $irgendwoFrei = true; ?>
		<div class="karte tag-zeile">
			<h3><?= e(datum_lang($tag['datum'])) ?>
				<span><?= count($tag['zeiten']) ?> freie Zeit<?= count($tag['zeiten']) === 1 ? '' : 'en' ?></span>
			</h3>
			<div class="zeiten">
				<?php foreach ($tag['zeiten'] as $zeit): ?>
					<a class="zeit-knopf"
					   href="buchung.php?datum=<?= e($tag['datum']) ?>&amp;zeit=<?= e($zeit) ?>"
					   aria-label="Termin am <?= e(datum_lang($tag['datum'])) ?> um <?= e($zeit) ?> Uhr buchen">
						<?= e($zeit) ?>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endforeach; ?>

	<?php if (!$irgendwoFrei): ?>
		<div class="karte">
			<h3>Zurzeit keine freien Termine</h3>
			<p>In den nächsten 14 Tagen ist leider alles belegt. Bitte rufen Sie uns an:
			<strong>0511 / 123 456</strong> – für dringende Fälle halten wir täglich Notfallzeiten frei.</p>
		</div>
	<?php endif; ?>
</section>

<section class="abschnitt" id="kontakt" aria-labelledby="kontakt-titel">
	<div class="raster raster-2">
		<div class="karte">
			<h2 id="kontakt-titel">Kontakt &amp; Anfahrt</h2>
			<p><strong>Praxis Dr. med. Anna Berger</strong><br>
			Georgstraße 12<br>30159 Hannover</p>
			<p>Telefon: 0511 / 123 456<br>
			E-Mail: praxis@hidoctor.example</p>
			<p style="color:var(--text-leise)">U-Bahn: Kröpcke (Linien 1, 2, 3, 7, 9), 3 Minuten Fußweg.
			Parkhaus in der Georgstraße.</p>
		</div>
		<div class="karte">
			<h2>Häufige Fragen</h2>
			<h3>Was bringe ich zum ersten Termin mit?</h3>
			<p>Versichertenkarte, Medikamentenliste und – falls vorhanden – Befunde und Impfausweis.</p>
			<h3>Kann ich den Termin absagen?</h3>
			<p>Ja, jederzeit kostenlos unter <a href="meine_termine.php">Meine Termine</a>.
			Bitte sagen Sie möglichst 24 Stunden vorher ab.</p>
			<h3>Behandeln Sie neue Patienten?</h3>
			<p>Ja, ich nehme neue Patientinnen und Patienten auf. Wählen Sie beim Buchen
			einfach „Ersttermin / Neupatient“.</p>
		</div>
	</div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
