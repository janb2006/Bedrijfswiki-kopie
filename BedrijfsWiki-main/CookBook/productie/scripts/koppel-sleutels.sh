#!/usr/bin/env bash
# Stap 26 (installatiehandboek 5.2): instellingenbestanden van een klant vullen zonder iets over te typen.
# Maakt nieuwe sleutels voor Qdrant en de backend, en haalt de databasewachtwoorden en de vLLM-sleutel
# uit de bestanden waar ze al staan. Er komt geen sleutel op het scherm.
# Gebruikt voor Addit. Voor Nedinsco: vervang addit door nedinsco in de cd-regel.
# Draait Qdrant al met een ingevulde qdrant.env? Laat dan qdrant weg uit de for-regel en sla de twee regels voor qdrant.env over.
cd /srv/bedrijfswiki/addit
for f in qdrant backend web; do sudo cp $f.env.voorbeeld $f.env; sudo chmod 600 $f.env; done
sudo sed -i "s|^QDRANT__SERVICE__API_KEY=.*|QDRANT__SERVICE__API_KEY=$(openssl rand -hex 32)|" qdrant.env
sudo sed -i "s|^QDRANT__SERVICE__READ_ONLY_API_KEY=.*|QDRANT__SERVICE__READ_ONLY_API_KEY=$(openssl rand -hex 32)|" qdrant.env
AK=$(openssl rand -hex 32)
PG=$(sudo cat secrets/pg_backend_app.txt)
WP=$(sudo cat secrets/pg_web_app.txt)
QK=$(sudo grep '^QDRANT__SERVICE__API_KEY=' qdrant.env | cut -d= -f2-)
LK=$(sudo grep '^VLLM_API_KEY=' ../ai/vllm.env | cut -d= -f2-)
sudo sed -i -e "s|^API_KEY=.*|API_KEY=$AK|" -e "s|<wachtwoord>|$PG|" -e "s|^QDRANT_API_KEY=.*|QDRANT_API_KEY=$QK|" -e "s|^LLM_API_KEY=.*|LLM_API_KEY=$LK|" backend.env
sudo sed -i -e "s|^WIKI_API_KEY=.*|WIKI_API_KEY=$AK|" -e "s|^DB_PASS=.*|DB_PASS=$WP|" web.env
unset AK PG WP QK LK
# Nog geen mailserver: e-mail alleen bewaren
sudo sed -i -e 's/^MAIL_TRANSPORT=.*/MAIL_TRANSPORT=log/' -e 's/^\(MAIL_FROM\|SMTP_HOST\|SMTP_USER\|SMTP_PASS\)=.*/\1=/' web.env
# Controle: de grep geeft niets terug, het script eindigt met "Alles in orde."
sudo grep -n '^[^#]*<' qdrant.env backend.env web.env
sudo bash ~/BedrijfsWiki-installatie/beheer/controleer-sleutels.sh
