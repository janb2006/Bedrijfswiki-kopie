# Portfolio P2-K2 – koppeling met de bewijzen in GitHub

| | |
|---|---|
| Student | Yehor Kasimov |
| Examen | EX_IT20 P2-K2 (beoordelingsformulier BF_EX_IT20_P2-K2_2) |
| Project | Bedrijfswiki met AI-chatbot (zie [FIB.md](FIB.md)) |
| Datum | 9 december 2026 |

Mijn portfolio bestaat uit negen documenten, één per criterium. Ze staan in de map [portfolio/](portfolio/), elk als Word-bestand (.docx) en als Markdown (.md), zodat je ze ook in GitHub kunt lezen. Op deze pagina staat per criterium wat de examenopdracht vraagt en waar het bewijs in deze repository staat: de stap in de cookbook, de screenshot en de letterlijke uitvoer. Zo kan elk bewijs met één klik worden gecontroleerd.

**Basisdocumenten:** [FIB](FIB.md) (eisen van de klant) · [Technisch ontwerp](TechnischOntwerp.md) (keuzes en onderbouwing) · [Testrapport](Testrapport.md) (tests met screenshots) · [Cookbook productie](productie/Cookbook.md) · [Cookbook pentest](pentest-jetson/Cookbook.md)

**Brondocumenten (Word):** [FIB.docx](documenten/FIB.docx) · [Installatiehandboek](documenten/BedrijfsWiki-installatiehandboek.docx) · [Platformkeuzes](documenten/BedrijfsWiki-platformkeuzes.docx) · [Pentesthandleiding Jetson](documenten/BedrijfsWiki-pentestomgeving-Jetson.docx). De paginanummers in de portfoliodocumenten verwijzen naar deze bestanden, behalve bij het installatiehandboek: daar verwijzen ze naar een eerdere versie (versie 2 van 1 december). Zoek in het handboek hierboven op het hoofdstuknummer, bijvoorbeeld 5.9 of 5.10.

## Overzicht

