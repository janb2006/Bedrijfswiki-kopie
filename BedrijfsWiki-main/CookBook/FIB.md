# Functionele informatie behoefte (FIB)

| | |
|---|---|
| Project | Bedrijfswiki met AI-chatbot (Bedrijfs Wiki) |
| Namen | Jan Brouwers (ITSD), Yehor Kasimov (ITSD), Quinten de Gier (SD), Thijs Cilissen (SD) |
| Datum FIB | 10-09-2026 |
| Bron | FIB.docx van het team, hier overgenomen in Markdown |

Hoofdstuk 1 tot en met 14 zijn de FIB zoals het team die op 10 september 2026 heeft vastgesteld. Die tekst heb ik niet aangepast. Sindsdien is de opzet op een paar punten veranderd: vLLM in plaats van Ollama, geen n8n, geen Proxmox-container en geen Nextcloud. Waarom, staat in het [technisch ontwerp](TechnischOntwerp.md). In [hoofdstuk 15](#15-van-eis-naar-bewijs) staat per eis wat er gerealiseerd is en waar het bewijs staat.

## Inhoud

1. [Opdracht](#1-opdracht)
2. [Aanleiding](#2-aanleiding)
3. [Probleemstelling](#3-probleemstelling)
4. [Knelpunten en uit te voeren werkzaamheden](#4-knelpunten-en-uit-te-voeren-werkzaamheden)
5. [Eisen en wensen (MoSCoW)](#5-eisen-en-wensen-moscow)
6. [Risico's](#6-risicos)
7. [Consequenties](#7-consequenties)
8. [Projectgrenzen](#8-projectgrenzen)
9. [Functionaliteiten](#9-functionaliteiten)
10. [Security-eisen](#10-security-eisen)
11. [MVP](#11-mvp)
12. [Op te leveren producten](#12-op-te-leveren-producten)
13. [Van probleem naar oplossing en de RAG-stack](#13-van-probleem-naar-oplossing-en-de-rag-stack)
14. [Definition of Done](#14-definition-of-done)
15. [Van eis naar bewijs](#15-van-eis-naar-bewijs)

---

## 1. Opdracht

Voor deze opdracht ga ik een bedrijfswiki bouwen met ai integratie. Dit met behulp van verschillende hardware en software componenten zoals Docker en Ollama. Het doel van de opdracht is om een systeem te creëren waarin bedrijfsgegevens en kennis kunnen worden opgeslagen. Deze kennis moet vervolgens vindbaar zijn voor geautoriseerde gebruikers en met behulp van een ai chatbot moet de data gebruikt kunnen worden voor vraagstellingen. Dit dient veilig en afgeschermd te gebeuren en een snelle en moderne omgeving. De klanten voor deze opdracht zijn Addit (Venlo) en Nedinsco (Venlo).

**Nedinsco**
Nedinsco is een hightechbedrijf gevestigd op Jan van Riebeeckweg 5 in Venlo, met ongeveer 140 medewerkers (verdeeld over Venlo en Eindhoven). Ze ontwikkelen en produceren optische en opto-mechatronische systemen, zoals lenzen, periscopen, driver vision systems en sensoren die heel precies moeten kijken of meten. Ze maken onderdelen voor defensie, bijvoorbeeld periscopen en zichtsystemen voor legervoertuigen en schepen, onderdelen voor de chipindustrie omdat machines die chips maken ook heel precieze optiek nodig hebben, en apparatuur voor medische diagnose zoals scanners en meetapparatuur voor ziekenhuizen en laboratoria. Ze doen het hele traject zelf: ontwerpen, prototypes bouwen, in serie produceren en daarna onderhoud en service leveren.

**Addit**
Addit is gevestigd op Archimedesweg 2 in Venlo, met ongeveer 55 tot 70 medewerkers op deze locatie (en een grotere fabriek met circa 200 tot 800 medewerkers in Węgrów, Polen). Ze maken precisie plaatwerk en bouwen dat om tot complete modules, apparaten en machines voor andere bedrijven. Klanten zijn technische bedrijven die producten nodig hebben in kleine tot middelgrote aantallen, maar wel heel precies en met veel variatie. Addit doet het hele traject: meedenken over het ontwerp, prototypes maken, produceren en de onderdelen zelf monteren tot een compleet werkend geheel. Ze werken voor klanten in allerlei sectoren, zoals machinebouw, medische apparatuur en 3D-printers, verspreid over meerdere Europese landen.

## 2. Aanleiding

Op dit moment wordt kennis binnen het bedrijf op een weinig gestructureerde manier vastgelegd. Documentatie staat verspreid in een mappenstructuur op de NAS, zonder duidelijke opbouw of standaard, waardoor informatie moeilijk terug te vinden is. Wat er wel is vastgelegd, bestaat vaak uit losse blokken tekst en handleidingen, zonder een eenduidige vorm of structuur. Daarnaast wordt veel kennis die medewerkers in de praktijk opdoen helemaal niet gedocumenteerd, maar blijft het vooral in de hoofden van de mensen zelf zitten. Dit zorgt ervoor dat er bij het vertrek van een medewerker weinig overdracht van kennis plaatsvindt, waardoor waardevolle ervaring en informatie verloren dreigt te gaan.

## 3. Probleemstelling

Er is geen algemene opslag locatie voor belangrijke bedrijfsinformatie. Hierdoor kunnen medewerkers geen informatie en kennis opslaan.

## 4. Knelpunten en uit te voeren werkzaamheden

- Data wordt niet centraal opgeslagen
- Kennis wordt niet overgedragen bij beëindiging van dienstverband
- Er is onduidelijkheid over welke data waar opgeslagen dient te worden
- Kennis staat verspreid en is niet up-to-date.
- Niemand controleert of informatie nog klopt.
- Nieuwe medewerkers hebben moeite om snel de juiste informatie te vinden.
- Oude informatie blijft staan zonder dat iemand controleert of die nog klopt.

| Knelpunt | Werkzaamheid |
|---|---|
| Data wordt niet centraal opgeslagen | Inventarisatie uitvoeren en centrale database inrichten |
| Kennis wordt niet overgedragen bij beëindiging van dienstverband | |
| Er is onduidelijkheid over welke data waar opgeslagen dient te worden | |
| Kennis staat verspreid en is niet up-to-date. | |
| Niemand controleert of informatie nog klopt. | |
| Nieuwe medewerkers hebben moeite om snel de juiste informatie te vinden. | |
| Oude informatie blijft staan zonder dat iemand controleert of die nog klopt. | |

## 5. Eisen en wensen (MoSCoW)

| Type | Invulling |
|---|---|
| Must have | Een bedrijfswiki met geïmplementeerde AI-chatbot die vragen beantwoordt en zoekopties uitvoert op basis van de data. Controle mogelijkheid voor data die geüpload wordt. Toegangsbeheer per gebruikersrol. Beveiligde inlog op de wiki en beheeromgeving. Snelle omgeving met database voor grote hoeveelheid data. De AI Chatbot moet alleen kunnen werken in het systeem en niks kunnen doorgeven aan externe api's. Versiebeheer van wiki-pagina's. |
| Should have | Benadrukking van oorsprong van data bij AI antwoorden (en auteur). Logging van wijzigingen (wie heeft wat aangepast en wanneer). |
| Could have | AI categorisering voor teksten/data. Ondersteuning van meerdere talen (i.v.m. internationale bedrijfsvoering). Backup van database. |
| Won't have | Cloudopslag. Volledig geautomatiseerde goedkeuring. Internet verbinding voor AI. |

## 6. Risico's

| Risico |
|---|
| De AI chat bot geeft onjuiste antwoorden (eigen interpretaties) |
| Bij systeem uitval is de data niet bereikbaar |
| Ongeautoriseerde gebruikers hebben toegang |
| Systeem raakt overbelast/traag bij toenemende data |
| Medewerkers slaan kennis toch weer lokaal op in plaats van in de wiki |
| Back-up blijkt bij een storing niet volledig |
| Back-ups worden niet gecontroleerd op volledigheid |

## 7. Consequenties

**Organisatorische consequenties**
- Medewerkers hebben instructie of training nodig om met het nieuwe systeem te werken.
- Er moeten nieuwe werkwijzen/procedures worden opgesteld.
- Medewerkers moeten wennen aan een andere manier van werken.

**Technische consequenties**
- Migratie van bestaande gegevens (veel werkuren).
- Toewijzen van nieuwe accounts en rechten (extra beheerwerkzaamheden).
- Opzetten van nieuwe beveiligingsmaatregelen (veel kennis vereist).
- Inrichten van een nieuwe netwerkstructuur (veel kennis vereist).
- Aanschaf en installatie van nieuwe apparatuur (hardwarekosten).

## 8. Projectgrenzen

Zie de Definition of Done voor een uitgebreidere beschrijving.

| Vraag | Antwoord |
|---|---|
| Wat wordt wel gerealiseerd? | Opzetten van de wiki, beveiliging, implementatie van de AI-chatbot, toegangsbeheer |
| Wat wordt niet gerealiseerd? | Cloudopslag, volledig geautomatiseerde goedkeuring, internetverbinding voor AI |
| Wat is het beschikbare budget? | € 6000 |
| Wanneer moet het project klaar zijn? | Einde van de periode (6 november) |
| Welke werkzaamheden worden door andere partijen uitgevoerd? | De ICT-afdelingen van de klanten moeten de systemen implementeren in hun omgeving en uiteindelijk ook beheren. De klanten dienen hun medewerkers te trainen of in te lichten over het gebruik van de gemaakte tools. |

## 9. Functionaliteiten

**AI-chatbot**
- Een AI-chatbot die informatie ophaalt aan de hand van vragen die gebruikers stellen
- De chatbot voert zoekopties uit binnen het systeem
- De chatbot werkt alleen lokaal binnen het systeem en geeft geen data door aan externe API's (geen internetverbinding nodig)
- Bij antwoorden wordt de bron/oorsprong van de data en de auteur vermeld

**Toegang en beveiliging**
- Toegangsbeheer per gebruikersrol
- Beveiligde inlog op zowel de wiki als de beheeromgeving
- Strikte scheiding tussen de data van Addit en Nedinsco
- Data-encryptie en beveiliging

**Data en infrastructuur**
- Een snelle omgeving met een database geschikt voor grote hoeveelheden data
- Logging van wijzigingen (wie heeft wat aangepast en wanneer)

## 10. Security-eisen

- De AI heeft geen toegang tot het internet of externe API's.
- Externe gebruikers kunnen enkel via VPN verbinding maken met het netwerk om de wiki te bereiken.
- Gebruikers moeten zich authenticeren met MFA.
- Er dienen strenge rechten te worden toegepast op gebruikers.
- Alles wat er gebeurt wordt gelogd, zodat de beheerders kunnen zien wie en wat gedaan heeft.
- Accounts van medewerkers die uit dienst gaan worden direct gedeactiveerd.
- De AI-chatbot geeft geen antwoord op basis van content die nog niet is goedgekeurd.
- Verbindingen naar de wiki en de beheeromgeving zijn versleuteld (bijv. via HTTPS/VPN).

## 11. MVP

**Basisnetwerk**

**Domein en gebruikers**
- Een centrale inlogpagina die in een afgeschermde Proxmox-container draait.
- Inrichten van een lokaal (intern) domein via lokale DNS.

**Bestandsopslag**
- Een basis map- en categoriestructuur zodat direct duidelijk is waar documenten geplaatst moeten worden.
- De inrichting van de Nextcloud-omgeving voor veilige bestandsuitwisseling als het nodig is.

**Complete omgeving**
- Ollama koppelen aan n8n.
- De chatinterface waar de medewerkers vragen kunnen stellen, inclusief de "must have" bronvermelding naar de oorspronkelijke wiki-artikelen.

## 12. Op te leveren producten

- technisch ontwerp;
- werkende wiki met AI;
- beheerhandleiding;
- gebruikershandleiding;
- testdocumentatie;
- werkende AI-zoekfunctie, chatbot.

## 13. Van probleem naar oplossing en de RAG-stack

Bij Addit en Nedinsco wordt kennis nu niet centraal vastgelegd: documentatie staat verspreid op de NAS, mist structuur, raakt verouderd en verdwijnt grotendeels als medewerkers uit dienst gaan. Nieuwe medewerkers vinden moeilijk de juiste informatie, en niemand controleert of bestaande content nog klopt. Dit is het probleem.

Het doel is dat de bedrijven straks ieder een centraal wikisysteem hebben met AI-chatbot-integratie. Deze wiki moet streng beveiligd zijn aangezien hier cruciale bedrijfsdata in komt te staan. Gebruikers moeten geauthenticeerd worden en er zijn strenge gebruikersrechten.

Om dit doel te bereiken gelden er wat eisen en voorwaarden: de oplossing moet schaalbaar zijn met strenge beveiliging, nieuwe content moet eerst gecontroleerd worden voordat het zichtbaar is. Data blijft lokaal en gescheiden van het internet. Daarnaast is het ook belangrijk dat het systeem gebruikersvriendelijk blijft.

**Self-hosted/on-premises RAG-stack (ontwerp uit september)**

![RAG-stack uit de FIB: medewerker, wiki, database, AI-chatbot, AI-database en antwoord met bronvermelding](afbeeldingen/fib-rag-stack.png)

In de huidige opzet is "Ollama – llama3.2:3b" op de productieserver vervangen door vLLM met Mistral Small 3.2 en BGE-M3. Op de Jetson (pentestomgeving) draait nog wel Ollama met llama3.2:3b. Zie [TechnischOntwerp.md](TechnischOntwerp.md).

## 14. Definition of Done

**AI-chatbot**
- De chatbot beantwoordt een testvraag correct op basis van wiki-content.
- De chatbot geeft aantoonbaar "ik weet het niet" bij een vraag buiten de context (getest met meerdere).
- Bronvermelding wordt correct getoond bij elk antwoord.

**Database**
- De wiki-database en de AI-database (vectordatabase) functioneren volgens de vastgestelde eisen bij gemiddeld gebruik (indien correcte hardware in gebruik is).
- De database-koppeling (PostgreSQL + Qdrant) werkt na een herstart van de server.
- De koppeling tussen systemen (databases, wiki en AI-model) werkt snel en is stabiel (indien correcte hardware in gebruik is).
- Elke pagina heeft verplicht: auteur, eigenaar, datum, categorie, titel (metadata).

**Documentatie en code**
- De code van de wiki en AI staat in het versiebeheer (Git) met duidelijke commits.
- Architectuurkeuzes zijn onderbouwd gedocumenteerd in het technisch ontwerp.
- Getest op de daadwerkelijke servers en AI-specifieke hardware.

**Authenticatie en rechten**
- Een eindgebruiker kan geen pagina publiceren; een kenniseigenaar wel (aantoonbaar getest, niet alleen beweerd).
- Rollen en rechten worden gerespecteerd (afgeschermde info wordt niet gedeeld met onbevoegde gebruikers).

**Cybersecurity**
- MFA (authenticator) werkt bij het inloggen.
- Verbindingen naar de wiki en beheeromgeving zijn versleuteld (HTTPS/TLS-encryptie).
- Externe toegang is alleen mogelijk via bestaande VPN.

**Prototype van de website (september)**
De FIB beschrijft ook het prototype van toen: inloggen met admin/admin, een PHP-sessie, het menu (Data, AI Chat, Dashboard, Instellingen), een dataoverzicht met filters die nog niet werkten, een bewerkpagina die nog niets opsloeg, een chatpagina zonder AI-koppeling, een leeg dashboard en een instellingenpagina die nog niets opsloeg. Die eisen zijn achterhaald: de huidige website heeft persoonlijke accounts met 2FA, een werkende AI-chat en een controle van nieuwe inhoud. De vaste testlogin staat in productie uit (`TEST_LOGIN=0` in web.env).

---

## 15. Van eis naar bewijs

Status: **Gerealiseerd** = gebouwd en aangetoond met een test of screenshot. **Gebouwd, niet getest** = het zit in de code of de configuratie, maar er is nog geen testbewijs. **Gedeeltelijk** = een deel is klaar. **Niet gerealiseerd** = niet gedaan. **Achterhaald** = vervangen door een andere keuze.

De stappen verwijzen naar het [cookbook productie](productie/Cookbook.md) (P) en het [cookbook pentest](pentest-jetson/Cookbook.md) (J). De testnummers (T01 en verder) staan in het [testrapport](Testrapport.md).

### Must have

| Eis | Status | Bewijs | Opmerking |
|---|---|---|---|
| Wiki met AI-chatbot die vragen beantwoordt en zoekt in de data | Gedeeltelijk | P stap 21 en 22, P stap 30 ([34-addit-controle](productie/screenshots/34-addit-controle.png): zoekindex, embeddings en chatmodel [OK]), T14 | Het chatmodel antwoordt. De inhoudelijke test met echte vragen (RAG-testplan, T23) is nog niet vastgelegd. |
| Controle van data die geüpload wordt | Gebouwd, niet getest | [docs/governance.md](../docs/governance.md) (vier-ogenprincipe), code `includes/workflow.php`, T25 | Nieuwe inhoud wordt pas gepubliceerd en geïndexeerd na goedkeuring door een controleur. |
| Toegangsbeheer per gebruikersrol | Gebouwd, niet getest | [docs/governance.md](../docs/governance.md) hoofdstuk 2 (rollen Lezer, Auteur, Controleur, Beheerder), T25 | |
| Beveiligde inlog op de wiki en de beheeromgeving | Gedeeltelijk | P stap 34 (2FA voor beheerders), P stap 12 ([17-ssh-sleutel](productie/screenshots/17-ssh-sleutel.png)), P stap 23 (Portainer alleen op 127.0.0.1), T03, T08, T17, T27 | 2FA is nog niet verplicht voor gewone gebruikers. |
| Snelle omgeving met database voor veel data | Gedeeltelijk | P stap 29 ([33-postgres-tabellen](productie/screenshots/33-postgres-tabellen.png)), [TechnischOntwerp.md](TechnischOntwerp.md) hoofdstuk 5 | PostgreSQL en Qdrant per klant, vLLM op de GPU. De snelheid onder belasting is nog niet gemeten. |
| De AI werkt alleen in het systeem en geeft niets door aan externe API's | Gerealiseerd | [ai/compose.yaml](productie/configs/BedrijfsWiki-installatie/ai/compose.yaml) (netwerken `internal: true`, geen gepubliceerde poort), P hoofdstuk 5 (`ss`: alleen Caddy op 443), T11 | |
| Versiebeheer van wiki-pagina's | Gedeeltelijk | Code `includes/workflow.php` (versienummer per pagina, de goedgekeurde versie wordt bewaard) | Er is geen overzicht om oude versies terug te zetten. |

### Should have

| Eis | Status | Bewijs | Opmerking |
|---|---|---|---|
| Bron (en auteur) bij AI-antwoorden | Gebouwd, niet getest | Code `api/ai-chat.php` (elke bron wordt een link naar de wikipagina), T24 | Screenshot van een antwoord met bron nog maken. |
| Logging van wijzigingen | Gebouwd, niet getest | Tabel `beheer.audit_log` ([33-postgres-tabellen](productie/screenshots/33-postgres-tabellen.png)), Beheer - Logboek, logboektest in het testrapport (hoofdstuk 5) | |

### Could have

| Eis | Status | Bewijs | Opmerking |
|---|---|---|---|
| AI-categorisering van teksten | Niet gerealiseerd | | |
| Meerdere talen | Gebouwd, niet getest | [TechnischOntwerp.md](TechnischOntwerp.md) keuze 9 (BGE-M3 is meertalig; Engelse vragen worden eerst vertaald) | Het RAG-testplan heeft Engelse vragen (X1 tot en met X4). |
| Back-up van de database | Gedeeltelijk | Scripts in [configs/BedrijfsWiki-installatie/backup/](productie/configs/BedrijfsWiki-installatie/backup/), P hoofdstuk 8 | Fase 6 is uitgesteld; de back-up draait nog niet. Hoog risico. |

### Won't have

| Eis | Status | Bewijs |
|---|---|---|
| Geen cloudopslag | Gerealiseerd | Alles staat op ai-pc in /srv/bedrijfswiki ([25-srv-mappen](productie/screenshots/25-srv-mappen.png)) |
| Geen volledig automatische goedkeuring | Gerealiseerd | Vier-ogenprincipe in [docs/governance.md](../docs/governance.md) |
| Geen internet voor de AI | Gerealiseerd | Zie de eis "De AI werkt alleen in het systeem" hierboven |

### Security-eisen

| Eis | Status | Bewijs | Opmerking |
|---|---|---|---|
| De AI heeft geen internet | Gerealiseerd | [ai/compose.yaml](productie/configs/BedrijfsWiki-installatie/ai/compose.yaml), T11 | |
| Extern alleen via VPN | Gedeeltelijk | P stap 5 (geen regel van wan1 naar ai-server), P stap 15 | De wiki is van buiten niet bereikbaar. Een VPN voor externe gebruikers is niet ingericht. |
| MFA voor gebruikers | Gedeeltelijk | P stap 34, T27 | Alleen voor de beheerders aangezet. Screenshot van de 2FA-vraag nog maken. |
| Strenge rechten | Gerealiseerd | Eigen databasegebruiker per onderdeel ([initdb-script](productie/configs/BedrijfsWiki-installatie/addit/initdb/01-rollen-en-schemas.sh)), tabellen van `wiki_owner` ([33-postgres-tabellen](productie/screenshots/33-postgres-tabellen.png)), nieuwe gebruikers krijgen de rol Lezer | |
| Alles wordt gelogd | Gedeeltelijk | `beheer.audit_log`, logboeken van de containers ([results/controle-addit.txt](productie/results/controle-addit.txt)) | Implicit Deny op de FortiGate logt niet (P hoofdstuk 8). |
| Accounts uit dienst direct uit | Niet aangetoond | | Er is geen procedure voor beschreven. |
| AI antwoordt niet uit niet-goedgekeurde inhoud | Gebouwd, niet getest | Code `includes/workflow.php` (indexeren pas bij goedkeuring), T25, T26 | |
| Versleutelde verbindingen | Gerealiseerd | P stap 27 en 31 (Caddy met eigen CA), [results/test-netconnection-https.txt](productie/results/test-netconnection-https.txt), T09 | |

### Definition of Done

| Eis | Status | Bewijs |
|---|---|---|
| Testvraag correct beantwoord | Nog niet getest | T23 (RAG-testplan, 42 vragen) |
| "Ik weet het niet" buiten de context | Nog niet getest | T23, vragen N1 tot en met N4 |
| Bronvermelding bij elk antwoord | Nog niet getest | T24 |
| Databases werken | Gerealiseerd | P stap 29 en 30, T13, T14 |
| Koppeling werkt na een herstart | Nog niet getest | T28 (herstarttest, handboek 5.15) |
| Koppeling snel en stabiel | Nog niet gemeten | |
| Verplichte metadata per pagina | Niet aangetoond | |
| Code in Git met duidelijke commits | Gedeeltelijk | De website staat in deze repository. De backend staat nog niet in deze repository. |
| Architectuurkeuzes in het technisch ontwerp | Gerealiseerd | [TechnischOntwerp.md](TechnischOntwerp.md) |
| Getest op de echte servers | Gerealiseerd | ai-pc (P) en de Jetson (J) |
| Eindgebruiker kan niet publiceren, kenniseigenaar wel | Nog niet getest | T25 |
| Rollen worden gerespecteerd | Nog niet getest | T25, T26 |
| MFA werkt | Gedeeltelijk | P stap 34, T27 |
| HTTPS | Gerealiseerd | T09 |
| Extern alleen via VPN | Gedeeltelijk | Zie de security-eisen |
| Prototype-eisen (admin/admin tot en met instellingen) | Achterhaald | Vervangen door de huidige website |
