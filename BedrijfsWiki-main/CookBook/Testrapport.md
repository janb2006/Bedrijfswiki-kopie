# Testrapport – BedrijfsWiki met AI-chatbot

| | |
|---|---|
| Project | Bedrijfswiki met AI-chatbot (zie [FIB.md](FIB.md)) |
| Auteur | Yehor Kasimov |
| Versie | 1.0 |
| Datum | 9 december 2026 |
| Omgevingen | Productie op ai-pc (172.16.60.10, VLAN 60) en pentest op de Jetson (172.16.70.10, VLAN 70) |

In dit rapport staat per test wat ik heb getest, welke eis uit de [FIB](FIB.md) het aantoont, wat ik verwachtte, wat eruit kwam en waar het bewijs staat. Het bewijs is een screenshot of een tekstbestand in deze repository. Bij elke test staat ook de stap in de cookbook waar de test is uitgevoerd: P = [cookbook productie](productie/Cookbook.md), J = [cookbook pentest](pentest-jetson/Cookbook.md).

**Status:** Geslaagd = uitgevoerd en het resultaat klopt met de verwachting. Gedeeltelijk = een deel is aangetoond. Niet uitgevoerd = de test staat klaar maar is nog niet gedaan. Er zijn geen mislukte tests; problemen die ik tijdens het bouwen tegenkwam, staan in hoofdstuk 6 van beide cookbooks.

## Samenvatting

| Status | Aantal |
|---|---|
| Geslaagd | 19 |
| Gedeeltelijk | 3 |
| Niet uitgevoerd | 6 |
| Totaal | 28 |

---

## 1. Server en beheer (productie)

| Nr | Test | Eis (FIB) | Hoe | Verwacht | Resultaat | Status | Bewijs |
|---|---|---|---|---|---|---|---|
| T01 | RAID 1 en versleuteling | Data-encryptie; beschikbaarheid | `lsblk -o NAME,SIZE,TYPE,FSTYPE,MOUNTPOINTS` (P stap 10) | md0 en md1 op beide schijven, md0 is `crypto_LUKS`, vg0-root op / | Zoals verwacht, op nvme0n1 en nvme1n1 | Geslaagd | [15-raid-lsblk](productie/screenshots/15-raid-lsblk.png) |
| T02 | RAID-herstel na het loskoppelen van een schijf | Beschikbaarheid | Eén schijf eruit, starten, terugplaatsen, `mdadm --add` (P stap 16) | Met één schijf `[U_]`, daarna weer `[UU]` | Na het herstel staan beide schijven weer in md0 en md1. De uitvoer van `/proc/mdstat` tijdens de test is niet vastgelegd | Gedeeltelijk | [21-raid-test](productie/screenshots/21-raid-test.png) |
| T03 | SSH alleen met een sleutel | Beveiligde inlog op de beheeromgeving | `ssh -o PubkeyAuthentication=no jan@172.16.60.10` (P stap 12) | Geweigerd | `Permission denied (publickey)` | Geslaagd | [17-ssh-sleutel](productie/screenshots/17-ssh-sleutel.png) |
| T04 | Firewall op de server | Strenge rechten | `sudo ufw status verbose` (P stap 13) | Inkomend deny, alleen 22/tcp vanaf de beheer-pc's | `deny (incoming)`, 22/tcp vanaf 172.16.10.50 en 172.16.10.53 | Geslaagd | [18-ufw-status](productie/screenshots/18-ufw-status.png) |
| T05 | Automatische beveiligingsupdates | Beveiliging | `systemctl status unattended-upgrades` (P stap 14) | active (running) | active (running), enabled | Geslaagd | [19-unattended-upgrades](productie/screenshots/19-unattended-upgrades.png) |
| T06 | GPU op de server en in containers | Snelle omgeving | `nvidia-smi` en `docker run --runtime=nvidia --gpus all ubuntu nvidia-smi` (P stap 17 en 19) | RTX PRO 4500 met ongeveer 32 GB, in beide gevallen | Driver 595.99.02, CUDA 13.2, 32623 MiB, ook in de container | Geslaagd | [22-nvidia-smi](productie/screenshots/22-nvidia-smi.png), [24-container-toolkit](productie/screenshots/24-container-toolkit.png) |
| T07 | Docker werkt | | `systemctl status docker` en `docker run hello-world` (P stap 18) | active (running), "Hello from Docker!" | Zoals verwacht | Geslaagd | [23-docker-hello](productie/screenshots/23-docker-hello.png) |
| T08 | Beheeromgeving Portainer alleen lokaal | Beveiligde beheeromgeving | Portainer openen via een SSH-tunnel op `https://localhost:9443` (P stap 23); poort in [portainer/compose.yaml](productie/configs/BedrijfsWiki-installatie/portainer/compose.yaml) | Alleen bereikbaar op 127.0.0.1:9443 | Portainer opent via de tunnel; de poort is alleen aan 127.0.0.1 gekoppeld | Geslaagd | [28-portainer](productie/screenshots/28-portainer.png) |

