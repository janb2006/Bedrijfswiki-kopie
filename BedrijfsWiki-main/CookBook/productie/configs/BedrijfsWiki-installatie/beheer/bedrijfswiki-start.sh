#!/bin/bash
# Start alle stacks van BedrijfsWiki na het opstarten van de server.
# Op de server: /usr/local/sbin/bedrijfswiki-start.sh (eigenaar root, chmod 700)
# Wordt uitgevoerd door bedrijfswiki-start.service; met de hand kan ook:
#   sudo systemctl restart bedrijfswiki-start
#
# Docker start de containers na een herstart al zelf (restart: unless-stopped). Dit script is
# het vangnet: het zet ook containers aan die met "docker compose stop" of "down" uit zijn gezet,
# en probeert het opnieuw als het netwerk nog niet klaar was (Caddy luistert op het LAN-adres).
#
# Volgorde: eerst ai en proxy (die maken de netwerken ai-<klant> en <klant>-proxy), dan de klanten.
# Een stack waarvan .env nog een plekhouder (<...>) bevat, is nog niet ingericht en wordt overgeslagen.
set -uo pipefail

BASIS=${BEDRIJFSWIKI_MAP:-/srv/bedrijfswiki}
STACKS="ai proxy addit nedinsco portainer"
POGINGEN=3
WACHT=20
fout=0

for STACK in $STACKS; do
    MAP="$BASIS/$STACK"
    if [ ! -f "$MAP/compose.yaml" ]; then
        echo "$STACK: geen compose.yaml, overgeslagen"
        continue
    fi
    if [ -f "$MAP/.env" ] && grep -q '^[^#]*<' "$MAP/.env"; then
        echo "$STACK: .env is nog niet ingevuld, overgeslagen"
        continue
    fi
    gelukt=0
    for poging in $(seq 1 "$POGINGEN"); do
        if (cd "$MAP" && docker compose up -d); then
            gelukt=1
            break
        fi
        echo "$STACK: poging $poging mislukt, opnieuw over $WACHT seconden"
        sleep "$WACHT"
    done
    if [ "$gelukt" = 1 ]; then
        echo "$STACK: gestart"
    else
        echo "$STACK: NIET gestart na $POGINGEN pogingen"
        fout=1
    fi
done

docker ps --format 'table {{.Names}}\t{{.Status}}'
exit "$fout"
