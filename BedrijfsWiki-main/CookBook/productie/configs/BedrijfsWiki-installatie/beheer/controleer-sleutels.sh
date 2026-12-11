#!/bin/bash
# Controleert of de sleutels en wachtwoorden in de verschillende bestanden bij elkaar passen.
# Toont alleen [OK] of [FOUT], nooit de sleutels zelf.
# Op de server: /usr/local/sbin/controleer-sleutels.sh (eigenaar root, chmod 700)
# Gebruik: sudo controleer-sleutels.sh
set -uo pipefail

B=${BEDRIJFSWIKI_MAP:-/srv/bedrijfswiki}
fout=0

# Waarde van NAAM uit een env-bestand (zonder Windows-regeleinde)
waarde() { grep -m1 "^$2=" "$1" 2>/dev/null | cut -d= -f2- | tr -d '\r'; }
# Inhoud van een secrets-bestand
geheim() { tr -d '\r\n' < "$1" 2>/dev/null; }

goed() { echo "  [OK]   $1"; }
slecht() { echo "  [FOUT] $1"; fout=1; }

gelijk() {   # omschrijving, waarde 1, waarde 2
    if [ -z "$2" ] || [ -z "$3" ]; then slecht "$1: ontbreekt"
    elif [ "$2" != "$3" ]; then slecht "$1: komt niet overeen"
    else goed "$1"; fi
}

lang_genoeg() {   # omschrijving, waarde
    if [ "${#2}" -ge 32 ]; then goed "$1 is lang genoeg"; else slecht "$1 is korter dan 32 tekens"; fi
}

rechten() {   # bestand moet 600 zijn
    [ -f "$1" ] || return 0
    local r; r=$(stat -c %a "$1")
    if [ "$r" = "600" ]; then goed "$(basename "$1") heeft rechten 600"; else slecht "$(basename "$1") heeft rechten $r (moet 600 zijn: sudo chmod 600 $1)"; fi
}

echo "AI-dienst:"
VLLM=$(waarde "$B/ai/vllm.env" VLLM_API_KEY)
if [ -n "$VLLM" ]; then lang_genoeg "VLLM_API_KEY" "$VLLM"; else slecht "VLLM_API_KEY ontbreekt in ai/vllm.env"; fi
rechten "$B/ai/vllm.env"

for K in addit nedinsco; do
    D="$B/$K"
    echo "$K:"
    if [ ! -f "$D/backend.env" ]; then
        echo "  nog niet ingericht (geen backend.env)"
        continue
    fi
    API=$(waarde "$D/backend.env" API_KEY)
    lang_genoeg "API_KEY" "$API"
    gelijk "API_KEY (backend) = WIKI_API_KEY (website)" "$API" "$(waarde "$D/web.env" WIKI_API_KEY)"
    gelijk "QDRANT_API_KEY (backend) = sleutel van Qdrant" \
        "$(waarde "$D/backend.env" QDRANT_API_KEY)" "$(waarde "$D/qdrant.env" QDRANT__SERVICE__API_KEY)"
    gelijk "LLM_API_KEY (backend) = sleutel van vLLM" "$(waarde "$D/backend.env" LLM_API_KEY)" "$VLLM"
    gelijk "KLANT in backend.env = WIKI_CLIENT in web.env" \
        "$(waarde "$D/backend.env" KLANT)" "$(waarde "$D/web.env" WIKI_CLIENT)"
    DBURL=$(waarde "$D/backend.env" DATABASE_URL)
    PW=$(printf '%s' "$DBURL" | sed -n 's#^postgres[a-z]*://[^:]*:\([^@]*\)@.*#\1#p')
    gelijk "wachtwoord in DATABASE_URL = secrets/pg_backend_app.txt" "$PW" "$(geheim "$D/secrets/pg_backend_app.txt")"
    gelijk "DB_PASS (website) = secrets/pg_web_app.txt" "$(waarde "$D/web.env" DB_PASS)" "$(geheim "$D/secrets/pg_web_app.txt")"
    for f in backend.env web.env qdrant.env; do rechten "$D/$f"; done
    OPEN=$(grep -l '^[^#]*<' "$D/backend.env" "$D/web.env" "$D/qdrant.env" "$D/.env" 2>/dev/null | xargs -r -n1 basename | tr '\n' ' ')
    if [ -n "$OPEN" ]; then slecht "nog een plekhouder (<...>) in: $OPEN"; else goed "geen plekhouders meer"; fi
done

# Elke klant heeft eigen sleutels
if [ -f "$B/addit/backend.env" ] && [ -f "$B/nedinsco/backend.env" ]; then
    echo "Scheiding:"
    for N in API_KEY QDRANT_API_KEY; do
        if [ "$(waarde "$B/addit/backend.env" $N)" = "$(waarde "$B/nedinsco/backend.env" $N)" ]; then
            slecht "$N is bij Addit en Nedinsco hetzelfde (moet verschillen)"
        else
            goed "$N verschilt per klant"
        fi
    done
fi

if [ "$fout" = 0 ]; then echo "Alles in orde."; else echo "Er zijn fouten gevonden (zie [FOUT] hierboven)."; fi
exit "$fout"
