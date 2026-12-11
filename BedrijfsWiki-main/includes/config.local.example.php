<?php
/**
 * Voorbeeld voor de instellingen van één server.
 * Kopieer naar includes/config.local.php en vul in. config.local.php staat niet in git,
 * dus wachtwoorden blijven op de server en een update overschrijft ze niet.
 * Alles wat je hier niet zet, komt uit includes/config.php.
 */

// FastAPI-backend, gezien vanaf deze webserver
define('WIKI_BACKEND', 'http://172.16.10.12:8000');
define('WIKI_CLIENT', 'addit');
define('WIKI_API_KEY', '');            // zelfde als API_KEY in de .env van de backend, leeg als die er geen heeft

// Op een server nooit het testaccount admin / admin
define('TEST_LOGIN', false);

// Beheerdatabase (PostgreSQL, rol web_app; tabellen uit migraties/beheer.sql)
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 5432);
define('DB_NAME', 'wiki');
define('DB_USER', 'web_app');
define('DB_PASS', 'VERANDER-DIT');

// Adres van de website voor de links in e-mails naar controleurs, bijv. http://<ip-van-de-webserver>/BedrijfsWiki.
// Leeg = automatisch uit de aanvraag.
define('APP_URL', '');

// E-mail: 'log' = alleen opslaan en tonen onder Beheer → E-mails, 'smtp' = echt versturen
define('MAIL_TRANSPORT', 'log');
// define('MAIL_FROM', 'wiki@bedrijf.nl');
// define('SMTP_HOST', 'smtp.office365.com');
// define('SMTP_PORT', 587);
// define('SMTP_SECURE', 'tls');
// define('SMTP_USER', 'wiki@bedrijf.nl');
// define('SMTP_PASS', '');
