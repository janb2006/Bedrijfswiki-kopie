<?php
/**
 * Centrale instellingen. Alleen hier aanpassen.
 * WIKI_BACKEND: adres van de FastAPI-backend (bereikbaar vanuit browser EN vanaf de webserver)
 * WIKI_CLIENT : 'addit' of 'nedinsco'
 */
if (!defined('WIKI_BACKEND')) {
    define('WIKI_BACKEND', 'http://172.16.10.12:8000');
    define('WIKI_CLIENT', 'addit');
}
