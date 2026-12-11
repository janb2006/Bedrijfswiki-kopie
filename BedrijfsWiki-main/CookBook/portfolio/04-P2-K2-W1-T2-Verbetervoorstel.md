# P2-K2-W1-T2 – Verbetervoorstel: onderbouwde en haalbare maatregelen

Dec 8, 2026 · @Yehor

**Status:** Compleet

**Opdracht:** Bouw de bedrijfswiki van de toekomst. Ontwerp, bouw en beveilig een bedrijfswiki voor Addit en Nedinsco die kennis borgt, veilig beheerd wordt en een betrouwbare bron is voor AI.

**Criterium:** De verbetervoorstellen zijn goed onderbouwd en haalbaar.

**User story:** Als beheerder wil ik bij elk risico een concrete maatregel met onderbouwing, zodat ik weet wat ik moet doen en waarom.

**Dekt af:** P2-K2-W1 T2 Verbetervoorstel

| Acceptatiecriterium | Werkproces | Taak |
| --- | --- | --- |
| De verbetervoorstellen zijn goed onderbouwd en haalbaar. | P2-K2-W1 Geeft security advies en verbetert de security | T2 Verbetervoorstel |

**SMART**

- **Specifiek:** Ik stel per risico een maatregel voor, met de afweging tegen alternatieven en een bron. Dit staat in de platformkeuzes, het installatiehandboek en het securityadvies in de cookbooks.
- **Meetbaar:** Elke maatregel heeft een reden, een bron en een controle die laat zien dat hij werkt.
- **Acceptabel:** De maatregelen passen bij de security-eisen in de FIB en bij de hardware en het budget van de klant.
- **Realistisch:** Alle maatregelen gebruiken open-source software op Ubuntu en Docker, die ik zelf heb ingesteld en getest.
- **Tijdgebonden:** De voorstellen met prioriteit hoog voer ik uit vóór de livegang: \[invullen: datum\].

**Bewijs: beschrijving**

Ik heb de verbetervoorstellen in drie stappen gemaakt. In de platformkeuzes staat per keuze de reden, wat ik heb afgewogen, waar je op moet letten en de bron. In het installatiehandboek staat de uitvoering, met een controle na elke stap. Wat nog openstaat, staat met risico en prioriteit in het securityadvies van de cookbooks.

