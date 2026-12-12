<?php
declare(strict_types=1);

/*
 * HiDoctor – Konfiguration (Vorlage)
 * install.php kopiert diese Datei nach config/config.php.
 * Die echte config.php wird nie ins Repository eingecheckt (.gitignore).
 */

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'hidoctor');
define('DB_USER', 'root');
define('DB_PASS', '');

define('APP_NAME', 'HiDoctor');
define('APP_AUTOR', 'Hamid Khadir');
define('SESSION_TIMEOUT', 3600);        // Sekunden Inaktivität bis zur Abmeldung
define('LOGIN_MAX_VERSUCHE', 5);        // Fehlversuche bis zur Sperre
define('LOGIN_SPERRE_MINUTEN', 15);     // Dauer der Sperre
define('BUCHUNG_TAGE_VORAUS', 14);      // wie viele Tage im Voraus Termine sichtbar sind
