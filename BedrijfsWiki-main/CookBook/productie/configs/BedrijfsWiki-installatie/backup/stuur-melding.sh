#!/bin/bash
# Stuurt een korte melding naar de beheerders via msmtp.
# Op de server: /usr/local/sbin/stuur-melding.sh (eigenaar root, chmod 755)
# Gebruik: stuur-melding.sh "onderwerp" "tekst"
set -euo pipefail
ONTVANGER=$(cat /etc/bedrijfswiki/melding-adres)
printf 'Subject: %s\n\n%s\n' "$1" "$2" | /usr/bin/msmtp "$ONTVANGER"
