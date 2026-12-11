# data beheer systeem
## website starten

de website gebruikt **postgresql** (schema `beheer`, databasegebruiker `web_app`). mysql/mariadb wordt niet meer gebruikt.

1. zorg voor een postgresql-database `wiki` met de rollen uit het installatiehandboek (script `initdb/01-rollen-en-schemas.sh`).
2. maak de tabellen één keer aan als `postgres`: `psql -U postgres -d wiki -v ON_ERROR_STOP=1 -f migraties/beheer.sql`. de website maakt zelf geen tabellen meer.
3. zet in xampp `extension=pdo_pgsql` aan in `C:\xampp\php\php.ini` en start apache. zet `DB_*` in `includes/config.local.php` (zie `includes/config.local.example.php`).
4. open http://localhost/BedrijfsWiki/ (of het pad waar het project staat) en registreer het bedrijf met een eigen beheeraccount (`register.php`, met `REGISTRATION_ENABLED=1`).

er wordt geen account `admin` meer aangemaakt. alleen lokaal, als de backend onbereikbaar is (`TEST_LOGIN`), maakt inloggen met admin / admin een testbeheerder aan.

het testaccount admin / admin werkt alleen als de backend onbereikbaar is en je de site op dezelfde computer via localhost opent (`TEST_LOGIN`).

wachtwoorden staan alleen in de backend op de server, niet in de database van de website. een wachtwoord dat je in beheer → gebruikers invult, gaat direct naar de server (`POST /users` en `PUT /users/{naam}/password`, die alleen werken als de backend een `API_KEY` heeft).

## op een server zetten

de nieuwe ai-server gebruikt docker: het image bouw je met `docker/Dockerfile` (code in het image, php 8.4, apache afgeschermd) en de stappen staan in het installatiehandboek (fase 5). `docs/server-installatie.md` beschrijft nog de oude installatie met mariadb.

oude installatie: zie `docs/server-installatie.md`. eigen instellingen van een server (wachtwoorden, adres van de backend, api-sleutel) zet je in `includes/config.local.php`; kopieer daarvoor `includes/config.local.example.php`. dat bestand staat niet in git en een update overschrijft het niet. voor apache op linux staat een voorbeeld in `docs/apache-bedrijfswiki.conf`. op 172.16.10.12 draait de site in docker naast de backend; de bestanden daarvoor staan in `docker/` (stap 2c in de handleiding). in docker komen de instellingen uit `docker-compose.yml` en `.env` van de backend in plaats van `config.local.php`.

## pagina's

- `login.php`: inloggen
- `data.php`: overzicht van de documenten (alleen documenten waar je toegang toe hebt)
- `data-edit.php`: documenten bewerken, toegang kiezen en ter controle aanbieden
- `page.php`: wiki-weergave van een goedgekeurd document (hier linkt de ai-chat naartoe)
- `review.php`: controle van nieuwe content (rol controleur of beheerder)
- `admin.php`: beheer van gebruikers, afdelingen, rollen, e-mails en logboek (rol beheerder)
- `ai-chat.php`: chat met de ai
- `dashboard.php`: dashboard
- `settings.php`: instellingen

## backend

de website gebruikt een fastapi-backend voor verschillende functies. het adres en de klant staan in `includes/config.php`.

- de browser praat niet meer rechtstreeks met de backend. `assets/js/app.js` roept `api/wiki.php?r=<pad>` aan; dat bestand controleert rol, toegang, dlp en de controle-workflow en stuurt de aanvraag dan door.
- `api/ai-chat.php` stuurt berichten van de ai-chat door naar de backend, met `excluded_page_ids`: de vertrouwelijke documenten waar de gebruiker geen toegang toe heeft. Daar zoekt de ai dan niet in. Daarna controleert het bestand het antwoord nog een keer.
- heeft de backend een `API_KEY`, zet dan dezelfde waarde als `WIKI_API_KEY` in `includes/config.local.php` (of als omgevingsvariabele). elke aanroep stuurt die mee als header `X-API-Key`.
- `api/images.php` slaat afbeeldingen op en toont ze alleen aan wie toegang heeft.
- cors op de backend is niet meer nodig voor de website; zet de backend het liefst achter een firewall zodat alleen de webserver erbij kan.

