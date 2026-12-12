<?php
declare(strict_types=1);

/* HiDoctor – Abmeldung */

require_once __DIR__ . '/../src/bootstrap.php';

abmelden();
meldung_setzen('erfolg', 'Sie wurden abgemeldet. Auf Wiedersehen!');
weiterleiten('index.php');
