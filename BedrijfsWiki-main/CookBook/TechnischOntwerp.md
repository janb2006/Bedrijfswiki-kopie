# Technisch ontwerp – BedrijfsWiki met AI-chatbot

| | |
|---|---|
| Project | Bedrijfswiki met AI-chatbot voor Addit en Nedinsco (zie [FIB.md](FIB.md)) |
| Auteur | Yehor Kasimov (fase 2 van de server: Jan Brouwers) |
| Versie | 1.0 |
| Datum | 9 december 2026 |
| Gebaseerd op | Platformkeuzes BedrijfsWiki versie 1 (18 november 2026), het installatiehandboek, de [cookbook productie](productie/Cookbook.md) en de [cookbook pentest](pentest-jetson/Cookbook.md) |
| Geheimen | Staan niet in dit document. Alle wachtwoorden, sleutels en tokens staan in KeePassXC. |

Dit ontwerp beschrijft hoe de omgeving in elkaar zit en waarom we voor deze opzet hebben gekozen. Hoe we het gebouwd hebben, staat stap voor stap in de cookbooks. Hoe we het getest hebben, staat in het [testrapport](Testrapport.md).

## Inhoud

1. [Uitgangspunten](#1-uitgangspunten)
2. [Overzicht van de oplossing](#2-overzicht-van-de-oplossing)
3. [Hardware](#3-hardware)
4. [Netwerkontwerp](#4-netwerkontwerp)
5. [Ontwerp van de server ai-pc](#5-ontwerp-van-de-server-ai-pc)
6. [Containerontwerp](#6-containerontwerp)
7. [Data, rechten en scheiding van de klanten](#7-data-rechten-en-scheiding-van-de-klanten)
8. [AI en zoeken (RAG)](#8-ai-en-zoeken-rag)
9. [Architectuurkeuzes met onderbouwing](#9-architectuurkeuzes-met-onderbouwing)
10. [Beveiligingsmaatregelen per laag](#10-beveiligingsmaatregelen-per-laag)
11. [Pentestomgeving op de Jetson](#11-pentestomgeving-op-de-jetson)
12. [Back-up en monitoring](#12-back-up-en-monitoring)
13. [Afwijkingen van het oorspronkelijke ontwerp](#13-afwijkingen-van-het-oorspronkelijke-ontwerp)
14. [Testplan](#14-testplan)
15. [Bronnen](#15-bronnen)

---

## 1. Uitgangspunten

De eisen komen uit de [FIB](FIB.md) en uit de vragenlijst die het team voor de platformkeuzes heeft ingevuld.

| Uitgangspunt | Gevolg voor het ontwerp |
|---|---|
| De wiki is alleen intern bereikbaar | Geen regel van internet naar de server; namen onder `.internal` |
| Addit en Nedinsco zijn strikt gescheiden | Per klant een eigen website, backend, PostgreSQL, Qdrant, opslag, sleutels en netwerken |
| De documenten bevatten gevoelige informatie | Versleutelde schijven, HTTPS, rechten per rol en per document, geen internet voor de AI |
| Het chatmodel moet Europees zijn; het embeddingmodel open source en gratis | Mistral Small 3.2 (Frans, Apache 2.0) en BGE-M3 (MIT) |
| Nederlands en Engels | Meertalig embeddingmodel; Engelse vragen worden eerst naar het Nederlands vertaald |
| PDF's met tekst en afbeeldingen | De tekst wordt per pagina geïndexeerd; Docling met afbeeldingsbeschrijving is ontworpen maar nog niet gebouwd |
| Meerdere gebruikers tegelijk | vLLM als modelserver |
| Het team beheert de firewall en de switches zelf | Eigen VLAN voor de server (60) en voor de pentestomgeving (70) |
| Twee beheerders | Persoonlijke accounts, SSH alleen met sleutels |
| We beginnen schoon | Geen gegevens van de oude omgeving overgezet; alle oude wachtwoorden vervangen |
| Back-ups naar de NAS | Versleutelde back-up met restic (ontworpen, nog niet in gebruik) |
| De Jetson wordt testomgeving | Dezelfde code op ARM, met Ollama in plaats van vLLM |

## 2. Overzicht van de oplossing

Eén krachtige server (ai-pc) draait de AI, de backends en de websites. Medewerkers openen de wiki via HTTPS. Caddy stuurt het verkeer door naar de website van de juiste klant. De website praat met de eigen backend, en alleen de backend praat met de AI-dienst.

```
 Medewerkers (VLAN 30)                     Beheer-pc (VLAN 10)
         |  HTTPS 443                          |  SSH 22, HTTPS 443
         +-------------------+-----------------+
                             |
                   FortiGate 60F (Forti01)
                             |  VLAN 60
 +-----------------------------------------------------------------------+
 | ai-pc 172.16.60.10   Ubuntu Server 26.04, RAID 1 + LUKS (TPM), ufw    |
 |                                                                       |
 |  caddy :443 (eigen CA)  addit.wiki.internal | nedinsco.wiki.internal  |
 |        |                                       |                      |
 |  [addit-proxy]                           [nedinsco-proxy]             |
 |  addit-web (PHP)                         nedinsco-web (PHP)           |
 |  [addit-intern, geen internet]           [nedinsco-intern]            |
 |  addit-backend (FastAPI)                 nedinsco-backend             |
 |  addit-postgres   addit-qdrant           nedinsco-postgres  -qdrant   |
 |        |  [ai-addit, geen internet]            |  [ai-nedinsco]       |
 |        +------ vllm-chat (Mistral)  vllm-embed (BGE-M3) ------+       |
 |                         RTX PRO 4500, 32 GB                           |
 |                                                                       |
 |  portainer 127.0.0.1:9443 (alleen via een SSH-tunnel)                 |
 +-----------------------------------------------------------------------+
```

Een uitgebreider netwerkschema met de switchpoorten staat in de [cookbook productie, hoofdstuk 2](productie/Cookbook.md#2-introductie). Het eerste ontwerp uit de FIB (met Ollama) staat in [FIB.md, hoofdstuk 13](FIB.md#13-van-probleem-naar-oplossing-en-de-rag-stack).

## 3. Hardware

| Onderdeel | ai-pc (productie) | Jetson (pentest en reserve) |
|---|---|---|
| Model | Zelfbouw-pc | NVIDIA Jetson Orin Nano Developer Kit Super |
| Processor | AMD Ryzen 9 9950X3D, 16 kernen | ARM (aarch64) |
| Geheugen | 64 GB DDR5-6400 | 8 GB, gedeeld met de GPU (7,3 GiB bruikbaar) |
| Videokaart | NVIDIA RTX PRO 4500 Blackwell, 32 GB | Ingebouwde GPU |
| Opslag | 2× WD Black SN8100 NVMe (1,8 TB), RAID 1 | SD-kaart 57 GB |
| Moederbord | Gigabyte X870 AORUS ELITE WIFI7 | |
| Netwerkkaart | Realtek RTL8125D | enP8p1s0 |
| Voeding en koeling | 1200 W Gold, 360 mm AIO | |
| Besturingssysteem | Ubuntu Server 26.04 LTS | Ubuntu 24.04.4 LTS (JetPack 7, L4T R39.2.1) |

## 4. Netwerkontwerp

### 4.1 VLAN's en IP-adressen

| VLAN | Naam (interface op de FortiGate) | Netwerk | Gateway | Belangrijke adressen |
|---|---|---|---|---|
| 10 | MGMT (mgmt.10) | 172.16.10.0/24 | 172.16.10.1 | Beheer-pc's 172.16.10.50 en 172.16.10.53, DNS-server 172.16.10.10 |
| 20 | SERVERS (servers.20) | 172.16.20.0/24 | 172.16.20.1 | monitoring01 (Wazuh) 172.16.20.16 |
| 30 | USERS (users.30) | 172.16.30.0/24 | 172.16.30.1 | Kantoor-pc's |
| 40 | GUESTS (guests.40) | 172.16.40.0/24 | 172.16.40.1 | |
| 50 | AP-MGMT (ap-mgmt.50) | 172.16.50.0/24 | 172.16.50.1 | |
| 60 | AI-SERVER (ai-server.60) | 172.16.60.0/24 | 172.16.60.1 | ai-pc 172.16.60.10 |
| 70 | PENTEST (pentest.70) | 172.16.70.0/24 | 172.16.70.1 | Jetson 172.16.70.10 |
| 99 | Native VLAN op de trunks | | | Geen apparaten |

VLAN 60 en 70 zijn voor dit project nieuw. De andere VLAN's bestonden al.

### 4.2 Switches

| Switch | Poort | Functie | VLAN's |
|---|---|---|---|
| SW02 (bureau) | Gi1/0/1 | Trunk naar SW01 Gi1/0/13 | 10, 20, 30, 40, 50, 60, 70, 99 (native 99) |
| SW02 | Gi1/0/25 | Access, ai-pc | 60, met portfast en BPDU guard |
| SW02 | Gi1/0/23 | Access, Jetson | 70 |
| SW01 (core) | Gi1/0/13 | Trunk naar SW02 | 10 tot en met 70, 99 |
| SW01 | Gi1/0/33 | Trunk naar de FortiGate (internal1) | 60 en 70 toegevoegd |

Beide switches staan op `vtp mode transparent`, zodat de ene switch de VLAN's van de andere niet kan overschrijven. De volledige configuratie staat in [configs/switches/](productie/configs/switches/).

### 4.3 Firewallpolicies op de FortiGate

Productie (VLAN 60):

| Naam | Van – Naar | Source – Destination | Dienst | Actie | NAT |
|---|---|---|---|---|---|
| users-ai-HTTPS-ALLOW | users.30 – ai-server.60 | all – ai-server | HTTPS | ACCEPT | uit |
| mgmt-ai-SSH-ALLOW | mgmt.10 – ai-server.60 | all – ai-server | SSH | ACCEPT | uit |
| mgmt-ai-HTTPS-ALLOW | mgmt.10 – ai-server.60 | beheer-pc – ai-server | HTTPS | ACCEPT | uit |
| ai-mgmt-DNS-ALLOW | ai-server.60 – mgmt.10 | ai-server – all (verbeterpunt: alleen 172.16.10.10) | DNS | ACCEPT | uit |
| ai-wan-ALLOW | ai-server.60 – wan1 | ai-server – all | HTTP, HTTPS, DNS, NTP, SMTP-587 (en Tailscale, die sinds 2 december niet meer nodig is) | ACCEPT | aan |

Pentest (VLAN 70):

| Naam | Van – Naar | Source – Destination | Dienst | Actie | Log |
|---|---|---|---|---|---|
| mgmt-pentest-ALLOW | mgmt.10 – pentest.70 | all – jetson-pentest | SSH, HTTPS | ACCEPT | All Sessions |
| pentest-wan-ALLOW | pentest.70 – wan1 | jetson-pentest – all | DNS, NTP (HTTP en HTTPS alleen tijdelijk voor downloads) | ACCEPT | All Sessions |
| pentest-intern-DENY | pentest.70 – mgmt.10, servers.20, users.30, guests.40, ap-mgmt.50, ai-server.60 | all – all | ALL | DENY | Log Violation Traffic |

Er is geen regel van wan1 naar VLAN 60 of 70: van internet is niets bereikbaar. Alles wat niet expliciet mag, valt onder Implicit Deny. Verbeterpunten (source `all` bij SSH, logging van Implicit Deny) staan in de [cookbook productie, hoofdstuk 8](productie/Cookbook.md#8-securityadvies).

### 4.4 Firewall op de server (ufw)

Standaard: inkomend `deny`, uitgaand `allow`, routed `deny`. Alleen SSH (22/tcp) vanaf de twee beheer-pc's mag binnen. Poort 443 publiceert Docker voor Caddy; daarom publiceert geen enkele andere container een poort op het LAN-adres (Docker omzeilt ufw bij gepubliceerde poorten).

### 4.5 DNS en HTTPS

| Onderdeel | Ontwerp |
|---|---|
| Namen | `addit.wiki.internal` en `nedinsco.wiki.internal`, A-records naar 172.16.60.10 in de zone `wiki.internal` op de interne DNS-server |
| Waarom .internal | ICANN heeft .internal in 2024 gereserveerd voor interne netwerken; de naam kan nooit botsen met een echt domein |
| Certificaten | Caddy met `tls internal`: een eigen CA, zonder internet. Het rootcertificaat komt op de pc's van de medewerkers |
| Luisterende poorten | Caddy op 172.16.60.10:443; 127.0.0.1:8081 en 8082 alleen lokaal; Portainer op 127.0.0.1:9443 |

## 5. Ontwerp van de server ai-pc

| Onderdeel | Ontwerp |
|---|---|
| Schijven | Software-RAID 1 (mdadm): md1 voor /boot, md0 voor de rest. Op beide schijven een EFI-partitie, zodat de server ook met één schijf start |
| Versleuteling | LUKS op md0, daarin LVM (vg0-root). De TPM ontgrendelt de schijf met Clevis (PCR 7); daarnaast een reservewachtwoord in KeePassXC |
| BIOS | Beheerderswachtwoord, Secure Boot aan, alleen opstarten van de interne schijf |
| GPU-driver | NVIDIA 595 met open kernelmodules via ubuntu-drivers (ondertekend, dus Secure Boot blijft aan) |
| Accounts | Persoonlijke accounts `yehor` en `jan`; inloggen met een wachtwoord en als root staat uit |
| Updates | unattended-upgrades voor beveiligingsupdates; herstarten na een kernelupdate op een vast moment |
| Mappen | Alles in `/srv/bedrijfswiki/` met per onderdeel een map: ai, proxy, addit, nedinsco, portainer, backup, beheer |
| Geheimen | In `secrets/` (map 700) of in `*.env` met rechten 600, alleen leesbaar voor root. Nooit in Git |

## 6. Containerontwerp

Elk onderdeel is een eigen Docker Compose-project. De compose-bestanden staan in [configs/BedrijfsWiki-installatie/](productie/configs/BedrijfsWiki-installatie/).

| Project | Container | Image (vaste versie) | Netwerken | Gepubliceerde poort |
|---|---|---|---|---|
| ai | vllm-chat | vllm/vllm-openai:v0.34.0 | ai-addit, ai-nedinsco | geen |
| ai | vllm-embed | vllm/vllm-openai:v0.34.0 | ai-addit, ai-nedinsco | geen |
| proxy | caddy | caddy:2.11.9 | addit-proxy, nedinsco-proxy | 172.16.60.10:443 |
| addit (en nedinsco) | `<klant>`-web | bedrijfswiki-web:2026.12.1 (PHP 8.4, Apache) | `<klant>`-intern, `<klant>`-proxy | geen |
| addit (en nedinsco) | `<klant>`-backend | bedrijfswiki-backend:2026.12.1 (Python 3.13, FastAPI) | `<klant>`-intern, ai-`<klant>` | geen |
| addit (en nedinsco) | `<klant>`-postgres | postgres:18.7 | `<klant>`-intern | geen |
| addit (en nedinsco) | `<klant>`-qdrant | qdrant/qdrant:v1.20.2 | `<klant>`-intern | geen |
| portainer | portainer | portainer/portainer-ce:2.45.4 | standaard | 127.0.0.1:9443 |

Afspraken die voor alle containers gelden:
- vaste versies, nooit `latest`, zodat een herstart geen onverwachte update geeft;
- `restart: unless-stopped` en health checks voor PostgreSQL, backend en website;
- de netwerken `<klant>`-intern en ai-`<klant>` zijn `internal: true`: geen internet;
- wachtwoorden van PostgreSQL komen als Docker secrets binnen, niet als omgevingsvariabele in Git;
- geen `--privileged`. Alleen Portainer krijgt de Docker-socket, en daarom is Portainer alleen lokaal bereikbaar.

## 7. Data, rechten en scheiding van de klanten

**Databases per klant**

| Onderdeel | Inhoud |
|---|---|
| PostgreSQL, schema `inhoud` | Pagina's, gebruikers en instellingen van de backend (4 tabellen) |
| PostgreSQL, schema `beheer` | Rechten, rollen, afdelingen, documenten, controles (reviews), uitnodigingen en het logboek `audit_log` (14 tabellen) |
| Qdrant | De zoekindex `wiki_<klant>`, 1024 dimensies, cosinus |
| Opslag | PDF's en afbeeldingen in de volumes van de backend en de website |

**Rechten in drie lagen**
1. Per onderdeel een eigen databasegebruiker: `backend_app` alleen voor de inhoud, `web_app` alleen voor rechten en logboek, `backup` alleen lezen. Eigenaar van de tabellen is `wiki_owner`; die gebruiken de apps nooit. Zie [01-rollen-en-schemas.sh](productie/configs/BedrijfsWiki-installatie/addit/initdb/01-rollen-en-schemas.sh).
2. In de website: rollen Lezer, Auteur, Controleur en Beheerder, en per document zichtbaarheid voor iedereen, een afdeling of bepaalde gebruikers. Nieuwe gebruikers krijgen de rol Lezer. Nieuwe inhoud wordt pas gepubliceerd en voor de AI geïndexeerd als een controleur akkoord geeft. Het volledige ontwerp staat in [docs/governance.md](../docs/governance.md).
3. Qdrant kent geen rechten per document. De backend filtert de zoekresultaten daarom op de documenten die de gebruiker mag zien, en de website geeft geen antwoord uit bronnen waar de gebruiker geen toegang toe heeft. Row-Level Security in PostgreSQL is gepland als extra slot.

**Scheiding van de klanten**
Addit en Nedinsco hebben elk een eigen website, backend, PostgreSQL, Qdrant, opslag, API-sleutels en Docker-netwerken. Alleen vLLM wordt gedeeld; vLLM bewaart niets tussen vragen. De containers delen wel dezelfde kernel: dat is de afweging bij Docker in plaats van virtuele machines (keuze 5).

## 8. AI en zoeken (RAG)

| Stap | Wat er gebeurt | Onderdeel |
|---|---|---|
| 1 | Een document wordt goedgekeurd | Website (workflow) |
| 2 | De tekst van het document wordt per pagina verdeeld (`split_pdf_pages` in de backend). Docling met tabellen en afbeeldingsbeschrijving door Mistral staat in het ontwerp, maar is nog niet gebouwd | Backend |
| 3 | De tekst wordt in stukken verdeeld en omgezet in vectoren | vllm-embed (BGE-M3) |
| 4 | De vectoren gaan in de zoekindex van die klant | Qdrant van die klant |
| 5 | Een gebruiker stelt een vraag; een Engelse vraag wordt eerst vertaald | Backend, vllm-chat |
| 6 | De backend zoekt de best passende stukken en filtert op rechten | Qdrant, PostgreSQL |
| 7 | Mistral schrijft het antwoord op basis van die stukken | vllm-chat |
| 8 | De website toont het antwoord met de bronnen als link; staat het niet in de wiki, dan zegt de AI dat | Website (`api/ai-chat.php`) |

**Verdeling van het videogeheugen (32 GB)**

| Onderdeel | Ongeveer |
|---|---|
| Mistral Small 3.2 in 4-bit (NVFP4) | 15–16 GB |
| BGE-M3 met eigen vLLM-proces | 2–3 GB |
| Werkgeheugen van vLLM | 1–2 GB |
| Ruimte voor gesprekken (KV-cache) | ongeveer 8 GB |
| Reserve | 2–3 GB |

In de configuratie: `--gpu-memory-utilization 0.80` voor vllm-chat en `0.08` voor vllm-embed, en `--max-model-len 32768` voor het chatmodel.

## 9. Architectuurkeuzes met onderbouwing

| # | Onderwerp | Keuze | Onderbouwing | Afgewogen alternatieven |
|---|---|---|---|---|
| 1 | Besturingssysteem | Ubuntu Server 26.04 LTS, zonder grafische omgeving | Jaren beveiligingsupdates; de NVIDIA-driver en CUDA komen ondertekend uit Ubuntu; Docker, vLLM en de Container Toolkit worden op Ubuntu getest | Proxmox (zie 5) |
| 2 | Schijven | RAID 1 (mdadm) met LVM | Gaat één SSD kapot, dan draait de server door. RAID is geen back-up; daarom ook keuze 17 | |
| 3 | Versleuteling | LUKS met TPM-ontgrendeling (Clevis, PCR 7) en een reservewachtwoord | Een SSD die het gebouw verlaat is onleesbaar, en de server komt na een stroomstoring vanzelf op. PCR 7 verandert niet bij kernel- of driverupdates | Wachtwoord bij elke start (niemand aanwezig na een storing), Tang (afhankelijk van een tweede machine) |
| 4 | Videokaartdriver | NVIDIA 595, open kernelmodules, via ubuntu-drivers | Blackwell werkt alleen met de open modules; ondertekend, dus Secure Boot blijft aan | Zelf compileren (DKMS), dan is een eigen sleutel (MOK) nodig |
| 5 | Containers | Docker Compose met de NVIDIA Container Toolkit | Eén machine en twee beheerders: eenvoudig, alles in tekstbestanden in Git, aparte netwerken per klant | Proxmox met VM's (sterkere scheiding, maar de GPU kan maar aan één VM en het RAM moet verdeeld worden); Kubernetes (alleen zinvol met meerdere servers) |
| 6 | Beheer | SSH met sleutels, plus Portainer CE alleen via 127.0.0.1 | Overzicht van containers en logboeken; Portainer is via de Docker-socket gelijk aan root, dus het is niet via het netwerk bereikbaar | Portainer achter Caddy (te riskant) |
| 7 | Modelserver | vLLM | Gemaakt voor veel vragen tegelijk; in de benchmark van Red Hat hogere doorvoer en lagere wachttijd dan Ollama. De oude Ollama op de Jetson liep onder belasting vast | Ollama |
| 8 | Chatmodel | Mistral Small 3.2 24B Instruct, 4-bit (NVFP4) | Europees en Apache 2.0; in het Nederlands sterker in tekstbegrip en kennis dan EuroLLM-22B; kan afbeeldingen zien; 128K context. In 4-bit ongeveer 16 GB met 97 à 99% van de kwaliteit | EuroLLM-22B (zwakker in begrip, geen afbeeldingen), Ministral 3 14B (reserve), grotere Mistral-modellen (passen niet), Gemma en Qwen (niet Europees) |
| 9 | Embeddingmodel | BGE-M3, 1024 dimensies | Gratis (MIT), meer dan 100 talen, stukken tot 8.000 tokens, licht (1–2 GB); 60,0 op zoeken in MTEB-NL | Qwen3-Embedding-4B (beter maar 8 GB), multilingual-e5 (kapt af na 512 tokens), jina-v3 (niet gratis voor bedrijven), nomic-embed-text (vooral Engels) |
| 10 | PDF-verwerking | Docling, met afbeeldingsbeschrijving door Mistral (nog niet gebouwd) | Leest de tekstlaag en tabellen; afbeeldingen worden beschreven en vindbaar; alles lokaal | Volledige OCR (niet nodig: de PDF's hebben tekst) |
| 11 | Databases | Per klant één PostgreSQL en één Qdrant; MariaDB vervalt | Vier in plaats van zes databasediensten: minder om te beveiligen, bij te werken en te back-uppen | Alles in PostgreSQL met pgvector (het team houdt Qdrant) |
| 12 | Rechten | Eigen databasegebruiker per onderdeel, rollen in de website, later Row-Level Security | Ook bij een fout in de PHP-code geeft de database geen gegevens die niet bij dat onderdeel horen | |
| 13 | Scheiding klanten | Per klant een eigen website, backend, databases, opslag, sleutels en netwerken | Eis van de klanten: een lek bij de ene klant geeft geen toegang tot de andere | Eén gedeelde omgeving met een klantkolom (te riskant) |
| 14 | Netwerk | Eigen VLAN achter de FortiGate; intern alleen 443 open | CIS: scheiden naar gevoeligheid en het verkeer tussen de delen filteren. De firewallregels doen het echte werk | Server in het bestaande serverVLAN |
| 15 | HTTPS | Caddy met een eigen CA, namen onder .internal | HTTPS zonder internet en zonder handwerk; .internal is officieel gereserveerd | step-ca (handig bij veel meer diensten), `.intern` (niet beschermd) |
| 16 | Toegang voor testers | Vervallen | Was Tailscale Serve; besloten op 2 december dat ai-pc zonder Tailscale draait. Testen gebeurt op de Jetson | Tailscale Serve, Cloudflare-tunnel |
| 17 | Back-ups | Versleuteld naar de NAS met restic, volgens 3-2-1 | De gegevens zijn gevoelig; ook een gestolen NAS mag niets prijsgeven. Een back-up telt pas als terugzetten getest is | |
| 18 | Geheimen | KeePassXC; in Git alleen voorbeelden zonder geheimen | Niets gevoeligs in Git; alle oude wachtwoorden zijn vervangen | Bitwarden |
| 19 | Testomgeving | Jetson met Ollama, in een eigen VLAN | Dezelfde code (de backend spreekt de OpenAI-API, net als Ollama), strikt los van productie | Testen op productie (niet toegestaan) |

## 10. Beveiligingsmaatregelen per laag

| Laag | Maatregelen | Security-eis uit de FIB |
|---|---|---|
| Netwerk | Eigen VLAN, alleen HTTPS vanuit VLAN 30, SSH en HTTPS alleen vanuit VLAN 10, niets van internet | Extern alleen via VPN; versleutelde verbindingen |
| Server | Versleutelde schijven, Secure Boot, ufw, SSH alleen met sleutels, automatische updates | Strenge rechten |
| Containers | Interne netwerken zonder internet, geen gepubliceerde poorten behalve Caddy, vaste versies, secrets | De AI heeft geen internet |
| Applicatie | Persoonlijke accounts, 2FA, rollen, controle van nieuwe inhoud, registratie dicht na de eerste beheerder, testlogin uit | MFA; AI antwoordt niet uit niet-goedgekeurde inhoud |
| Data | Eigen databasegebruikers, scheiding per klant, eigen Qdrant-sleutel per klant | Strikte scheiding Addit en Nedinsco |
| Logging | `audit_log` in de wiki, logboeken van de containers, Wazuh-agent (in opbouw) | Alles wordt gelogd |
| Beheer | Twee persoonlijke beheerders, wachtwoorden en sleutels in KeePassXC, Portainer alleen lokaal | Beveiligde beheeromgeving |

## 11. Pentestomgeving op de Jetson

| Onderdeel | Ontwerp |
|---|---|
| Doel | Dezelfde website en backend testen en aanvallen zonder risico voor productie |
| Netwerk | VLAN 70; de Jetson mag niet naar de andere VLAN's (pentest-intern-DENY met logging); alleen SSH en HTTPS vanuit VLAN 10 |
| Scheiding | Bestanden alleen van de beheer-pc naar de Jetson; eigen SSH-sleutel; alle wachtwoorden en sleutels nieuw; geen Tailscale, Wi-Fi of USB-netwerk; alleen testgegevens |
| AI | Ollama 0.40.22 met llama3.2:3b en bge-m3, want vLLM en Mistral passen niet in 8 GB |
| Images | Dezelfde images, gebouwd voor arm64 (2026.12.1) |
| Namen | `addit.pentest.internal` en `nedinsco.pentest.internal` |

De verschillen met productie per bestand staan in de cookbook pentest.

## 12. Back-up en monitoring

| Onderdeel | Ontwerp | Status |
|---|---|---|
| Back-up | Elke nacht met restic, versleuteld naar de NAS: per klant de database-dump, de Qdrant-snapshot en de opslag, plus de configuratie. Melding per e-mail als het mislukt. Scripts: [backup/](productie/configs/BedrijfsWiki-installatie/backup/) | Uitgesteld (besluit 30 november); tot dan een handmatige dump voor elke wijziging |
| Hersteltest | Terugzetten op de Jetson; daarna elk kwartaal | Nog niet gedaan |
| Monitoring | Wazuh-server op monitoring01 (172.16.20.16), agent op ai-pc die zelf verbinding maakt (TCP 1514–1515) | Dienst op de FortiGate gemaakt; policies volgen |

## 13. Afwijkingen van het oorspronkelijke ontwerp

| Oorspronkelijk (FIB of platformkeuzes) | Nu | Reden |
|---|---|---|
| Ollama met llama3.2:3b, n8n (FIB) | vLLM met Mistral Small 3.2 en BGE-M3 | Meer gebruikers tegelijk, Europees model, beter in het Nederlands |
| Proxmox-container, Nextcloud (FIB) | Eén Ubuntu-server met Docker | GPU in één VM, eenvoudiger beheer (keuze 5) |
| MariaDB voor de rechten | PostgreSQL | Minder databasediensten (keuze 11) |
| Beheer en testers via Tailscale | Geen Tailscale op ai-pc | Besluit van 2 december: minder wegen naar de server buiten de FortiGate om |
| `--tokenizer-mode mistral` | `--tokenizer-mode hf` | De NVFP4-versie van Red Hat is in Hugging Face-formaat; met de Mistral-tokenizer startte vllm-chat niet in v0.34.0 |
| Wachtwoordkluis nog te kiezen | KeePassXC | Lokaal, geen cloud |
| Back-ups vóór de livegang | Uitgesteld | Eerst de klantomgevingen en de pentest |
| PDF's uitlezen met Docling, inclusief afbeeldingen | Tekst per pagina; Docling nog niet gebouwd | Eerst de overstap naar PostgreSQL en vLLM afgerond |
| Ministral als testmodel op de Jetson | llama3.2:3b | Past in 8 GB gedeeld geheugen |

## 14. Testplan

Het testplan en de resultaten met screenshots staan in [Testrapport.md](Testrapport.md). Elke test verwijst naar de eis uit de FIB die hij aantoont.

## 15. Bronnen

**Hardware, Ubuntu en drivers**
- NVIDIA: overstap naar open GPU-kernelmodules – developer.nvidia.com/blog/nvidia-transitions-fully-towards-open-source-gpu-kernel-modules/
- Ubuntu Server: NVIDIA-drivers installeren – ubuntu.com/server/docs/how-to/graphics/install-nvidia-drivers/
- NVIDIA Container Toolkit – docs.nvidia.com/datacenter/cloud-native/container-toolkit/latest/install-guide.html

**Schijfversleuteling**
- Ubuntu: TPM-ontgrendeling van LUKS met Clevis – ubuntu.com/server/docs/how-to/security/tpm-backed-luks-decryption-with-clevis/
- Red Hat: Network-Bound Disk Encryption (Tang) – access.redhat.com/articles/6987053

**Containers en beheer**
- OWASP Docker Security Cheat Sheet – cheatsheetseries.owasp.org/cheatsheets/Docker_Security_Cheat_Sheet.html
- Docker: aanvalsoppervlak van de Docker-daemon – docs.docker.com/engine/security/#docker-daemon-attack-surface
- Proxmox: PCI(e) passthrough – pve.proxmox.com/wiki/PCI(e)_Passthrough
- Portainer CE installeren – docs.portainer.io/start/install-ce/server/docker/linux

**Modelserver en modellen**
- Red Hat: Ollama en vLLM vergeleken – developers.redhat.com/articles/2025/08/08/ollama-vs-vllm-deep-dive-performance-benchmarking
- vLLM: Security – docs.vllm.ai/en/stable/usage/security/
- Mistral Small 3.2 24B Instruct – huggingface.co/mistralai/Mistral-Small-3.2-24B-Instruct-2506
- Red Hat AI: Mistral Small 3.2 in NVFP4 – huggingface.co/RedHatAI/Mistral-Small-3.2-24B-Instruct-2506-NVFP4
- EuroLLM-22B: technisch rapport – arxiv.org/html/2602.05879v1
- MTEB-NL: Nederlandse benchmark voor embeddingmodellen – arxiv.org/html/2509.12340v1
- Docling: technisch rapport – arxiv.org/pdf/2408.09869v4

**Databases, netwerk en HTTPS**
- PostgreSQL: Row-Level Security – www.postgresql.org/docs/current/ddl-rowsecurity.html
- Qdrant: Security – qdrant.tech/documentation/guides/security/
- CIS: netwerksegmentatie – essentialguide.docs.cisecurity.org/en/latest/bp/network_segmentation.html
- The Register: ICANN legt .internal vast – www.theregister.com/2024/08/08/dot_internal_ratified/
- Caddy: lokale HTTPS met eigen CA – caddyserver.com/docs/automatic-https#local-https

De volledige bronnenlijst staat in het document Platformkeuzes BedrijfsWiki (OneDrive).
