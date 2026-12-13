<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';
$seitenTitel = 'Datenschutz';
$aktuelleSeite = 'datenschutz.php';
require __DIR__ . '/../includes/header.php';
?>
<section class="abschnitt" style="max-width:760px">
	<h1>Datenschutzerklärung</h1>
	<h2>Welche Daten wir speichern</h2>
	<p>Für die Terminbuchung speichern wir Ihren Namen, Ihre E-Mail-Adresse und – falls angegeben –
	Telefonnummer, Geburtsdatum und Versicherungsart. Zu jedem Termin speichern wir Arzt, Datum,
	Uhrzeit und Besuchsgrund. Passwörter werden nur als sicherer Hash (Argon2id) gespeichert.</p>
	<h2>Keine externen Dienste</h2>
	<p>Diese Website lädt keine Schriften oder Skripte von fremden Servern und
	enthält kein Tracking und keine Werbe-Cookies. Nur ein technisch notwendiges
	Session-Cookie hält Sie nach der Anmeldung eingeloggt. Das Foto der Ärztin
	liegt lokal in der Praxis-Installation; fehlt die Datei, wird es von
	Pexels (images.pexels.com) geladen.</p>
	<h2>Ihre Rechte</h2>
	<p>Sie können jederzeit Auskunft über Ihre gespeicherten Daten verlangen und deren
	Berichtigung oder Löschung beantragen. Wenden Sie sich dafür an die Praxisverwaltung.</p>
	<h2>Verantwortliche Stelle</h2>
	<p>Hamid Khadir, HiDoctor Praxiszentrum, Georgstraße 12, 30159 Hannover.</p>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
