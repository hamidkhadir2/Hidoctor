<?php
declare(strict_types=1);

/*
 * HiDoctor – Arztprofil mit freien Terminen
 * Zeigt die nächsten 14 Tage; jede freie Uhrzeit führt zur Buchung.
 */

require_once __DIR__ . '/../src/bootstrap.php';

$arztId = (int) ($_GET['id'] ?? 0);
$arzt = arzt_laden($arztId);
if ($arzt === null || (int) $arzt['is_active'] !== 1) {
	http_response_code(404);
	$seitenTitel = 'Arzt nicht gefunden';
	$aktuelleSeite = '';
	require __DIR__ . '/../includes/header.php';
	echo '<section class="abschnitt"><div class="karte"><h1>Arzt nicht gefunden</h1>'
		. '<p>Dieser Arzt ist zurzeit nicht verfügbar. <a href="index.php">Zur Übersicht</a></p></div></section>';
	require __DIR__ . '/../includes/footer.php';
	exit;
}

$tage = naechste_tage($arztId);
$leistungen = leistungen_fuer_fachgebiet((int) $arzt['specialty_id']);
$sprechzeiten = sprechzeiten($arztId);

$seitenTitel = $arzt['name'] . ' – ' . $arzt['specialty_name'];
$aktuelleSeite = 'index.php';
require __DIR__ . '/../includes/header.php';
?>

<section class="abschnitt">
	<p><a href="index.php#aerzte">← Zurück zur Arztübersicht</a></p>

	<div class="arzt-profil" id="profil">
		<img src="<?= e($arzt['image']) ?>" width="300" height="300" alt="Porträt von <?= e($arzt['name']) ?>">
		<div class="karte">
			<h1><?= e($arzt['name']) ?></h1>
			<p class="arzt-fach"><?= e($arzt['title']) ?> · <?= e($arzt['specialty_name']) ?></p>
			<p class="bewertung"><?= e(sterne((float) $arzt['rating'])) ?>
				<span><?= e(number_format((float) $arzt['rating'], 1, ',', '.')) ?> von 5 · <?= (int) $arzt['reviews_count'] ?> Patientenbewertungen</span>
			</p>
			<p><?= e($arzt['bio']) ?></p>
			<div class="meta-zeile">
				<span class="chip">🌐 <?= e($arzt['languages']) ?></span>
				<span class="chip">📍 <?= e($arzt['room']) ?>, Georgstraße 12, 30159 Hannover</span>
				<span class="chip">🪪 Gesetzlich &amp; privat versichert</span>
			</div>

			<h2 style="margin-top:1.4rem">Sprechzeiten</h2>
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

			<h2 style="margin-top:1.4rem">Behandlungen</h2>
			<div class="meta-zeile">
				<?php foreach ($leistungen as $leistung): ?>
					<span class="chip"><?= e($leistung['name']) ?> · <?= (int) $leistung['duration_min'] ?> Min.</span>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
</section>

<section class="abschnitt" aria-labelledby="termine-titel">
	<div class="abschnitt-kopf">
		<h2 id="termine-titel">Freie Termine bei <?= e($arzt['name']) ?></h2>
		<p>Wählen Sie einen Tag und eine Uhrzeit. Danach geben Sie nur noch den Besuchsgrund an.</p>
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
					   href="buchung.php?arzt=<?= $arztId ?>&amp;datum=<?= e($tag['datum']) ?>&amp;zeit=<?= e($zeit) ?>"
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
			<p>In den nächsten 14 Tagen ist leider alles belegt. Bitte schauen Sie später wieder vorbei
			oder wählen Sie <a href="index.php#aerzte">einen anderen Arzt</a>.</p>
		</div>
	<?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
