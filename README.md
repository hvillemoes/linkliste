# Linkliste

Lille PHP-webapp med en tæt, overskuelig liste af links gemt i MariaDB.

## Funktioner

- Tabel med **Navn**, **URL**, **Titel** (hentes automatisk fra linkets forside), **Kommentar** og **Oprettet**
- **Sortering** ved klik på hver kolonneoverskrift (skifter mellem A→Å og Å→A)
- **Tilføj**: udfold "＋ Tilføj link" – titlen slås automatisk op fra forsiden
- **Ret**: knappen "Ret" åbner en formular med alle felter + knap til at hente titlen igen
- **Slet**: knappen "Slet" (med bekræftelsesdialog)
- ↻-knap på hver række til at genhente titlen uden at åbne formularen
- Beskyttet mod CSRF og XSS; databasen benytter prepared statements

## Krav

- PHP 8.1+ med udvidelserne `pdo_mysql`, `mbstring`, `curl` (eller `allow_url_fopen`)
- MariaDB 10.4+ (eller MySQL 8+)

## Installation

1. Opret database, bruger og tabel:

   ```bash
   mysql -u root -p < schema.sql
   ```

2. Ret adgangskoden i `config.php` (`DB_PASS`) og evt. host/port/brugernavn.

3. Læg filerne på din webserver (eller test lokalt):

   ```bash
   php -S localhost:8000
   ```

   og åbn http://localhost:8000/index.php

## Filer

| Fil           | Indhold                                        |
|---------------|------------------------------------------------|
| `index.php`   | Listen: sortering, tilføj, slet, genhent titel |
| `edit.php`    | Ret/slet-formular for ét link                  |
| `lib.php`     | DB-forbindelse, titel-hentning, hjælpefunktioner |
| `config.php`  | Adgangskoder og indstillinger                  |
| `style.css`   | Udseende                                       |
| `schema.sql`  | Database- og tabeloprettelse                   |