## 2. Netwerk en HTTPS (productie)

| Nr | Test | Eis (FIB) | Hoe | Verwacht | Resultaat | Status | Bewijs |
|---|---|---|---|---|---|---|---|
| T09 | HTTPS vanaf de beheer-pc | Versleutelde verbindingen | `Test-NetConnection addit.wiki.internal -Port 443`, voor en na de regel mgmt-ai-HTTPS-ALLOW (P stap 31) | Eerst time-out (regel ontbreekt), daarna `TcpTestSucceeded : True` | Zoals verwacht | Geslaagd | [35-https-timeout](productie/screenshots/35-https-timeout.png), [results/test-netconnection-https.txt](productie/results/test-netconnection-https.txt) |
| T10 | Interne namen | Lokaal domein via lokale DNS (MVP) | A-records in de zone wiki.internal (P stap 31) | addit en nedinsco wijzen naar 172.16.60.10 | Zoals verwacht | Geslaagd | [36-dns-records](productie/screenshots/36-dns-records.png) |
| T11 | AI-dienst zonder internet en zonder open poort | De AI heeft geen internet; niets naar externe API's | Netwerken in [ai/compose.yaml](productie/configs/BedrijfsWiki-installatie/ai/compose.yaml) en `ss -tlnp` op de server (P hoofdstuk 5) | ai-addit en ai-nedinsco zijn `internal: true`; alleen Caddy luistert op het LAN-adres (443) | Zoals verwacht; vllm-chat en vllm-embed hebben geen gepubliceerde poort | Geslaagd | [26-vllm-ps](productie/screenshots/26-vllm-ps.png), [cookbook productie hoofdstuk 5](productie/Cookbook.md#5-analyse-en-bevindingen) |
| T12 | Poortscan van buiten het VLAN | Strenge rechten | `nmap -Pn 172.16.60.10` vanaf een kantoor-pc (P stap 22, handboek 3.7) | Alleen 443 open | | Niet uitgevoerd | Maak `productie/screenshots/27-vllm-test.png` met de uitvoer |

## 3. Klantomgevingen en scheiding (productie)

| Nr | Test | Eis (FIB) | Hoe | Verwacht | Resultaat | Status | Bewijs |
|---|---|---|---|---|---|---|---|
| T13 | Tabellen en eigenaar in PostgreSQL | Strenge rechten | `\dt inhoud.*` en `\dt beheer.*` (P stap 29 en 32) | 4 tabellen in inhoud, 14 in beheer, eigenaar wiki_owner | Zoals verwacht, bij Addit en bij Nedinsco | Geslaagd | [33-postgres-tabellen](productie/screenshots/33-postgres-tabellen.png), [results/tabellen-addit.txt](productie/results/tabellen-addit.txt) |
| T14 | Backend-controle: database, zoekindex, embeddings en chatmodel | Wiki met AI-chatbot | `docker compose exec backend python -m wiki.beheer controle` (P stap 30) | Vijf keer [OK] | Vijf keer [OK]: instellingen, database, zoekindex wiki_addit, embeddings bge-m3 (1024), chatmodel mistral-small antwoordt | Geslaagd | [34-addit-controle](productie/screenshots/34-addit-controle.png), [results/controle-addit.txt](productie/results/controle-addit.txt) |
| T15 | Sleutels per klant | Strikte scheiding | `controleer-sleutels.sh` (P stap 26 en 32) | "Alles in orde", sleutels verschillen per klant | Alle controles [OK], ook "API_KEY verschilt per klant" en "QDRANT_API_KEY verschilt per klant". Eerst een fout bij Nedinsco, opgelost | Geslaagd | [38-nedinsco-controle](productie/screenshots/38-nedinsco-controle.png), [results/controleer-sleutels-addit.txt](productie/results/controleer-sleutels-addit.txt), [results/controleer-sleutels-nedinsco-fout.txt](productie/results/controleer-sleutels-nedinsco-fout.txt) |
| T16 | Netwerkscheiding Addit en Nedinsco | Strikte scheiding | Vanuit de netwerken van Addit nedinsco-postgres en nedinsco-web proberen te bereiken (P stap 33) | Naam onbekend of geen verbinding | `bad address` voor beide | Gedeeltelijk | [39-scheiding](productie/screenshots/39-scheiding.png). De richting Nedinsco naar Addit is nog niet vastgelegd |
| T17 | Eerste beheerder en registratie dicht | Beveiligde inlog | Registreren met `REGISTRATION_ENABLED=1`, daarna weer op 0 (P stap 34) | Beheerder aangemaakt; register.php laat daarna niemand meer toe | Beheerders van Addit en Nedinsco geregistreerd | Geslaagd | [40-registratie-addit](productie/screenshots/40-registratie-addit.png), [40-registratie-nedinsco](productie/screenshots/40-registratie-nedinsco.png) |

