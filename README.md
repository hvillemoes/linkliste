# Linkliste

Lille PHP-webapp med en tæt, overskuelig liste af links gemt i MariaDB.

## Funktioner

- Tabel med **Navn**, **URL**, **Titel** (hentes automatisk fra linkets forside), **Kommentar**, **Login** og **Oprettet**
- **Login og adgangskode** til hver server: adgangskoden gemmes krypteret (AES-256-GCM med `APP_SECRET`), vises aldrig i HTML og kopieres med 📋-knapperne til udklipsholderen
- **🔗 URL-knap**: kopierer URL'en med login/adgangskode indlejret, fx `https://bruger:kode@x.y.zz` (login og kode URL-encodes automatisk) – og åbner den samtidig i et nyt faneblad
- **Sortering** ved klik på hver kolonneoverskrift (skifter mellem A→Å og Å→A)
- **Tilføj**: udfold "＋ Tilføj link" – titlen slås automatisk op fra forsiden
- **Ret**: knappen "Ret" åbner en formular med alle felter + knap til at hente titlen igen
- **Slet**: knappen "Slet" (med bekræftelsesdialog)
- ↻-knap på hver række til at genhente titlen uden at åbne formularen
- Beskyttet mod CSRF og XSS; databasen benytter prepared statements

## Krav

- PHP 8.1+ med udvidelserne `pdo_mysql`, `mbstring`, `openssl`, `curl` (eller `allow_url_fopen`)
- MariaDB 10.4+ (eller MySQL 8+)

## Installation

1. Opret database, bruger og tabel:

   ```bash
   mysql -u root -p < schema.sql
   ```

2. Ret i `config.php`:
   - `DB_PASS` (og evt. host/port/brugernavn)
   - `APP_SECRET` – generér en lang tilfældig streng, fx:

     ```bash
     php -r "echo bin2hex(random_bytes(32));"
     ```

     Vigtigt: `APP_SECRET` bruges til at kryptere adgangskoderne. Skifter du den senere, kan gamle adgangskoder ikke dekrypteres længere.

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
| `lib.php`     | DB-forbindelse, titel-hentning, kryptering, hjælpefunktioner |
| `credential.php` | Endpoint som 📋-knapperne henter login/kode fra (POST + CSRF) |
| `config.php`  | Adgangskoder og indstillinger                  |
| `style.css`   | Udseende                                       |
| `schema.sql`  | Database- og tabeloprettelse                   |

## Opgradering fra version uden login/adgangskode

Udkommentér de to `ALTER TABLE`-linjer nederst i `schema.sql` og kør den mod databasen.

## Sikkerhed omkring gemte adgangskoder

- Adgangskoder gemmes **kun krypteret** i kolonnen `password_enc` (AES-256-GCM, nøgle afledt af `APP_SECRET`)
- De sendes aldrig til browseren som HTML – kun på POST-forespørgsel med gyldig CSRF-token fra `credential.php`
- Kør siden bag HTTPS, så login/adgangskode beskyttes under transport

## Om URL'er med indlejret login (`https://login:kode@vært`)

🔗-knappen bygger URL'en korrekt (login og kode URL-encodes, port/sti/query bevares). Bemærk dog, at de fleste
moderne browsere (Chrome, Edge, senere Firefox) **fjerner** login/kode fra adresselinjen ved almindelig
navigation – så formatet er primært anvendeligt til API'er, scripts, `curl`, git m.v. Til almindelig
browser-login med HTTP Basic Auth er det ofte lettere at indsætte login og kode fra 📋-knapperne i
browserens login-dialog.
