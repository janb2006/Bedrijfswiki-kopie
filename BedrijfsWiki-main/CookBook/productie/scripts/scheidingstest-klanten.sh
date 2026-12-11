#!/usr/bin/env bash
# Stap 33 (installatiehandboek 5.8): de backend van de ene klant mag de database van de andere niet bereiken.
# Beide opdrachten moeten een fout geven (naam onbekend of geen verbinding).
sudo docker exec addit-backend python3 -c "import socket; socket.create_connection(('nedinsco-postgres', 5432), 3)"
sudo docker exec nedinsco-backend python3 -c "import socket; socket.create_connection(('addit-postgres', 5432), 3)"
