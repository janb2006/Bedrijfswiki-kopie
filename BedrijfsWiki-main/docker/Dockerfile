# =====================================================================================
# BedrijfsWiki – website (PHP + Apache) voor productie
# =====================================================================================
# Bouwen vanuit de hoofdmap van de website (handboek, stap 5.4):
#   sudo docker build -f docker/Dockerfile -t bedrijfswiki-web:<versie> .
#
# - De code zit in het image. Een nieuwe versie = een nieuw image met een nieuw versienummer.
# - De code is van root en alleen-lezen voor Apache (www-data). Alleen storage/ is schrijfbaar;
#   die map is in compose.yaml een volume (web-storage), zodat uploads een nieuwe versie overleven.
# - Instellingen en wachtwoorden komen uit web.env (omgevingsvariabelen), nooit uit het image.
#   Welke bestanden niet in het image komen, staat in .dockerignore (hoofdmap).
# =====================================================================================
FROM php:8.4.28-apache-trixie

# PostgreSQL-driver en OPcache. libpq5 blijft (nodig om te draaien); libpq-dev is alleen nodig
# om te bouwen en gaat er daarna weer uit, zodat het image klein blijft.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends libpq5 libpq-dev; \
    docker-php-ext-install -j"$(nproc)" pdo_pgsql opcache; \
    apt-get purge -y --auto-remove libpq-dev; \
    rm -rf /var/lib/apt/lists/*

# PHP: de productie-instellingen van PHP zelf, met onze aanvullingen erover (docker/php.ini).
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-bedrijfswiki.ini"

# Apache: afschermen, echte IP-adressen van bezoekers via Caddy (docker/apache-bedrijfswiki.conf).
COPY docker/apache-bedrijfswiki.conf /etc/apache2/conf-available/bedrijfswiki.conf
RUN set -eux; \
    a2enmod remoteip headers; \
    a2disconf serve-cgi-bin; \
    a2enconf bedrijfswiki; \
    sed -i 's#CustomLog ${APACHE_LOG_DIR}/access.log combined#CustomLog ${APACHE_LOG_DIR}/access.log combined env=!geen_log#' \
        /etc/apache2/sites-available/000-default.conf; \
    apache2ctl -t

# De code. Daarna: alles van root (alleen-lezen voor Apache), behalve storage/ (van www-data).
COPY . /var/www/html/
RUN set -eux; \
    rm -rf /var/www/html/docker; \
    mkdir -p /var/www/html/storage/pdfs /var/www/html/storage/images /var/www/html/storage/approved /var/www/html/storage/mail; \
    chown -R root:root /var/www/html; \
    find /var/www/html -type d -exec chmod 755 {} +; \
    find /var/www/html -type f -exec chmod 644 {} +; \
    chown -R www-data:www-data /var/www/html/storage; \
    find /var/www/html/storage -type d -exec chmod 750 {} +; \
    find /var/www/html/storage -type f -exec chmod 640 {} +

# Op een server nooit het testaccount admin/admin en nooit 2FA overslaan.
ENV TEST_LOGIN=0 \
    DEV_SKIP_2FA=0

# Docker controleert elke 30 seconden of de website (en daarmee de database) antwoordt.
HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
    CMD curl -fsS -o /dev/null http://127.0.0.1/login.php || exit 1
