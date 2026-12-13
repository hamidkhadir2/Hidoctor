<?php
declare(strict_types=1);

/*
 * HiDoctor – Kopfbereich jeder Seite
 * Erwartet vor dem Einbinden (nach src/bootstrap.php):
 *   $seitenTitel   – Titel im Browser-Tab
 *   $aktuelleSeite – Dateiname der aktiven Seite (für aria-current)
 *   $benutzer      – angemeldeter Benutzer oder null
 */

$seitenTitel ??= 'HiDoctor';
$aktuelleSeite ??= '';
$benutzer ??= aktueller_benutzer();
$rolle = $benutzer['rolle'] ?? '';

function nav_link(string $datei, string $text, string $aktuelleSeite): string
{
	$aktiv = $datei === $aktuelleSeite;
	return '<a href="' . e($datei) . '"' . ($aktiv ? ' class="aktiv" aria-current="page"' : '') . '>' . e($text) . '</a>';
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= e($seitenTitel) ?> · Praxis Dr. Berger</title>
	<meta name="description" content="Praxis Dr. med. Anna Berger in Hannover – Hausärztin für Allgemeinmedizin. Termin direkt online buchen.">
	<meta name="author" content="Hamid Khadir">
	<meta name="theme-color" content="#0E7C86">
	<link rel="icon" href="img/logo.svg" type="image/svg+xml">
	<link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
	<script src="<?= e(asset_url('js/app.js')) ?>" defer></script>
</head>
<body>
<a class="skip-link" href="#inhalt">Zum Inhalt springen</a>
<header class="kopf">
	<div class="kopf-innen">
		<a class="logo" href="index.php" aria-label="HiDoctor Startseite">
			<img src="img/logo.svg" alt="" width="40" height="40">
			<span>Hi<strong>Doctor</strong></span>
		</a>
		<button class="menue-knopf" type="button" aria-expanded="false" aria-controls="hauptnavigation" data-menue-knopf>Menü</button>
		<nav class="hauptnavigation" id="hauptnavigation" aria-label="Hauptnavigation">
			<a href="index.php#ueber-mich">Über mich</a>
			<a href="index.php#leistungen">Leistungen</a>
			<a class="knopf knopf-klein" href="index.php#termin">Termin buchen</a>
			<?php if ($benutzer === null): ?>
				<?= nav_link('login.php', 'Anmelden', $aktuelleSeite) ?>
				<a class="knopf knopf-klein" href="registrieren.php">Konto erstellen</a>
			<?php else: ?>
				<?= nav_link('dashboard.php', 'Übersicht', $aktuelleSeite) ?>
				<?php if ($rolle === 'patient'): ?>
					<?= nav_link('meine_termine.php', 'Meine Termine', $aktuelleSeite) ?>
				<?php elseif ($rolle === 'doctor'): ?>
					<?= nav_link('arzt_termine.php', 'Meine Sprechstunde', $aktuelleSeite) ?>
				<?php elseif ($rolle === 'admin'): ?>
					<?= nav_link('admin.php', 'Verwaltung', $aktuelleSeite) ?>
				<?php endif; ?>
				<span class="benutzer-chip" title="<?= e(ROLLE_LABEL[$rolle] ?? '') ?>">
					<span class="avatar-kreis" aria-hidden="true"><?= e(initialen($benutzer['name'])) ?></span>
					<?= e($benutzer['name']) ?>
				</span>
				<a href="logout.php">Abmelden</a>
			<?php endif; ?>
		</nav>
	</div>
</header>
<main id="inhalt">
<?= meldung_html() ?>