## 4. Pentestomgeving (Jetson)

| Nr | Test | Eis (FIB) | Hoe | Verwacht | Resultaat | Status | Bewijs |
|---|---|---|---|---|---|---|---|
| T18 | Scheiding VLAN 70 | Testgegevens nooit in productie | Scheidingstest vanaf de beheer-pc, de Jetson en ai-pc (J stap 7) | Beheer-pc naar Jetson SSH open; Jetson naar andere VLAN's dicht; ai-pc naar Jetson dicht | Zoals verwacht | Geslaagd | [12](pentest-jetson/screenshots/12-scheiding-beheerpc.png), [13](pentest-jetson/screenshots/13-scheiding-jetson.png), [14](pentest-jetson/screenshots/14-scheiding-aipc.png), [results/scheidingstest.txt](pentest-jetson/results/scheidingstest.txt) |
| T19 | Jetson na de herstart | Beveiliging | Diensten, ufw en poorten na de herstart (J stap 16) | Wi-Fi, avahi en grafische omgeving uit; alleen sshd op 22 | Zoals verwacht | Geslaagd | [24-controle-na-herstart](pentest-jetson/screenshots/24-controle-na-herstart.png), [results/luisterende-poorten.txt](pentest-jetson/results/luisterende-poorten.txt) |
| T20 | Integriteit van de pakketten | Beveiliging | SHA-256 op de beheer-pc en op de Jetson vergelijken (J stap 17 en 19) | Gelijke controlegetallen | Gelijk | Geslaagd | [25](pentest-jetson/screenshots/25-pakketten-beheerpc.png), [27](pentest-jetson/screenshots/27-controlegetallen-uitpakken.png), [results/sha256-pakketten.txt](pentest-jetson/results/sha256-pakketten.txt) |
| T21 | Images voor arm64 | | `docker image ls` en `docker image inspect` (J stap 21) | Twee images 2026.12.1, architectuur arm64 | Zoals verwacht | Geslaagd | [29-images-arm64](pentest-jetson/screenshots/29-images-arm64.png), [results/images-arm64.txt](pentest-jetson/results/images-arm64.txt) |
| T22 | AI-dienst Ollama bereikbaar via het interne netwerk | Wiki met AI-chatbot | `ollama list` en `/v1/models` via het netwerk ai-addit (J stap 23) | bge-m3 en llama3.2:3b | Beide modellen zichtbaar, ook via de OpenAI-API | Geslaagd | [32-ollama-list](pentest-jetson/screenshots/32-ollama-list.png) |

## 5. Functionele tests van de wiki en de AI (nog uit te voeren)

Deze tests tonen de belangrijkste eisen uit de Definition of Done aan. Ze zijn nog niet uitgevoerd of nog niet vastgelegd. Bij elke test staat welke screenshot erbij hoort, met de bestandsnaam die ik in de map `productie/screenshots/` ga gebruiken.

