<?php
declare(strict_types=1);
require_once __DIR__ . '/../src/bootstrap.php';
http_response_code(404);
$seitenTitel = 'Seite nicht gefunden';
$aktuelleSeite = '';
require __DIR__ . '/../includes/header.php';
?>
<section class="abschnitt">
	<div class="karte" style="max-width:560px;margin:2rem auto;text-align:center">
		<p style="font-size:3rem;margin:0" aria-hidden="true">🩺</p>
		<h1>Seite nicht gefunden</h1>
		<p>Diese Seite gibt es leider nicht – aber freie Arzttermine schon.</p>
		<a class="knopf knopf-gelb" href="index.php#aerzte">Freie Termine ansehen</a>
	</div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
