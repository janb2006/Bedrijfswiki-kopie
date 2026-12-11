# De website op een server zetten

Deze handleiding zet de PHP-website (de frontend) op een eigen webserver. De FastAPI-backend draait al apart op 172.16.10.12:8000. De database en de bestanden van je eigen pc gaan mee, zodat gebruikers, rollen, toegangsregels en afbeeldingen hetzelfde blijven.

## Wat de server nodig heeft

- PHP 8.1 of nieuwer, met de extensies `pdo_mysql`, `curl`, `mbstring`, `fileinfo` en `openssl`
- MariaDB of MySQL
- Apache. De mappen `storage/`, `includes/` en `database/` worden met `.htaccess` afgeschermd.
- Een netwerkverbinding met de backend. Test dat op de server met `curl http://172.16.10.12:8000/health`; je moet `{"status":"ok"}` of iets vergelijkbaars terugkrijgen.

## Stap 1: pakket maken op je eigen pc

Open PowerShell en voer uit:

```powershell
cd $HOME\Desktop
C:\xampp\mysql\bin\mysqldump.exe -u root --result-file=bedrijfswiki.sql bedrijfswiki
tar -czf bedrijfswiki-code.tar.gz --exclude=.git --exclude=.claude --exclude=BedrijfsWiki/storage --exclude=config.local.php -C C:\xampp\htdocs BedrijfsWiki
tar -czf bedrijfswiki-storage.tar.gz -C C:\xampp\htdocs\BedrijfsWiki storage
```

Je krijgt drie bestanden op je bureaublad:

- `bedrijfswiki.sql`: de governance-database. Daarin staan gebruikers, rollen, afdelingen, toegangsregels, controles en het logboek.
- `bedrijfswiki-code.tar.gz`: de website zonder `.git` en zonder `storage`.
- `bedrijfswiki-storage.tar.gz`: geüploade PDF's, afbeeldingen en goedgekeurde versies.

Gebruik `--result-file` en niet `>`. PowerShell schrijft met `>` UTF-16, en dat kan MySQL niet inlezen.

## Stap 2a: Linux-server (Ubuntu 22.04 of nieuwer, Debian 12)

Kopieer de bestanden vanaf je pc:

```powershell
scp bedrijfswiki.sql bedrijfswiki-code.tar.gz bedrijfswiki-storage.tar.gz gebruiker@<ip-van-de-server>:~/
```

Installeer de software op de server. `fileinfo` en `openssl` zitten standaard in PHP.

```bash
sudo apt update
sudo apt install apache2 mariadb-server php libapache2-mod-php php-mysql php-curl php-mbstring
```

Pak de website uit:

```bash
sudo tar -xzf ~/bedrijfswiki-code.tar.gz -C /var/www/html
sudo tar -xzf ~/bedrijfswiki-storage.tar.gz -C /var/www/html/BedrijfsWiki
sudo chown -R www-data:www-data /var/www/html/BedrijfsWiki/storage
```

Maak de database en een eigen gebruiker, en lees de export in. Kies een wachtwoord zonder `'`.

```bash
sudo mysql -e "CREATE DATABASE bedrijfswiki CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
sudo mysql -e "CREATE USER 'wiki'@'localhost' IDENTIFIED BY 'kies-een-wachtwoord'"
sudo mysql -e "GRANT ALL PRIVILEGES ON bedrijfswiki.* TO 'wiki'@'localhost'"
sudo mysql bedrijfswiki < ~/bedrijfswiki.sql
```

Maak de instellingen voor deze server:

```bash
cd /var/www/html/BedrijfsWiki/includes
sudo cp config.local.example.php config.local.php
sudo nano config.local.php
sudo chown root:www-data config.local.php
sudo chmod 640 config.local.php
```

Vul in `config.local.php` in:

- `DB_HOST` op `'localhost'`
- `DB_PASS` met het wachtwoord van hierboven
- `WIKI_API_KEY`, als de backend in zijn `.env` een `API_KEY` heeft

`TEST_LOGIN` blijft `false`.

Zet de Apache-instellingen aan. Die regelen de afscherming van de mappen en de uploadlimiet van 40 MB.

```bash
sudo cp /var/www/html/BedrijfsWiki/docs/apache-bedrijfswiki.conf /etc/apache2/conf-available/bedrijfswiki.conf
sudo a2enconf bedrijfswiki
sudo systemctl reload apache2
```

Controleer of het werkt:

```bash
curl -s -o /dev/null -w "%{http_code}\n" http://localhost/BedrijfsWiki/login.php
curl -s -o /dev/null -w "%{http_code}\n" http://localhost/BedrijfsWiki/storage/.htaccess
```

De eerste regel moet `200` geven, de tweede `403`. Open daarna in je browser `http://<ip-van-de-server>/BedrijfsWiki/`.

## Stap 2b: Windows-server met XAMPP

1. Installeer XAMPP (PHP 8.2). Zet in het XAMPP Control Panel Apache en MySQL aan als service (vinkje "Service"), dan starten ze mee met Windows.
2. Pak de website uit in PowerShell:
   ```powershell
   tar -xzf bedrijfswiki-code.tar.gz -C C:\xampp\htdocs
   tar -xzf bedrijfswiki-storage.tar.gz -C C:\xampp\htdocs\BedrijfsWiki
   ```