## governance: controle, vertrouwelijkheid en rollen

het volledige ontwerp staat in `docs/governance.md`. kort:

1. **standaard indexeren na controle.** er is geen knop "indexeren voor ai" meer. "opslaan en ter controle" stuurt het document naar een gekozen controleur, die een e-mail krijgt met een link naar `review.php`. keurt de controleur goed, dan wordt het document gepubliceerd, geïndexeerd voor de ai en zichtbaar in de wiki. bij afkeuren krijgt de auteur de opmerking. niemand keurt zijn eigen inhoud goed.
2. **vertrouwelijkheid en rollen.** per document kies je "intern" of "vertrouwelijk" met afdelingen en/of gebruikers. wie geen toegang heeft, ziet het document niet en de ai geeft geen antwoord eruit. een dlp-controle (`includes/dlp.php`) zoekt iban, bsn, creditcardnummers, wachtwoorden en sleutels en houdt een intern document met zulke gegevens tegen tot de auteur de toegang beperkt of bewust bevestigt. rollen, afdelingen en gebruikers beheer je op `admin.php`.
3. **link naar bron.** elke bron onder een ai-antwoord linkt naar `page.php?id=…`.
4. **afbeeldingen via de chatbot.** bij vragen over een afbeelding, knop of scherm toont de chat de afbeelding(en) uit de bronpagina met een link naar de plek op de pagina (`page.php?id=…#afb-N`). afbeeldingen komen uit de editor (knop 🖼) of uit pdf's: pagina's met een foto of screenshot worden bij het uploaden als afbeelding bewaard.

### e-mail instellen

standaard worden e-mails niet echt verstuurd maar opgeslagen in `storage/mail` en getoond onder beheer → e-mails (`MAIL_TRANSPORT = log`). om echt te versturen zet je in `includes/config.php` of als omgevingsvariabelen:

- `MAIL_TRANSPORT` = `smtp`
- `SMTP_HOST`, `SMTP_PORT` (587), `SMTP_SECURE` (`tls` of `ssl`), `SMTP_USER`, `SMTP_PASS`
- `MAIL_FROM` en `APP_URL` (het adres van de website, voor de links in de e-mail)

een controleur krijgt alleen een e-mail als bij die gebruiker een e-mailadres staat (beheer → gebruikers of instellingen).

### gebruikers

gebruikers die bij de backend kunnen inloggen worden bij hun eerste login automatisch aangemaakt met de rol lezer (`GOV_DEFAULT_ROLE`). een beheerder geeft daarna de juiste rol en afdelingen. op `admin.php` kun je ook gebruikers met een eigen wachtwoord aanmaken, bijvoorbeeld een controleur om de workflow te testen.

## pdf uploaden

ik heb op de pagina `data-edit.php` een aparte functie gemaakt om pdf bestanden naar de webserver te uploaden.

de gebruiker kan een pdf kiezen en op uploaden klikken. het bestand wordt dan naar `api/upload-pdf.php` gestuurd. daar wordt gecontroleerd of het een pdf is en of het bestand niet groter is dan de maximale grootte (standaard 39 mb, zie hieronder).

als alles goed is, wordt de pdf op de server opgeslagen met een willekeurige bestandsnaam. de gebruiker krijgt daarna een melding of het uploaden gelukt is.

de bestaande knop `+ voeg bestand toe` blijft gewoon werken zoals eerst. die stuurt bestanden naar de fastapi-backend. de nieuwe pdf-upload staat daar los van.

## bestanden die ik hiervoor heb aangepast

- `data-edit.php`: hier staat het uploadformulier en hier wordt pdf.js geladen.
- `assets/js/app.js`: verstuurt de pdf naar de server, leest de tekst uit, bewaart pagina's met afbeeldingen, biedt het document ter controle aan en toont de melding.
- `assets/css/styles.css`: bevat de opmaak van de uploadfunctie.
- `api/upload-pdf.php`: ontvangt de pdf en controleert of de gebruiker is ingelogd.
- `includes/pdf-storage.php`: controleert de pdf en slaat hem op.
- `includes/config.php`: bevat de instellingen voor de opslaglocatie en de maximale bestandsgrootte.
- `storage/.htaccess`: voorkomt dat geüploade bestanden als script worden uitgevoerd.
- `README.md`: bevat uitleg over de upload en hoe de volgende programmeur het bestand kan terugvinden.