| Risico | Maatregel | Onderbouwing | Uitgevoerd? | Vindplaats |
| --- | --- | --- | --- | --- |
| AI-dienst open in het netwerk (oude Ollama) | vLLM alleen op de interne netwerken ai-addit en ai-nedinsco, met API-sleutel en zonder internet | vLLM Security; onderzoek van Cisco naar open Ollama-servers | Ja (stap 21) | Platformkeuzes p. 6 (3.7); Installatiehandboek p. 33–34 (3.3) |
| Portainer geeft rootrechten | Alleen op 127.0.0.1:9443, bereikbaar via een SSH-tunnel, met persoonlijke accounts | Docker: aanvalsoppervlak van de daemon; SecureLayer7 over de Docker-socket | Ja (stap 23) | Platformkeuzes p. 6 (3.6); Installatiehandboek p. 31–33 (3.2) en p. 68 (5.12) |
| Docker omzeilt ufw | Alleen Caddy publiceert poort 443; ufw laat alleen SSH vanaf de beheer-pc toe | OWASP Docker Security Cheat Sheet | Ja (stap 13 en 27) | Platformkeuzes p. 5 (3.5) en p. 10 (3.14); Installatiehandboek p. 25 (1.7) |
| Lek bij de ene klant raakt de andere | Per klant eigen website, backend, PostgreSQL, Qdrant, sleutels en netwerk; scheidingstest | CIS: netwerksegmentatie naar gevoeligheid | Ja (stap 33) | Platformkeuzes p. 9 (3.13); Installatiehandboek p. 50 (5.8) |
| Een app leest gegevens die niet van hem zijn | Eigen databaserol per onderdeel; Row-Level Security als tweede slot | PostgreSQL: GRANT en Row-Level Security | Rollen ja; RLS gepland | Platformkeuzes p. 9 (3.12); Configuratie p. 14 (6.1) |
| Losse schijf leesbaar | LUKS op RAID 1, ontgrendeld via de TPM (Clevis, PCR 7) | Ubuntu: TPM-ontgrendeling met Clevis | LUKS ja; TPM \[invullen\] | Platformkeuzes p. 4 (3.3); Installatiehandboek p. 21 (1.2); TPM: cookbook productie stap 11 |
| Zwakke of geraden wachtwoorden | Minimaal 12 tekens, Argon2id, blokkade na 5 pogingen, 2FA voor beheerders | Bron ontbreekt nog in de documenten | Ja (stap 34) | Werking p. 6 (4.3); Installatiehandboek p. 62 (5.10) |
| Uitgelekte geheimen | Alle geheimen vervangen, in KeePassXC, nooit in Git; controle met controleer-sleutels.sh | Docker Compose: secrets | Ja | Platformkeuzes p. 11 (3.18); Configuratie p. 13 (5.2, 5.3) |
| Gegevens weg na een storing | Elke nacht een versleutelde back-up met restic naar de NAS, 3-2-1-regel, hersteltest | restic-documentatie | Nee, fase 6 uitgesteld | Platformkeuzes p. 10 (3.17); Installatiehandboek p. 70 (fase 6) |
| FortiGate-regels te ruim | users-mgmt-DENY op DENY; source van mgmt-ai-SSH-ALLOW alleen de beheer-pc; eigen DENY-regel met logging | CIS: netwerksegmentatie | Nee | Cookbook productie hoofdstuk 8 |
| 2FA niet verplicht voor gewone gebruikers | 2FA verplicht voor alle gebruikers | FIB p. 7: "Gebruikers moeten zich authenticeren met MFA" | Nee, nieuw voorstel | FIB p. 7; Werking p. 6 (4.2) |

De haalbaarheid heb ik apart getoetst. Platformkeuzes hoofdstuk 4 (p. 12–13) rekent de geheugenverdeling op de videokaart door en geeft een checklist vóór de livegang. Bij meerdere keuzes staat het afgewogen alternatief, zoals pgvector tegenover Qdrant (3.11), Tang tegenover TPM (3.3) en step-ca tegenover Caddy (3.15).

## Risicomatrix

De examenopdracht vraagt een risicomatrix bij de verbetervoorstellen. Ik heb elk risico uit de security-analyse (document W1-T1 Security analyse, R1 tot en met R13) gescoord op kans en impact. Ik scoor de situatie zoals die was vóór de maatregel. De score is kans × impact. Hoe hoger de score, hoe eerder het voorstel aan de beurt is.

**Schaal**

| Score | Kans | Impact |
| --- | --- | --- |
| 1 | Zeldzaam: alleen met fysieke toegang of voorkennis | Klein: één gebruiker, geen gegevens geraakt |
| 2 | Mogelijk: vraagt eerst een extra stap, zoals een inlog of een lek | Merkbaar: wiki of AI tijdelijk uit, geen gegevens weg |
| 3 | Waarschijnlijk: iedereen in het netwerk kan het, zonder extra stap | Groot: gegevens van één klant ingezien, gewijzigd of weg, of de AI voor iedereen onbetrouwbaar |
| 4 | Bijna zeker: gebeurt vanzelf, of aanvallers proberen het standaard | Zeer groot: gegevens van beide klanten, of volledige controle over de server |

Niveau: 1 tot en met 3 is laag, 4 tot en met 6 is midden, 8 en 9 is hoog, 12 tot en met 16 is kritiek. Dit zijn dezelfde vier niveaus als de ernst in de pentesthandleiding (H.3). Zo gebruiken risico's en bevindingen dezelfde schaal.