3. Maak de database en lees de export in. PowerShell kent geen `<`, daarom gaat de import via `cmd`.
   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE bedrijfswiki CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER 'wiki'@'localhost' IDENTIFIED BY 'kies-een-wachtwoord'; GRANT ALL PRIVILEGES ON bedrijfswiki.* TO 'wiki'@'localhost';"
   cmd /c "C:\xampp\mysql\bin\mysql.exe -u root bedrijfswiki < bedrijfswiki.sql"
   ```
4. Kopieer `includes\config.local.example.php` naar `includes\config.local.php`. Vul `DB_PASS` en eventueel `WIKI_API_KEY` in en laat `DB_HOST` op `'127.0.0.1'`.
5. Zet in `C:\xampp\php\php.ini` `display_errors = Off`. `upload_max_filesize` en `post_max_size` staan in XAMPP al op 40M. Herstart Apache.
6. Sta poort 80 toe in Windows Defender Firewall als Windows daarom vraagt, alleen voor privé/domeinnetwerken.

XAMPP leest `.htaccess` in `htdocs` al, dus de mappen zijn meteen afgeschermd. Controleer dat met `http://<ip-van-de-server>/BedrijfsWiki/storage/.htaccess`; dat moet "Forbidden" geven.

## Stap 2c: in Docker naast de backend (zo draait het op 172.16.10.12)

De website draait dan als extra dienst in de `docker-compose.yml` van de backend, met een eigen MariaDB. Op de server hoef je dan geen PHP, Apache of MariaDB te installeren. De bestanden in `docker/` (Dockerfile en php.ini) horen daarbij.

1. Zet de website in `~/Wikiendatabase/frontend`. Dat is deze hele map, inclusief `docker/`, `storage/` en de `.htaccess`-bestanden.
2. Zet de nieuwe `docker-compose.yml` en `.dockerignore` van de backend in `~/Wikiendatabase`.
3. Maak de map `~/Wikiendatabase/dbinit` en zet daar `bedrijfswiki.sql` uit stap 1 in. Dat moet vóór de eerste start: alleen dan wordt het bestand ingelezen.
4. Zet in `~/Wikiendatabase/.env` een wachtwoord voor de database, alleen letters en cijfers:
   ```
   WIKI_DB_PASSWORD=kies-een-wachtwoord
   ```
5. Geef de webserver in de container (gebruiker `www-data`, nummer 33) schrijfrechten op de opslag, en start alles:
   ```bash
   cd ~/Wikiendatabase
   sudo chown -R 33:33 frontend/storage
   sudo docker compose up -d
   ```
6. Controleer of het werkt:
   ```bash
   sudo docker compose ps
   curl -s -o /dev/null -w "%{http_code}\n" http://localhost:8080/login.php
   curl -s -o /dev/null -w "%{http_code}\n" http://localhost:8080/storage/.htaccess
   ```
   De containers moeten op "Up" staan. De eerste `curl` moet `200` geven, de tweede `403`. Geeft de tweede iets anders, dan zijn de `.htaccess`-bestanden niet meegekopieerd. Zet in WinSCP verborgen bestanden aan met Ctrl+Alt+H en kopieer opnieuw.
7. Open in je browser `http://172.16.10.12:8080/`.

De website praat binnen Docker met de backend via `http://backend:8000` en gebruikt automatisch dezelfde `API_KEY`. Een nieuwe versie zet je gewoon met WinSCP over de oude in `frontend/`; dat werkt meteen. Alleen na een wijziging in `docker/` voer je `sudo docker compose up -d --build` uit.

Fouten bekijk je met `sudo docker logs wiki-frontend` en `sudo docker logs wiki-mariadb`. Wil je de export opnieuw inlezen? Dat gaat met `sudo docker compose down`, daarna `sudo docker volume rm wikiendatabase_wikidb` en dan weer `sudo docker compose up -d`. Let op: dat wist alles wat op de server in de database is veranderd.

## Na de installatie

- **Inloggen.** Log in met een account van de backend, bijvoorbeeld `admin` met het `ADMIN_PASSWORD` uit de `.env` van de backend. Het testaccount admin / admin werkt op de server niet: dat staat alleen aan als je de site op dezelfde computer via localhost opent (`TEST_LOGIN`).
- **E-mail.** Moeten controleurs echt e-mail krijgen, zet dan in `config.local.php` `MAIL_TRANSPORT` op `'smtp'` en vul de `SMTP_*`-regels en `APP_URL` in.
- **Update.** Maak op je pc opnieuw `bedrijfswiki-code.tar.gz` en pak hem op de server uit over de oude versie. Op Linux is dat `sudo tar -xzf ~/bedrijfswiki-code.tar.gz -C /var/www/html`. `config.local.php` en `storage/` zitten niet in dat pakket en blijven dus staan. De database werkt zichzelf bij.
- **Back-up.** Bewaar regelmatig de map `storage/` en een `mysqldump` van `bedrijfswiki`. De pagina's zelf staan in de backend (PostgreSQL) en hebben hun eigen back-up nodig.
