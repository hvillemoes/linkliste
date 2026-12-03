<?php
// ------------------------------------------------------------------
// Konfiguration – ret værdierne her til dit eget miljø
// ------------------------------------------------------------------

const DB_HOST = 'localhost';
const DB_PORT = 3306;
const DB_NAME = 'linkliste';
const DB_USER = 'linkliste';
const DB_PASS = 'SKIFT_MIG';

const APP_TITLE = 'Linkliste';
const TITLE_MAX_LEN = 300;   // max længde af titel fra forsiden
const FETCH_TIMEOUT = 8;     // sekunder til hentning af <title>

// Nøgle til kryptering af gemte adgangskoder (AES-256-GCM).
// Generér selv en lang tilfældig streng, fx: php -r "echo bin2hex(random_bytes(32));"
const APP_SECRET = 'SKIFT_MIG_GENERER_EN_LANG_TILFAELDIG_STRENG';