**Matrix**

| Impact / Kans | 1 Zeldzaam | 2 Mogelijk | 3 Waarschijnlijk | 4 Bijna zeker |
| --- | --- | --- | --- | --- |
| 4 Zeer groot | R8 (4) | R4, R6, R9, R10, R11 (8) | R2 (12) | R1 (16) |
| 3 Groot | – (3) | R7, R12, R13 (6) | R3, R5 (9) | – (12) |
| 2 Merkbaar | – (2) | – (4) | – (6) | – (8) |
| 1 Klein | – (1) | – (2) | – (3) | – (4) |

Groen is laag, geel is midden, oranje is hoog en rood is kritiek. Het getal tussen haakjes is de score van dat vak.

**Score en onderbouwing per risico**

| Nr | Risico | Kans en waarom | Impact en waarom | Score | Verbetervoorstel | Uitgevoerd? |
| --- | --- | --- | --- | --- | --- | --- |
| R1 | Standaardaccount admin/admin en wachtwoorden van minimaal 6 tekens (oude omgeving) | 4: standaardwachtwoorden zijn het eerste wat aanvallers en scanprogramma's proberen | 4: het beheeraccount ziet en wijzigt alle documenten | 16, kritiek | Minimaal 12 tekens, Argon2id, blokkade na 5 pogingen, 2FA voor beheerders; admin/admin werkt niet meer | Ja |
| R2 | Wachtwoorden en sleutels in chats en gedeelde bestanden | 3: wie de chat of het bestand heeft, kan ze direct gebruiken | 4: met de sleutels kom je bij de servers en de gegevens van beide klanten | 12, kritiek | Alle geheimen vervangen, bewaren in KeePassXC, nooit in Git, controle met controleer-sleutels.sh | Ja |
| R3 | AI-dienst open in het netwerk zonder inlog (oude Ollama) | 3: iedereen in het netwerk kan de poort bereiken; zulke servers worden actief gezocht (Cisco) | 3: iedereen kan het model gebruiken, overbelasten of modellen verwijderen; de AI is dan voor alle gebruikers weg of onbetrouwbaar | 9, hoog | vLLM alleen op de interne netwerken per klant, met API-sleutel en zonder internet | Ja |
| R4 | Portainer werkt via de Docker-socket | 2: een aanvaller moet eerst in Portainer inloggen | 4: Portainer geeft rootrechten op de hele server | 8, hoog | Alleen op 127.0.0.1:9443 via een SSH-tunnel, met persoonlijke accounts | Ja |
| R5 | Docker omzeilt ufw bij gepubliceerde poorten | 3: elke gepubliceerde poort staat open, ook als ufw hem dicht lijkt te zetten | 3: een database of de AI van een klant wordt bereikbaar in het netwerk | 9, hoog | Alleen Caddy publiceert poort 443; ufw laat alleen SSH vanaf de beheer-pc toe | Ja |
| R6 | Een lek bij de ene klant raakt de andere | 2: vraagt eerst een lek in de software van één klant | 4: gegevens van beide klanten | 8, hoog | Per klant eigen website, backend, PostgreSQL, Qdrant, sleutels en netwerk; scheidingstest | Ja |
| R7 | Een onderdeel leest gegevens die niet van hem zijn | 2: vraagt eerst een fout of lek in dat onderdeel | 3: alle tabellen van die klant | 6, midden | Eigen databaserol per onderdeel; Row-Level Security als tweede slot | Rollen ja, RLS gepland |
| R8 | Losse schijf leesbaar bij diefstal of afvoeren | 1: vraagt fysieke toegang tot de server of een weggegooide schijf | 4: alle gegevens van beide klanten | 4, midden | LUKS op RAID 1, ontgrendeld via de TPM | LUKS ja, TPM \[invullen\] |
| R9 | Geen back-ups | 2: RAID 1 vangt één kapotte schijf op, maar geen ransomware, fout van een beheerder of twee kapotte schijven | 4: alle gegevens van beide klanten weg | 8, hoog | Elke nacht een versleutelde back-up met restic naar de NAS, 3-2-1-regel, hersteltest | Nee |
| R10 | FortiGate-regel users-mgmt-DENY stond op ACCEPT | 2: een gebruiker moet het beheernetwerk actief opzoeken, en daar staat nog een inlog | 4: vanuit het beheernetwerk bereik je het beheer van alle systemen | 8, hoog | Regel op DENY; bron van mgmt-ai-SSH-ALLOW alleen de beheer-pc; eigen DENY-regel met logging | Nee |
| R11 | Wi-Fi en USB-netwerk aan op de Jetson | 2: vraagt iemand in de buurt of een kabel | 4: aanvalstools kunnen buiten de FortiGate om bij productie | 8, hoog | Wi-Fi uit, diensten uitgezet met systemctl mask, scheidingstest | Ja |
| R12 | 2FA is niet verplicht voor gewone gebruikers | 2: een aanvaller moet eerst een wachtwoord hebben; phishing blijft mogelijk | 3: de documenten waar die gebruiker bij kan | 6, midden | 2FA verplicht voor alle gebruikers, zoals de FIB vraagt | Nee, nieuw voorstel |
| R13 | Rootcertificaat nog niet op alle pc's | 2: vraagt een aanvaller in het netwerk die een vals certificaat aanbiedt | 3: wie de waarschuwing wegklikt, geeft zijn wachtwoord en documenten prijs | 6, midden | Rootcertificaat van Caddy uitrollen naar alle pc's (recept 33) | Nee |