| # | Criterium | Portfoliodocument | Status |
|---|---|---|---|
| 1 | [W1-T1 Tools kiezen](#1-w1-t1-tools-kiezen) | [Word](portfolio/01-P2-K2-W1-T1-Tools-kiezen.docx) · [Markdown](portfolio/01-P2-K2-W1-T1-Tools-kiezen.md) | Compleet; nmap-uitvoer ontbreekt nog |
| 2 | [W1-T1 Communicatie](#2-w1-t1-communicatie) | [Word](portfolio/02-P2-K2-W1-T1-Communicatie.docx) · [Markdown](portfolio/02-P2-K2-W1-T1-Communicatie.md) | Gedeeltelijk |
| 3 | [W1-T1 Security analyse](#3-w1-t1-security-analyse) | [Word](portfolio/03-P2-K2-W1-T1-Security-analyse.docx) · [Markdown](portfolio/03-P2-K2-W1-T1-Security-analyse.md) | Compleet |
| 4 | [W1-T2 Verbetervoorstel](#4-w1-t2-verbetervoorstel) | [Word](portfolio/04-P2-K2-W1-T2-Verbetervoorstel.docx) · [Markdown](portfolio/04-P2-K2-W1-T2-Verbetervoorstel.md) | Compleet |
| 5 | [W2-T1 Security incidenten](#5-w2-t1-security-incidenten) | [Word](portfolio/05-P2-K2-W2-T1-Security-incidenten.docx) · [Markdown](portfolio/05-P2-K2-W2-T1-Security-incidenten.md) | Gedeeltelijk |
| 6 | [W2-T2 Technische oplossingen doorvoeren](#6-w2-t2-technische-oplossingen-doorvoeren) | [Word](portfolio/06-P2-K2-W2-T2-Technische-oplossingen-doorvoeren.docx) · [Markdown](portfolio/06-P2-K2-W2-T2-Technische-oplossingen-doorvoeren.md) | Gedeeltelijk |
| 7 | [W2-T2 AVG](#7-w2-t2-avg) | [Word](portfolio/07-P2-K2-W2-T2-AVG.docx) · [Markdown](portfolio/07-P2-K2-W2-T2-AVG.md) | Gedeeltelijk |
| 8 | [W2-T3 Logboek bijhouden](#8-w2-t3-logboek-bijhouden) | [Word](portfolio/08-P2-K2-W2-T3-Logboek-bijhouden.docx) · [Markdown](portfolio/08-P2-K2-W2-T3-Logboek-bijhouden.md) | Gedeeltelijk |
| 9 | [W2-T4 Informeren](#9-w2-t4-informeren) | [Word](portfolio/09-P2-K2-W2-T4-Informeren.docx) · [Markdown](portfolio/09-P2-K2-W2-T4-Informeren.md) | Ontbreekt |

---

## 1. W1-T1 Tools kiezen

**Wat de examenopdracht vraagt:** tools inzetten en testen uitvoeren om lekken en kwetsbaarheden op te sporen, de oorzaken benoemen, volgens de bedrijfsafspraken werken. Resultaat: een overzicht met de gevonden kwetsbaarheden.

| Bewijs | Waar in GitHub |
|---|---|
| Welke tools ik gebruik en waarvoor | [Cookbook productie, hoofdstuk 3](productie/Cookbook.md#3-requirements), [cookbook pentest, hoofdstuk 3](pentest-jetson/Cookbook.md#3-requirements) |
| Scheidingstest tussen VLAN 70 en de rest (Test-NetConnection, bash) | [Pentest stap 7](pentest-jetson/Cookbook.md#stap-7--test-de-scheiding-tussen-vlan-70-en-de-rest-van-het-netwerk), screenshots [12](pentest-jetson/screenshots/12-scheiding-beheerpc.png), [13](pentest-jetson/screenshots/13-scheiding-jetson.png), [14](pentest-jetson/screenshots/14-scheiding-aipc.png), [results/scheidingstest.txt](pentest-jetson/results/scheidingstest.txt) |
| Inventaris en luisterende poorten (ss, systemctl) | [Pentest stap 9](pentest-jetson/Cookbook.md#stap-9--analyseer-de-inventaris-van-de-jetson) en [stap 16](pentest-jetson/Cookbook.md#stap-16--controleer-de-jetson-na-de-herstart), [15-inventaris](pentest-jetson/screenshots/15-inventaris.png), [results/luisterende-poorten.txt](pentest-jetson/results/luisterende-poorten.txt) |
| Controle van de pakketten (sha256sum) | [Pentest stap 17](pentest-jetson/Cookbook.md#stap-17--verifieer-de-bronpakketten-op-de-beheer-pc) en [stap 19](pentest-jetson/Cookbook.md#stap-19--verifieer-de-controlegetallen-en-pak-de-pakketten-uit), [results/sha256-pakketten.txt](pentest-jetson/results/sha256-pakketten.txt) |
| Sleutelcontrole (controleer-sleutels.sh) | [Productie stap 26](productie/Cookbook.md#stap-26--configureer-de-wachtwoorden-en-sleutels-van-addit-51-en-52) en [stap 32](productie/Cookbook.md#stap-32--configureer-de-omgeving-van-nedinsco-51-tot-en-met-57), [38-nedinsco-controle](productie/screenshots/38-nedinsco-controle.png), [results/controleer-sleutels-addit.txt](productie/results/controleer-sleutels-addit.txt) |
| SSH, ufw en HTTPS getest | [Productie stap 12](productie/Cookbook.md#stap-12--configureer-de-accounts-en-ssh-sleutels-16) ([17-ssh-sleutel](productie/screenshots/17-ssh-sleutel.png)), [stap 13](productie/Cookbook.md#stap-13--configureer-de-firewall-ufw-17) ([18-ufw-status](productie/screenshots/18-ufw-status.png)), [stap 31](productie/Cookbook.md#stap-31--configureer-dns-https-vanaf-de-beheer-pc-en-het-rootcertificaat-59) ([results/test-netconnection-https.txt](productie/results/test-netconnection-https.txt)) |
| Alle tests met resultaat | [Testrapport, hoofdstuk 1 tot en met 4](Testrapport.md) |
| Nog te doen | Poortscan met nmap ([productie stap 22](productie/Cookbook.md#stap-22--test-vllm-via-de-openai-api-35-tot-en-met-37), test T12) |

## 2. W1-T1 Communicatie

**Wat de examenopdracht vraagt:** bevindingen communiceren met de betrokkenen en de gemaakte keuzes toelichten. Resultaat: een verslag met instructie en de communicatie met de opdrachtgever (e-mail, opname of observatie).

| Bewijs | Waar in GitHub |
|---|---|
| Keuzes toegelicht, met alternatieven en bronnen | [Technisch ontwerp, hoofdstuk 9](TechnischOntwerp.md#9-architectuurkeuzes-met-onderbouwing) |
| Wat de klant vroeg en wat ervan terechtkwam | [FIB, hoofdstuk 15](FIB.md#15-van-eis-naar-bewijs) |
| Advies aan de opdrachtgever, met risico en prioriteit | [Productie hoofdstuk 8](productie/Cookbook.md#8-securityadvies), [pentest hoofdstuk 8](pentest-jetson/Cookbook.md#8-securityadvies) |
| Instructie voor beheerders | De [cookbook productie](productie/Cookbook.md) en de [cookbook pentest](pentest-jetson/Cookbook.md) |
| Nog te doen | Het advies mailen aan de opdrachtgever of het gesprek laten observeren; de mail (zonder persoonsgegevens) als bijlage toevoegen |

## 3. W1-T1 Security analyse

**Wat de examenopdracht vraagt:** beleidsdocumenten doornemen (SLA, verwerkersovereenkomst), de beveiliging toetsen aan het beleid, kwetsbaarheden en bedreigingen benoemen, lekken en oorzaken opsporen.

| Bewijs | Waar in GitHub |
|---|---|
| Het beleid waaraan ik toets (er is geen SLA en geen verwerkersovereenkomst) | [FIB, hoofdstuk 10 Security-eisen](FIB.md#10-security-eisen) |
| Toetsing per eis: gehaald, gedeeltelijk of niet | [FIB, hoofdstuk 15](FIB.md#15-van-eis-naar-bewijs) |
| Indicatoren, interpretatie en kwetsbaarheden in productie | [Productie hoofdstuk 5](productie/Cookbook.md#5-analyse-en-bevindingen) en [hoofdstuk 7](productie/Cookbook.md#7-resultaten) |
| Kwetsbaarheden op de Jetson | [Pentest hoofdstuk 5](pentest-jetson/Cookbook.md#5-analyse-en-bevindingen) en [hoofdstuk 7](pentest-jetson/Cookbook.md#7-resultaten) |
| Maatregelen per laag | [Technisch ontwerp, hoofdstuk 10](TechnischOntwerp.md#10-beveiligingsmaatregelen-per-laag) |

## 4. W1-T2 Verbetervoorstel

**Wat de examenopdracht vraagt:** verbetervoorstellen opstellen met een risicomatrix en de keuzes in de matrix onderbouwen. Resultaat: een adviesverslag.

| Bewijs | Waar in GitHub |
|---|---|
| Restpunten met risico, prioriteit en maatregel | [Productie hoofdstuk 8](productie/Cookbook.md#8-securityadvies), [pentest hoofdstuk 8](pentest-jetson/Cookbook.md#8-securityadvies) |
| Onderbouwing en haalbaarheid van de maatregelen | [Technisch ontwerp, hoofdstuk 9](TechnischOntwerp.md#9-architectuurkeuzes-met-onderbouwing) en [hoofdstuk 13](TechnischOntwerp.md#13-afwijkingen-van-het-oorspronkelijke-ontwerp) |
| Uitgevoerde maatregelen tegen de kritieke risico's | Nieuwe sleutels per klant ([productie stap 26](productie/Cookbook.md#stap-26--configureer-de-wachtwoorden-en-sleutels-van-addit-51-en-52), [38-nedinsco-controle](productie/screenshots/38-nedinsco-controle.png)), SSH alleen met sleutels ([stap 12](productie/Cookbook.md#stap-12--configureer-de-accounts-en-ssh-sleutels-16)), AI zonder open poort ([test T11](Testrapport.md#2-netwerk-en-https-productie)) |
| Risicomatrix | [Portfoliodocument 04, hoofdstuk Risicomatrix](portfolio/04-P2-K2-W1-T2-Verbetervoorstel.md#risicomatrix) (R1 tot en met R13) |

## 5. W2-T1 Security incidenten

**Wat de examenopdracht vraagt:** minstens drie incidenten detecteren en analyseren, potentie en omvang inschatten; de incidenten gaan over een onderwerp uit opdracht 1.

| Bewijs | Waar in GitHub |
|---|---|
| Indicatoren en analyse van wat er misging | [Productie hoofdstuk 5](productie/Cookbook.md#5-analyse-en-bevindingen) (Indicatoren en Interpretatie) |
| Fout in de sleutels van Nedinsco gedetecteerd | [Productie stap 32](productie/Cookbook.md#stap-32--configureer-de-omgeving-van-nedinsco-51-tot-en-met-57), [results/controleer-sleutels-nedinsco-fout.txt](productie/results/controleer-sleutels-nedinsco-fout.txt) |
| Problemen met oorzaak | [Productie hoofdstuk 6](productie/Cookbook.md#6-problemen-en-troubleshooting), [pentest hoofdstuk 6](pentest-jetson/Cookbook.md#6-problemen-en-troubleshooting) |
| Incidenten I1 tot en met I4 | [Portfoliodocument 05](portfolio/05-P2-K2-W2-T1-Security-incidenten.md) (tabellen bij Bewijs en Potentie en omvang) |
| Nog te doen | Screenshot van de Wazuh-melding van 7 december toevoegen |

## 6. W2-T2 Technische oplossingen doorvoeren

**Wat de examenopdracht vraagt:** minstens twee incidenten oplossen, conform de SLA en de bedrijfsafspraken.

| Bewijs | Waar in GitHub |
|---|---|
| Oplossing voor de fout bij Nedinsco, met controle | [scripts/herstel-backend-env-nedinsco.sh](productie/scripts/herstel-backend-env-nedinsco.sh), [38-nedinsco-controle](productie/screenshots/38-nedinsco-controle.png) ("Alles in orde") |
| HTTPS-time-out opgelost met een FortiGate-regel | [Productie stap 31](productie/Cookbook.md#stap-31--configureer-dns-https-vanaf-de-beheer-pc-en-het-rootcertificaat-59), [35-https-timeout](productie/screenshots/35-https-timeout.png), [results/test-netconnection-https.txt](productie/results/test-netconnection-https.txt) |
| Oude geheimen vervangen (I1), SSH alleen met sleutels | [Productie stap 12](productie/Cookbook.md#stap-12--configureer-de-accounts-en-ssh-sleutels-16) en [stap 26](productie/Cookbook.md#stap-26--configureer-de-wachtwoorden-en-sleutels-van-addit-51-en-52), [17-ssh-sleutel](productie/screenshots/17-ssh-sleutel.png) |
| Alle problemen met oorzaak, oplossing en controle | [Productie hoofdstuk 6](productie/Cookbook.md#6-problemen-en-troubleshooting), [pentest hoofdstuk 6](pentest-jetson/Cookbook.md#6-problemen-en-troubleshooting) |
| Overbodige diensten uit op de Jetson | [Pentest stap 10](pentest-jetson/Cookbook.md#stap-10--configureer-de-diensten-wi-fi-usb-netwerk-avahi-en-grafische-omgeving-uit) en [stap 16](pentest-jetson/Cookbook.md#stap-16--controleer-de-jetson-na-de-herstart), [24-controle-na-herstart](pentest-jetson/screenshots/24-controle-na-herstart.png) |
| Nog te doen | I2 (Qdrant-sleutel van Addit vervangen) en I4 (Wazuh) oplossen en hier de controle toevoegen; een SLA afspreken |

## 7. W2-T2 AVG

**Wat de examenopdracht vraagt:** werken volgens de AVG.

| Bewijs | Waar in GitHub |
|---|---|
| Privacy by design: scheiding per klant, rechten per rol en per document | [Technisch ontwerp, hoofdstuk 7](TechnischOntwerp.md#7-data-rechten-en-scheiding-van-de-klanten) |
| Beveiliging van de verwerking (artikel 32) | [Technisch ontwerp, hoofdstuk 10](TechnischOntwerp.md#10-beveiligingsmaatregelen-per-laag), versleutelde schijven ([15-raid-lsblk](productie/screenshots/15-raid-lsblk.png)) |
| Data blijft lokaal; de AI heeft geen internet | [Test T11](Testrapport.md#2-netwerk-en-https-productie), [ai/compose.yaml](productie/configs/BedrijfsWiki-installatie/ai/compose.yaml) |
| Alleen testgegevens op de pentestomgeving | [Technisch ontwerp, hoofdstuk 11](TechnischOntwerp.md#11-pentestomgeving-op-de-jetson) |
| Geen geheimen of persoonsgegevens in Git | [README van deze map](README.md) |
| Nog te doen | Per incident (I1, I2) vastleggen of er persoonsgegevens geraakt zijn |

## 8. W2-T3 Logboek bijhouden

**Wat de examenopdracht vraagt:** handelingen verwerken in een logboek, conform de procedures van de organisatie.

| Bewijs | Waar in GitHub |
|---|---|
| Handelingen met datum per stap | [Cookbook productie](productie/Cookbook.md) en [cookbook pentest](pentest-jetson/Cookbook.md), met de datums in de tabel van [productie stap 5](productie/Cookbook.md#stap-5--configureer-de-firewallpolicies-op-de-fortigate-03) |
| Problemen met oorzaak, oplossing en controle | [Productie hoofdstuk 6](productie/Cookbook.md#6-problemen-en-troubleshooting), [pentest hoofdstuk 6](pentest-jetson/Cookbook.md#6-problemen-en-troubleshooting) |
| Logboeken van de systemen | [results/controle-addit.txt](productie/results/controle-addit.txt), tabel `beheer.audit_log` ([33-postgres-tabellen](productie/screenshots/33-postgres-tabellen.png)) |
| Wijzigingen in de documentatie | De commitgeschiedenis van deze repository |
| Nog te doen | Het incidentlogboek (I1 tot en met I4) maken |

## 9. W2-T4 Informeren

**Wat de examenopdracht vraagt:** betrokkenen en instanties informeren, minstens één incident escaleren en de afhandeling terugkoppelen.

| Bewijs | Waar in GitHub |
|---|---|
| Nog niets | Na het escaleren van I3 komen het incidentlogboek met de meldingen en de berichten (zonder persoonsgegevens) hier |