| Nr | Test | Eis (FIB) | Hoe | Verwacht | Status | Screenshot |
|---|---|---|---|---|---|---|
| T23 | RAG-testplan: 42 vragen over een testdocument | Testvraag correct beantwoord; "ik weet het niet" buiten de context | Het testdocument uploaden en goedkeuren, daarna de 42 vragen uit het RAG-testplan stellen (zie hieronder) | Minstens 80% goed; bij de negatieve vragen (N1 tot en met N4) zegt de bot dat het niet in de wiki staat | Niet uitgevoerd | `50-rag-goed.png` (een goed antwoord), `51-rag-weet-niet.png` (een negatieve vraag) |
| T24 | Bronvermelding | Bron bij elk antwoord | Een vraag stellen en op de bron klikken | Onder het antwoord staat de bron als link; de link opent de juiste pagina | Niet uitgevoerd | `52-bronvermelding.png` |
| T25 | Rechten: Lezer kan niet publiceren, Controleur wel | Eindgebruiker kan niet publiceren, kenniseigenaar wel | Inloggen als testgebruiker met de rol Lezer en een pagina proberen te maken; daarna als Auteur indienen en als Controleur goedkeuren | De Lezer krijgt "geen rechten"; na goedkeuring staat de pagina in de wiki | Niet uitgevoerd | `53-lezer-geen-rechten.png`, `54-goedkeuren.png` |
| T26 | Vertrouwelijk document niet zichtbaar, ook niet via de chat | Rollen worden gerespecteerd; AI antwoordt niet uit niet-goedgekeurde of afgeschermde inhoud | Een document alleen voor één afdeling maken; als gebruiker buiten die afdeling zoeken en een vraag stellen over de inhoud | Het document is niet te vinden en de AI geeft geen antwoord uit dat document | Niet uitgevoerd | `55-vertrouwelijk-chat.png` |
| T27 | 2FA bij het inloggen | MFA werkt | Uitloggen en opnieuw inloggen als beheerder | Na het wachtwoord vraagt de wiki om de code uit de authenticator-app | Gedeeltelijk: 2FA is aangezet (P stap 34), de screenshot ontbreekt | `40-2fa.png` (staat al in de cookbook) |
| T28 | Herstarttest | Koppeling werkt na een herstart | `sudo reboot`; daarna zonder wachtwoord laten opstarten (TPM) en `docker compose ps` en de backend-controle uitvoeren (handboek 5.15) | De server ontgrendelt zelf; alle containers draaien weer; vijf keer [OK] | Niet uitgevoerd | `56-na-herstart.png` |

Nog twee tests uit het ontwerp die bij fase 6 en 7 horen, en daarom niet in de telling staan:
- **Logboek:** een pagina wijzigen en controleren dat Beheer - Logboek wie, wat en wanneer toont (eis "logging van wijzigingen"). Screenshot `57-logboek.png`.
- **Back-up en hersteltest:** een back-up maken en terugzetten op de Jetson (eis "back-up van de database"). Hoort bij fase 6, die is uitgesteld.

### RAG-testplan

Het volledige testplan met de 42 vragen en de verwachte antwoorden staat in het Word-document "RAG-testplan: Kepser handboek" (8 december 2026). Het testdocument en de vragen staan niet in Git, omdat het testdocument niet van ons is. De scores komen hier:

| Categorie | Aantal | Goed | Deels | Fout | Score |
|---|---|---|---|---|---|
| F – Feitvragen | 8 | | | | |
| T – Tabelvragen | 8 | | | | |
| R – Regels en formules | 6 | | | | |
| B – Rekenvragen | 5 | | | | |
| C – Combinatievragen | 4 | | | | |
| V – Verwarringsvragen | 3 | | | | |
| N – Negatieve vragen (hallucinatietest) | 4 | | | | |
| X – Robuustheid (informeel, Engels, typfouten) | 4 | | | | |
| **Totaal** | **42** | | | | |

Score per categorie = (Goed + 0,5 × Deels) / aantal × 100%. Ik stel elke vraag in een nieuwe chat en noteer welke bron de bot noemde.

## 6. Conclusie

De infrastructuur is getest en werkt zoals ontworpen: versleutelde opslag met RAID, SSH alleen met sleutels, een firewall op de server en op de FortiGate, HTTPS met een eigen CA, gescheiden klantomgevingen en een AI-dienst zonder internet. De backend-controle laat zien dat database, zoekindex, embeddings en chatmodel werken.

Wat nog ontbreekt, zijn de functionele tests van de wiki zelf (T23 tot en met T28): de kwaliteit van de antwoorden, de bronvermelding, de rechten, 2FA en de herstarttest. Die tests bewijzen de belangrijkste punten uit de Definition of Done en voer ik als eerste uit. De back-up (fase 6) is het grootste risico dat nog openstaat.