**Wat de matrix laat zien**

- De twee kritieke risico's (R1 en R2) heb ik als eerste aangepakt, bij de overstap naar de nieuwe server.
- Van de hoge risico's staan er nog twee open: back-ups (R9) en de FortiGate-regel (R10). Die hebben nu de hoogste prioriteit, vóór de livegang.
- De middelste risico's (R7, R8, R12 en R13) komen daarna. R12 en R13 komen uit de toetsing aan de FIB (zie W1-T1 Security analyse).
- Na een maatregel daalt vooral de kans. De impact blijft gelijk, want de gegevens blijven even waardevol. Daarom heeft elke maatregel een controle die laat zien dat hij blijft werken.

## Eisen uit de examenopdracht

Uit Examenopdrachten P2-K2, Opdracht 1 (p. 5):

| Eis | Waar in dit document | Gehaald? |
| --- | --- | --- |
| Stel verbetervoorstellen op voor de bestaande situatie | Bewijs: tabel met een maatregel per risico | Ja |
| Maak gebruik van een risicomatrix bij het opstellen van de verbetervoorstellen | Risicomatrix: schaal, matrix en score per risico | Ja |
| Onderbouw je keuzes in de risicomatrix | Tabel Score en onderbouwing: per risico waarom deze kans en deze impact | Ja |
| Resultaat: een verslag inclusief verbetervoorstellen (adviesverslag) | Dit document, samen met W1-T1 Security analyse en hoofdstuk 8 van de cookbooks | Ja |

## Bijlagen en vindplaats

| Bijlage | Waar | Wat het laat zien |
| --- | --- | --- |
| BedrijfsWiki-platformkeuzes.docx | p. 4–11, "3. De keuzes uitgelegd"; p. 12–13, "4. Werkt alles met elkaar samen?"; p. 15–17, "7. Bronnen" | Onderbouwing, afweging, haalbaarheid en bronnen |
| BedrijfsWiki-installatiehandboek.docx | p. 21–27 (fase 1), p. 37–69 (fase 5), p. 95 (Bronnen) | Uitvoering met controle per stap |
| BedrijfsWiki-configuratie-en-installatie.docx | p. 13 (5.2, 5.3), p. 14 (6.1) | Geheimen en databaserollen |
| BedrijfsWiki-werking.docx | p. 6 (4.3), p. 14, "10. Beveiliging in lagen" | Wachtwoordbeleid en overzicht van alle maatregelen per laag |
| [CookBook Yehor/productie/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) (GitHub) | Hoofdstuk 8 (Securityadvies) | Restpunten met risico en prioriteit |
| [CookBook Yehor/pentest-jetson/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md) (GitHub) | Hoofdstuk 8 (Securityadvies) | Restpunten op de Jetson |

