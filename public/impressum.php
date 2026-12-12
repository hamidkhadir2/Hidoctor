<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';
$seitenTitel = 'Impressum';
$aktuelleSeite = 'impressum.php';
require __DIR__ . '/../includes/header.php';
?>
<section class="abschnitt" style="max-width:760px">
	<h1>Impressum</h1>
	<p><strong>HiDoctor Praxiszentrum</strong><br>Georgstraße 12<br>30159 Hannover</p>
	<p>Telefon: 0511 / 123 456<br>E-Mail: praxis@hidoctor.example</p>
	<h2>Verantwortlich für den Inhalt</h2>
	<p>Hamid Khadir</p>
	<p>HiDoctor ist ein Softwareprojekt zur Online-Terminbuchung für Arztpraxen.
	Alle Ärzte, Patienten und Termine in dieser Demo sind Beispieldaten.</p>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
