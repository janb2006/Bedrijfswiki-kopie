#!/bin/bash
# Nachtelijke back-up van BedrijfsWiki, versleuteld met restic.
# Op de server: /usr/local/sbin/bedrijfswiki-backup.sh (eigenaar root, chmod 700)
#
# Per klant: database-dump (gebruiker backup, alleen lezen) en een Qdrant-snapshot.
# Daarna gaan de dumps, de configuratie in /srv/bedrijfswiki en de volumes met gegevens naar de NAS.
set -euo pipefail

export RESTIC_REPOSITORY_FILE=/etc/bedrijfswiki/restic-repository
export RESTIC_PASSWORD_FILE=/etc/bedrijfswiki/restic-wachtwoord
CURL_IMAGE=curlimages/curl:8.11.1
DUMP=/var/backups/bedrijfswiki
VOL=/var/lib/docker/volumes

mkdir -p "$DUMP"
chmod 700 "$DUMP"

for KLANT in addit nedinsco; do
    echo "== $KLANT: database"
    docker exec "$KLANT-postgres" pg_dump -U backup -d wiki -Fc > "$DUMP/$KLANT-wiki.dump"

    echo "== $KLANT: Qdrant-snapshot"
    KEY=$(grep '^QDRANT__SERVICE__API_KEY=' "/srv/bedrijfswiki/$KLANT/qdrant.env" | cut -d= -f2-)
    docker run --rm --network "$KLANT-intern" "$CURL_IMAGE" -sf -X POST \
        -H "api-key: $KEY" "http://$KLANT-qdrant:6333/snapshots" > /dev/null
    # Alleen de snapshots van de laatste twee dagen bewaren
    find "$VOL/${KLANT}_qdrant-snapshots/_data" -name '*.snapshot' -mtime +1 -delete
done

echo "== restic backup"
restic backup --tag nachtelijk \
    "$DUMP" \
    /srv/bedrijfswiki \
    "$VOL/addit_web-storage" "$VOL/addit_backend-data" "$VOL/addit_qdrant-snapshots" \
    "$VOL/nedinsco_web-storage" "$VOL/nedinsco_backend-data" "$VOL/nedinsco_qdrant-snapshots" \
    "$VOL/proxy_caddy-data" "$VOL/portainer_portainer-data"

echo "== oude back-ups opruimen"
restic forget --keep-daily 7 --keep-weekly 4 --keep-monthly 6 --prune

# Op zondag de back-up controleren
if [ "$(date +%u)" = "7" ]; then
    echo "== restic check"
    restic check
fi

echo "Back-up klaar."