## opslag van de pdf

de pdf wordt standaard opgeslagen in `storage/pdfs` binnen het project. de opslaglocatie kan worden aangepast via `PDF_STORAGE_DIR` in `includes/config.php` of via een omgevingsvariabele.

de maximale bestandsgrootte (`PDF_MAX_BYTES`) volgt standaard uit `php.ini`: de kleinste van `upload_max_filesize` en `post_max_size` min 1 mb. in xampp is dat 39 mb. voor grotere pdf's verhoog je die twee in `C:\xampp\php\php.ini` en herstart je apache. je kunt ook zelf `PDF_MAX_BYTES` (in bytes) instellen als omgevingsvariabele.

na het uploaden krijgt het bestand een `storage_key`. hiermee kan de volgende programmeur het juiste bestand terugvinden. de functie `resolveStoredPdf()` uit `includes/pdf-storage.php` kan die sleutel omzetten naar het bestandspad op de server.

## overdracht naar de ai-backend

de fastapi-backend draait op een andere machine dan mijn php-website. daarom kan de ai-backend niet zomaar bij de bestanden op mijn webserver.

daarom wordt de tekst van de pdf in de browser uitgelezen en niet het bestand zelf naar de backend gestuurd. dit gaat zo:

1. de pdf wordt eerst opgeslagen op de webserver, zoals hierboven beschreven.
2. `readPdf()` in `assets/js/app.js` leest per pagina de tekst uit de pdf met pdf.js en kijkt of er een afbeelding op de pagina staat. pdf.js wordt geladen vanaf cdnjs in `data-edit.php`.
3. pagina's met een afbeelding worden als jpg naar `api/images.php` gestuurd. de tekst komt met `[Pagina N]` en de afbeelding (`![…](api/images.php?id=…)`) in de inhoud van het document. als de titel nog leeg is, wordt de bestandsnaam de titel.
4. `save()` slaat het document op en biedt het ter controle aan. pas als de controleur goedkeurt, roept de website `/pages/{id}/index` aan en zet de backend de tekst in de vector database.

daarna kan de ai-chat de inhoud van de pdf gebruiken en bij vragen over een knop of afbeelding de juiste pdf-pagina tonen.

let op:

- een gescande pdf bestaat alleen uit afbeeldingen. daar kan geen tekst uit gelezen worden. de pdf wordt dan wel opgeslagen, maar er wordt niets toegevoegd en de gebruiker krijgt een melding.
- de hele pdf komt als één document in de wiki. hoe goed de ai lange documenten gebruikt, hangt af van hoe de backend de tekst opdeelt.
- de pdf zelf staat niet in de database; wel de rij voor de afbeeldingen en de toegangsregels van het document.

## testen

ik kan de upload testen door de website te openen, naar data bewerken te gaan en een pdf te uploaden. daarna controleer ik of het bestand is opgeslagen en of de juiste melding verschijnt.

ook moet ik controleren of bestanden die geen pdf zijn en bestanden groter dan de maximale grootte worden geweigerd.

daarna stel ik in de ai-chat een vraag over iets dat alleen in de pdf staat. als het goed is, geeft de ai antwoord met het document als bron.

### governance testen

1. maak als `admin` op `admin.php` een gebruiker met de rol controleur (met e-mailadres en wachtwoord) en een lezer in een andere afdeling.
2. maak een document, kies "vertrouwelijk" met één afdeling en kies de controleur. het document staat nog niet in de wiki en de controleur heeft een e-mail (beheer → e-mails).
3. log in als controleur, open "controle" en keur goed. het document staat nu in de wiki en de ai kan erover antwoorden, met een link naar de bron.
4. log in als de lezer uit de andere afdeling: het document is onzichtbaar en de ai weigert een antwoord. dat staat ook in beheer → logboek.
5. zet een iban in een intern document: opslaan wordt tegengehouden tot je de toegang beperkt of bevestigt.