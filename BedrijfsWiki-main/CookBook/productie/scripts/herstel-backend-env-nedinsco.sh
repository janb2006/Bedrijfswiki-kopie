#!/usr/bin/env bash
# Oplossing uit hoofdstuk 6: controleer-sleutels.sh gaf bij Nedinsco "[FOUT] KLANT ontbreekt" en een plekhouder,
# omdat op de server nog het oude backend.env.voorbeeld van Nedinsco stond.
# Maakt backend.env.voorbeeld opnieuw uit dat van Addit (alleen klantnaam en hostnamen anders) en vult backend.env opnieuw.
cd /srv/bedrijfswiki/nedinsco
sudo grep -c ADMIN_PASSWORD ../addit/backend.env.voorbeeld   # verwacht: 0
sudo grep '^KLANT=' ../addit/backend.env.voorbeeld           # verwacht: KLANT=addit
sudo sed -e 's/^KLANT=addit$/KLANT=nedinsco/' -e 's/@addit-postgres:/@nedinsco-postgres:/' -e 's#//addit-qdrant:#//nedinsco-qdrant:#' -e 's/netwerk ai-addit:/netwerk ai-nedinsco:/' ../addit/backend.env.voorbeeld | sudo tee backend.env.voorbeeld > /dev/null
sudo cp backend.env.voorbeeld backend.env && sudo chmod 600 backend.env
AK=$(sudo grep '^WIKI_API_KEY=' web.env | cut -d= -f2-)
PG=$(sudo cat secrets/pg_backend_app.txt)
QK=$(sudo grep '^QDRANT__SERVICE__API_KEY=' qdrant.env | cut -d= -f2-)
LK=$(sudo grep '^VLLM_API_KEY=' ../ai/vllm.env | cut -d= -f2-)
sudo sed -i -e "s|^API_KEY=.*|API_KEY=$AK|" -e "s|<wachtwoord>|$PG|" -e "s|^QDRANT_API_KEY=.*|QDRANT_API_KEY=$QK|" -e "s|^LLM_API_KEY=.*|LLM_API_KEY=$LK|" backend.env
unset AK PG QK LK
# Controle: toont KLANT en de hostnamen, met het wachtwoord vervangen door ***
sudo grep -E '^(KLANT|DATABASE_URL|QDRANT_URL)=' backend.env | sed 's#://backend_app:[^@]*@#://backend_app:***@#'
sudo bash ~/BedrijfsWiki-installatie/beheer/controleer-sleutels.sh