Word heeft de paginanummers berekend op 8 december 2026, die van het installatiehandboek op 9 december 2026. Voeg je tekst toe aan een document, controleer de pagina's dan opnieuw.

## Bewijs in GitHub

Elk bewijs hieronder opent met één klik in GitHub, in de map CookBook Yehor van de repository QuintenIT/BedrijfsWiki. Het overzicht van alle criteria staat in [Portfolio.md, criterium 4](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/Portfolio.md#4-w1-t2-verbetervoorstel).

| Bewijs | Waar in GitHub |
| --- | --- |
| Restpunten met risico, prioriteit en maatregel | [Productie hoofdstuk 8](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md#8-securityadvies), [pentest hoofdstuk 8](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md#8-securityadvies) |
| Onderbouwing en haalbaarheid van de maatregelen | [Technisch ontwerp, hoofdstuk 9](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/TechnischOntwerp.md#9-architectuurkeuzes-met-onderbouwing) en [hoofdstuk 13](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/TechnischOntwerp.md#13-afwijkingen-van-het-oorspronkelijke-ontwerp) |
| Uitgevoerde maatregelen tegen de kritieke risico's | Nieuwe sleutels per klant ([productie stap 26](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md#stap-26--configureer-de-wachtwoorden-en-sleutels-van-addit-51-en-52), [38-nedinsco-controle](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/screenshots/38-nedinsco-controle.png)), SSH alleen met sleutels ([stap 12](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md#stap-12--configureer-de-accounts-en-ssh-sleutels-16)), AI zonder open poort ([test T11](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/Testrapport.md#2-netwerk-en-https-productie)) |

Basisdocumenten: [FIB](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/FIB.md) · [Technisch ontwerp](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/TechnischOntwerp.md) · [Testrapport](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/Testrapport.md) · [Cookbook productie](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) · [Cookbook pentest](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md)

## Bronnen

### Projectdocumenten

| Document | Bestand |
| --- | --- |
| BedrijfsWiki-platformkeuzes | GitHub: [CookBook Yehor/documenten/BedrijfsWiki-platformkeuzes.docx](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/documenten/BedrijfsWiki-platformkeuzes.docx) |
| BedrijfsWiki-installatiehandboek | GitHub: [CookBook Yehor/documenten/BedrijfsWiki-installatiehandboek.docx](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/documenten/BedrijfsWiki-installatiehandboek.docx) |
| BedrijfsWiki-werking en BedrijfsWiki-configuratie-en-installatie | Desktop\\BedrijfsWiki-documentatie\\ |
| FIB (security-eisen) | GitHub: [CookBook Yehor/documenten/FIB.docx](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/documenten/FIB.docx) |
| Cookbook productie en cookbook pentestomgeving | GitHub: [CookBook Yehor/productie/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) en [CookBook Yehor/pentest-jetson/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md) |
| Examenopdrachten P2-K2 (EX\_IT20\_PF8, versie 1v1) | Downloads\\Examenopdrachten\_EX\_IT20\_PF8\_P2-K2\_1v1.docx |

### Externe bronnen

Deze bronnen staan in Platformkeuzes hoofdstuk 7 (p. 15–17) en in het installatiehandboek onder Bronnen (p. 95).

| Bron | Adres | Onderbouwt |
| --- | --- | --- |
| vLLM: Security | docs.vllm.ai/en/stable/usage/security/ | vLLM alleen op het interne netwerk |
| Cisco: openstaande Ollama-servers gevonden via Shodan | blogs.cisco.com/security/detecting-exposed-llm-servers-shodan-case-study-on-ollama | Idem |
| Docker: aanvalsoppervlak van de Docker-daemon | docs.docker.com/engine/security/#docker-daemon-attack-surface | Portainer alleen via een SSH-tunnel |
| SecureLayer7: wat is de Docker-socket | securelayer7.net/learn/containers/what-is-the-docker-socket | Idem |
| OWASP Docker Security Cheat Sheet | cheatsheetseries.owasp.org/cheatsheets/Docker\_Security\_Cheat\_Sheet.html | Alleen Caddy publiceert een poort |
| CIS: netwerksegmentatie naar gevoeligheid | essentialguide.docs.cisecurity.org/en/latest/bp/network\_segmentation.html | Scheiding per klant en strakkere FortiGate-regels |
| PostgreSQL: Row-Level Security en GRANT | www.postgresql.org/docs/current/ddl-rowsecurity.html en www.postgresql.org/docs/current/sql-grant.html | Eigen rol per onderdeel, RLS als tweede slot |
| Qdrant: Security | qdrant.tech/documentation/guides/security/ | API-sleutel per klant |
| Ubuntu: TPM-ontgrendeling van LUKS met Clevis | ubuntu.com/server/docs/how-to/security/tpm-backed-luks-decryption-with-clevis/ | LUKS met de TPM |
| Docker Compose: secrets gebruiken | docs.docker.com/compose/how-tos/use-secrets/ | Geheimen als bestand |
| OpenSSH: sshd\_config | man.openbsd.org/sshd\_config | Inloggen alleen met een sleutel |
| restic: documentatie | restic.readthedocs.io/ | Versleutelde back-ups naar de NAS |
| Caddy: lokale HTTPS met eigen CA | caddyserver.com/docs/automatic-https#local-https | HTTPS met een eigen rootcertificaat |
| KeePassXC: gebruikershandleiding | keepassxc.org/docs/KeePassXC\_UserGuide | Wachtwoorden in een kluis |

### Wet- en regelgeving

AVG (Verordening (EU) 2016/679), artikel 32: beveiliging van de verwerking. Bron: eur-lex.europa.eu/eli/reg/2016/679/oj.

## Wat nog ontbreekt

Het criterium is compleet. Deze punten maken het bewijs sterker:

| Prio | Wat ontbreekt | Wat je doet | Waar het bewijs komt |
| --- | --- | --- | --- |
| 1 | Twee hoge risico's uit de matrix zijn nog niet aangepakt: back-ups (R9) en de FortiGate-regel (R10) | Voer ze uit, of zet bij elk een datum en de reden van uitstel | Installatiehandboek fase 6; cookbook productie hoofdstuk 8 |
| 2 | 2FA is niet verplicht voor gewone gebruikers (R12) | Maak 2FA verplicht, of leg vast waarom niet en wie dat besluit | Werking p. 6 (4.2); installatiehandboek |
| 3 | De scores in de matrix zijn mijn eigen inschatting | Bespreek ze met de projectleider of praktijkbegeleider en pas ze aan als jullie samen anders besluiten | Dit document |
| 3 | Geen bron voor het wachtwoordbeleid | Voeg de OWASP Password Storage Cheat Sheet toe (cheatsheetseries.owasp.org/cheatsheets/Password\_Storage\_Cheat\_Sheet.html) | Installatiehandboek, Bronnen |
| 3 | Een paar maatregelen zijn nog niet uitgevoerd: TPM-ontgrendeling bevestigen, Tailscale verwijderen, rootcertificaat uitrollen, back-ups (fase 6), RLS in PostgreSQL | Voer ze uit, of zet bij elk waarom het later komt | Installatiehandboek, cookbook productie |
| 3 | Bij Tijdgebonden staat nog \[invullen: datum\] | Vul de datum van de livegang in | Dit document |
