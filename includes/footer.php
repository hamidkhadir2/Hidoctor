<?php
declare(strict_types=1);
/* HiDoctor – Fußbereich jeder Seite */
?>
</main>
<footer class="fuss">
	<div class="fuss-innen">
		<div>
			<a class="logo logo-hell" href="index.php">
				<img src="img/logo.svg" alt="" width="34" height="34">
				<span>Hi<strong>Doctor</strong></span>
			</a>
			<p>Praxis Dr. med. Anna Berger – Ihre Hausärztin in Hannover. Termin einfach online buchen.</p>
			<p class="notfall">Im Notfall wählen Sie bitte <strong>112</strong>. Ärztlicher Bereitschaftsdienst: <strong>116 117</strong>.</p>
		</div>
		<nav aria-label="Fußnavigation">
			<h2>Praxis</h2>
			<a href="index.php#termin">Termin buchen</a>
			<a href="index.php#leistungen">Leistungen</a>
			<a href="index.php#ueber-mich">Über Dr. Berger</a>
			<a href="meine_termine.php">Meine Termine</a>
			<a href="registrieren.php">Konto erstellen</a>
		</nav>
		<nav aria-label="Rechtliches">
			<h2>Rechtliches</h2>
			<a href="impressum.php">Impressum</a>
			<a href="datenschutz.php">Datenschutz</a>
		</nav>
		<div>
			<h2>Kontakt</h2>
			<p>Praxis Dr. med. Anna Berger<br>Georgstraße 12<br>30159 Hannover</p>
			<p>Telefon: 0511 / 123 456<br>E-Mail: praxis@hidoctor.example</p>
		</div>
	</div>
	<div class="fuss-unten">
		<span>© <?= date('Y') ?> Hamid Khadir · HiDoctor</span>
		<span>Öffnungszeiten: Mo–Do 08:00–17:00 Uhr · Fr 08:00–13:00 Uhr</span>
	</div>
</footer>
</body>
</html>
