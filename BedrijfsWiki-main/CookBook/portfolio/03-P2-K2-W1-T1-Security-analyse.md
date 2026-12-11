# P2-K2-W1-T1 – Security analyse

Dec 8, 2026 · @Yehor

**Status:** Compleet

**Opdracht:** Bouw de bedrijfswiki van de toekomst. Ontwerp, bouw en beveilig een bedrijfswiki voor Addit en Nedinsco die kennis borgt, veilig beheerd wordt en een betrouwbare bron is voor AI.

**Criterium:** De veiligheidsrisico's zijn gevonden en de impact is goed ingeschat.

**User story:** Als projectleider wil ik weten welke veiligheidsrisico's de oude omgeving, de AI-server en de pentestomgeving hebben en hoe erg ze zijn, zodat we de belangrijkste eerst aanpakken.

**Dekt af:** P2-K2-W1 T1 Security analyse

| Acceptatiecriterium | Werkproces | Taak |
| --- | --- | --- |
| De veiligheidsrisico's zijn gevonden en de impact is goed ingeschat. | P2-K2-W1 Geeft security advies en verbetert de security | T1 Security analyse |

**SMART**

- **Specifiek:** Ik analyseer de oude omgeving, de nieuwe AI-server (ai-pc) en de pentestomgeving op de Jetson. Per risico beschrijf ik wat er mis kan gaan en hoe groot de impact is.
- **Meetbaar:** Elk risico heeft een beschrijving, een impact en een vindplaats. De open risico's hebben ook een prioriteit.
- **Acceptabel:** De analyse volgt de security-eisen uit de FIB en werkpakket 4 (Cybersecurity & Privacy) van de opdrachtgever.
- **Realistisch:** Ik heb de documentatie van de oude omgeving en beheertoegang tot de nieuwe servers.
- **Tijdgebonden:** Vóór de livegang: \[invullen: datum\].

**Bewijs: beschrijving**

**Voorbereiding: beleid en afspraken**

Voordat ik ging testen, heb ik het beleid en de afspraken doorgenomen waaraan de beveiliging moet voldoen:

- FIB: eisen en wensen (p. 4), security-eisen (p. 7) en Definition of done (p. 10).
- Challenge Bedrijfswiki: Security & Privacy (p. 2) en werkpakket 4, Cybersecurity & Privacy (p. 5).
- Gesprek 16 oktober: de wensen van de klant, zoals het bewaren van de chatgeschiedenis (p. 1).
- Pentesthandleiding, 2. Regels voor de scheiding (p. 4): de afspraken voor het testen.
- De AVG (zie W2-T2 AVG).

Een SLA of verwerkersovereenkomst is er in dit project niet. Daarom toets ik aan de FIB en aan de projectafspraken.

**Toetsing aan het beleid**

| Eis (bron) | Wat ik aantrof | Voldoet? | Vindplaats |
| --- | --- | --- | --- |
| FIB: de AI heeft geen toegang tot internet of externe API's | vLLM draait alleen op de interne netwerken ai-addit en ai-nedinsco, zonder internet | Ja | Platformkeuzes p. 6 (3.7); Werking p. 12 (8.3) |
| FIB: externe gebruikers alleen via een VPN | De wiki is alleen intern bereikbaar via de FortiGate. Testers kwamen tijdelijk binnen via Tailscale Serve; Tailscale gaat er nog af. Welke VPN externe gebruikers krijgen, is nog niet vastgelegd | Deels | Platformkeuzes p. 2 en p. 10 (3.16); Installatiehandboek p. 68 (5.14) |
| FIB: gebruikers authenticeren met MFA | 2FA met een authenticator-app of e-mailcode werkt. Voor beheerders is het een afspraak; gewone gebruikers zetten het zelf aan, de website dwingt het niet af | Deels (R12) | Werking p. 6 (4.2); Installatiehandboek p. 62 (5.10); Cookbook p. 7 (recept 6) |
| FIB: strenge rechten voor gebruikers | Rollen, toegang per document en een eigen databaserol per onderdeel | Ja; RLS volgt (R7) | Werking p. 8 (5.1, 5.2); Platformkeuzes p. 9 (3.12) |
| FIB: alles wordt gelogd, zodat beheerders zien wie wat deed | Het logboek van de wiki bewaart logins, wijzigingen en beheeracties; de FortiGate en Wazuh loggen het netwerk en de server | Ja | Werking p. 15 (11. Logboeken) |
| FIB: accounts van medewerkers uit dienst direct deactiveren | Recept 11: account uitzetten; de gebruiker wordt direct uitgelogd | Ja | Cookbook p. 8 (recept 11) |
| FIB: de AI antwoordt niet uit content die nog niet is goedgekeurd | Alleen goedgekeurde documenten komen in de zoekindex; de website controleert elke bron opnieuw | Ja | Werking p. 11 (8.1, 8.2) |
| FIB: verbindingen naar de wiki en het beheer zijn versleuteld | HTTPS via Caddy met een eigen rootcertificaat; beheer via SSH. Het rootcertificaat staat nog niet op alle pc's | Deels (R13) | Platformkeuzes p. 10 (3.15); Installatiehandboek p. 61 (5.9) |
| Afspraak: geen wachtwoorden of sleutels in documenten en Git | Alle geheimen staan in KeePassXC; controleer-sleutels.sh toont alleen OK of FOUT | Ja | Platformkeuzes p. 1 en p. 11 (3.18) |
| Afspraak: aanvallen alleen in de gescheiden pentestomgeving, met testgegevens | Na de reset stonden Wi-Fi en het USB-netwerk aan (R11); opgelost in stap 10 | Ja, na herstel | Pentesthandleiding p. 4 (2. Regels voor de scheiding) |

Vijf van de acht security-eisen uit de FIB worden gehaald, drie maar deels: VPN, MFA en HTTPS. Voor MFA en HTTPS staan verbetervoorstellen in W1-T2 (R12 en R13). De keuze voor een VPN moet nog worden vastgelegd.

**Kwetsbaarheden, bedreigingen en oorzaken**

Ik heb in drie omgevingen naar risico's gezocht. De impact heb ik ingeschat op wat er gebeurt als het misgaat: wie erbij kan, welke gegevens geraakt worden en of het beide klanten raakt.

| Nr | Kwetsbaarheid | Bedreiging | Oorzaak | Impact | Niveau | Vindplaats |
| --- | --- | --- | --- | --- | --- | --- |
| R1 | Oude omgeving: standaardaccount admin/admin en wachtwoorden van minimaal 6 tekens | Een aanvaller of nieuwsgierige collega raadt het beheerwachtwoord | De oude backend maakte bij de installatie een standaardaccount aan en eiste maar 6 tekens | Het beheeraccount ziet en wijzigt alle documenten | Kritiek | Technisch ontwerp p. 41 en p. 46 |
| R2 | Oude omgeving: wachtwoorden en sleutels in chats en gedeelde bestanden | Iemand met toegang tot de chat of het bestand gebruikt de sleutels | Er was geen wachtwoordkluis en geen afspraak waar geheimen horen | Toegang tot de oude omgeving en de gegevens van beide klanten | Kritiek | Platformkeuzes p. 11 (3.18) |
| R3 | Oude omgeving: Ollama luisterde op alle netwerkinterfaces (0.0.0.0:11434), zonder inlog | Iemand in het netwerk gebruikt of overbelast het model; zulke servers worden via Shodan gevonden | Ollama stond open zodat de wiki op een andere machine erbij kon; Ollama heeft zelf geen inlog | Iedereen in het netwerk kon het AI-model gebruiken of overbelasten | Hoog | Technisch ontwerp p. 13; Platformkeuzes H7 (bron Cisco) |
| R4 | Nieuwe server: Portainer werkt via de Docker-socket | Een aanvaller raadt of steelt een Portainer-wachtwoord | Portainer heeft de Docker-socket nodig; wie de socket heeft, is feitelijk root | Rootrechten op de hele server | Hoog | Platformkeuzes p. 6 (3.6) |
| R5 | Nieuwe server: Docker omzeilt ufw bij gepubliceerde poorten | Een per ongeluk gepubliceerde poort is bereikbaar in het netwerk | Docker zet eigen firewallregels vóór die van ufw | Een poort kan open staan terwijl de firewall zegt dat hij dicht is | Hoog | Platformkeuzes p. 10 (3.14) |
| R6 | Nieuwe server: een lek bij de ene klant raakt de andere | Een lek of fout bij één klant geeft toegang tot de gegevens van de andere | Gedeelde onderdelen (database, zoekindex, sleutels, netwerk) voor beide klanten | Gegevens van Addit kunnen bij Nedinsco terechtkomen of andersom | Hoog | Platformkeuzes p. 9 (3.13) |
| R7 | Nieuwe server: één databaseaccount voor alle onderdelen | Een lek in één onderdeel leest of wijzigt alle tabellen | Zonder eigen rollen heeft elk onderdeel alle rechten in de database | Alle gegevens van die klant | Midden | Platformkeuzes p. 9 (3.12) |
| R8 | Nieuwe server: gegevens leesbaar bij diefstal of afvoeren van een schijf | Iemand neemt een schijf mee of haalt hem uit het afval | Een standaardinstallatie versleutelt de schijven niet. LUKS lost dat op, maar beschermt niet een draaiende server | Alle gegevens van beide klanten | Midden | Platformkeuzes p. 4 (3.3) |
| R9 | Nieuwe server: er zijn nog geen back-ups | Kapotte schijven, ransomware of een fout van een beheerder | Fase 6 (restic naar de NAS) is uitgesteld | Na een storing of ransomware zijn de gegevens weg | Hoog | Cookbook productie hoofdstuk 8 |
| R10 | Netwerk: regel users-mgmt-DENY op de FortiGate stond op ACCEPT | Een gebruiker of besmette pc in VLAN 30 bereikt het beheernetwerk | De actie van de regel stond verkeerd: ACCEPT in plaats van DENY | Gebruikers in VLAN 30 konden bij het beheernetwerk (VLAN 10) | Hoog | Cookbook productie hoofdstuk 8 |
| R11 | Pentestomgeving: na de reset stonden Wi-Fi en het USB-netwerk aan op de Jetson | Een verbinding buiten de FortiGate om, tussen de pentest en productie of internet | De reset zette de standaarddiensten van de Jetson weer aan | De scheiding met productie is gebroken | Hoog | Cookbook Jetson hoofdstuk 5 en 8 |
| R12 | Wiki: 2FA is niet verplicht voor gewone gebruikers | Een aanvaller logt in met een gestolen of gephisht wachtwoord | De website laat 2FA aan de gebruiker over; alleen voor beheerders is het een afspraak | Toegang tot de documenten van die gebruiker | Midden | FIB p. 7; Werking p. 6 (4.2); Installatiehandboek p. 62 (5.10) |
| R13 | Wiki: het rootcertificaat staat nog niet op alle pc's | Een aanvaller in het netwerk biedt een vals certificaat aan en de gebruiker klikt de waarschuwing weg | Het eigen rootcertificaat van Caddy is nog niet uitgerold | Wachtwoord en documenten van die gebruiker | Midden | Platformkeuzes p. 10 (3.15); Installatiehandboek p. 61 (5.9) |

Het niveau komt uit de risicomatrix in het document W1-T2 Verbetervoorstel. Daar staat per risico ook waarom ik die kans en impact koos. De risico's die nog open staan, staan met prioriteit en advies in de tabel Securityadvies van beide cookbooks.

**Onderwerpen uit de examenopdracht**

De examenopdracht noemt mogelijke onderwerpen (Bijlage 1, p. 7). Deze analyse raakt deze onderwerpen:

| Onderwerp | Waar in deze analyse |
| --- | --- |
| Webserver | HTTPS via Caddy, alleen poort 443 gepubliceerd (R5, R13) |
| Poorten - firewall | FortiGate-regels, ufw, ss en nmap (R5, R10) |
| Sleutels | Geheimen in KeePassXC, API-sleutels per klant, SSH-sleutels (R2) |
| Pentesting | Pentestomgeving op de Jetson (R11) |
| Database | PostgreSQL-rollen en Qdrant per klant (R6, R7) |
| Back-up | restic naar de NAS (R9) |
| Log auditing | Logboek van de wiki, FortiGate-logs en Wazuh (toetsing aan de FIB) |
| Policies en passwords | Wachtwoordbeleid en 2FA (R1, R12) |
| VLAN's en SSH | Eigen VLAN per omgeving, SSH alleen met sleutels (R10, R11) |
| Encryptie | LUKS en HTTPS (R8, R13) |
| Procedures | Recept 11 (medewerker vertrekt) en recept 44 (incident) |
| AVG | Zie W2-T2 AVG |

## Eisen uit de examenopdracht

Uit Examenopdrachten P2-K2, Opdracht 1 (p. 5):

| Eis | Waar in dit document | Gehaald? |
| --- | --- | --- |
| Neem de benodigde beleidsdocumenten door (bijvoorbeeld een SLA of verwerkersovereenkomst) | Bewijs: Voorbereiding | Ja. Een SLA en een verwerkersovereenkomst zijn er niet; daarom toets ik aan de FIB |
| Controleer (een deel van) de beveiliging en toets dit aan het gevoerde beleid | Bewijs: Toetsing aan het beleid | Ja |
| Geef aan welke kwetsbaarheden en bedreigingen er in de oplossing aanwezig zijn | Tabel R1 tot en met R13, kolommen Kwetsbaarheid en Bedreiging | Ja |
| Spoor lekken op en benoem de oorzaken | Kolom Oorzaak; de tools staan in W1-T1 Tools kiezen | Ja |
| Resultaat: overzicht met gevonden kwetsbaarheden | Tabel R1 tot en met R13 | Ja |

## Bijlagen en vindplaats

| Bijlage | Waar | Wat het laat zien |
| --- | --- | --- |
| technisch ontwerp -wiki met ai.docx | p. 13, onder "Nvidia Jetson (Llama) chatbot koppelen aan Wiki (Webserver)" (begint p. 12) | Ollama op 0.0.0.0:11434 |
| technisch ontwerp -wiki met ai.docx | p. 41, "Blok 5: app/security.py aanmaken"; p. 46 (admin/admin, minimaal 6 tekens) | Zwakke wachtwoorden in de oude backend |
| BedrijfsWiki-platformkeuzes.docx | p. 4 (3.3), p. 6 (3.6), p. 9 (3.13), p. 10 (3.14), p. 11 (3.18) | Risico en impact per keuze |
| [CookBook Yehor/productie/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) (GitHub) | Hoofdstuk 5 (Analyse) en 8 (Securityadvies) | Risico's in productie met prioriteit |
| [CookBook Yehor/pentest-jetson/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md) (GitHub) | Hoofdstuk 5 en 8 | Risico's op de Jetson met prioriteit |
| FIB.docx | p. 7 (Security-eisen) | Eisen waaraan de analyse toetst |
| Challenge Bedrijfswiki.pdf | p. 5 (Werkpakket 4) | Eisen van de opdrachtgever |
| BedrijfsWiki-werking.docx | p. 6 (4.2), p. 8 (5.1, 5.2), p. 11 (8.1, 8.2), p. 12 (8.3), p. 15 (11. Logboeken) | Toetsing aan de FIB |
| BedrijfsWiki-installatiehandboek.docx | p. 61 (5.9), p. 62 (5.10), p. 68 (5.14) | Rootcertificaat, 2FA voor beheerders, Tailscale Serve |
| BedrijfsWiki-cookbook.docx (44 recepten) | p. 7 (recept 6), p. 8 (recept 11) | 2FA bij een nieuwe gebruiker; account direct uitzetten |
| BedrijfsWiki-pentestomgeving-Jetson.docx | p. 4 (2. Regels voor de scheiding) | Afspraken voor het testen |
| Gesprek 16 oktober.docx | p. 1 | Wensen van de klant |

Word heeft de paginanummers berekend op 8 december 2026, die van het installatiehandboek op 9 december 2026. Voeg je tekst toe aan een document, controleer de pagina's dan opnieuw.

## Bewijs in GitHub

Elk bewijs hieronder opent met één klik in GitHub, in de map CookBook Yehor van de repository QuintenIT/BedrijfsWiki. Het overzicht van alle criteria staat in [Portfolio.md, criterium 3](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/Portfolio.md#3-w1-t1-security-analyse).

| Bewijs | Waar in GitHub |
| --- | --- |
| Het beleid waaraan ik toets (er is geen SLA en geen verwerkersovereenkomst) | [FIB, hoofdstuk 10 Security-eisen](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/FIB.md#10-security-eisen) |
| Toetsing per eis: gehaald, gedeeltelijk of niet | [FIB, hoofdstuk 15](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/FIB.md#15-van-eis-naar-bewijs) |
| Indicatoren, interpretatie en kwetsbaarheden in productie | [Productie hoofdstuk 5](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md#5-analyse-en-bevindingen) en [hoofdstuk 7](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md#7-resultaten) |
| Kwetsbaarheden op de Jetson | [Pentest hoofdstuk 5](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md#5-analyse-en-bevindingen) en [hoofdstuk 7](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md#7-resultaten) |
| Maatregelen per laag | [Technisch ontwerp, hoofdstuk 10](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/TechnischOntwerp.md#10-beveiligingsmaatregelen-per-laag) |

Basisdocumenten: [FIB](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/FIB.md) · [Technisch ontwerp](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/TechnischOntwerp.md) · [Testrapport](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/Testrapport.md) · [Cookbook productie](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) · [Cookbook pentest](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md)

## Bronnen

### Projectdocumenten

| Document | Bestand |
| --- | --- |
| Technisch ontwerp – wiki met AI | Downloads\\technisch ontwerp -wiki met ai.docx |
| BedrijfsWiki-platformkeuzes | GitHub: [CookBook Yehor/documenten/BedrijfsWiki-platformkeuzes.docx](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/documenten/BedrijfsWiki-platformkeuzes.docx) |
| FIB | GitHub: [CookBook Yehor/documenten/FIB.docx](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/documenten/FIB.docx) |
| Challenge Bedrijfswiki | Downloads\\Challenge Bedrijfswiki.pdf |
| Cookbook productie en cookbook pentestomgeving | GitHub: [CookBook Yehor/productie/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) en [CookBook Yehor/pentest-jetson/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md) |
| BedrijfsWiki-werking en BedrijfsWiki-cookbook | Desktop\\BedrijfsWiki-documentatie\\ |
| BedrijfsWiki-installatiehandboek | GitHub: [CookBook Yehor/documenten/BedrijfsWiki-installatiehandboek.docx](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/documenten/BedrijfsWiki-installatiehandboek.docx) |
| BedrijfsWiki-pentestomgeving-Jetson | GitHub: [CookBook Yehor/documenten/BedrijfsWiki-pentestomgeving-Jetson.docx](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/documenten/BedrijfsWiki-pentestomgeving-Jetson.docx) |
| Gesprek 16 oktober | Downloads\\Gesprek 16 oktober.docx |
| Examenopdrachten P2-K2 (EX\_IT20\_PF8, versie 1v1) | Downloads\\Examenopdrachten\_EX\_IT20\_PF8\_P2-K2\_1v1.docx |

### Externe bronnen

Deze bronnen staan in Platformkeuzes hoofdstuk 7 (p. 15–17).

| Bron | Adres | Onderbouwt |
| --- | --- | --- |
| Cisco: openstaande Ollama-servers gevonden via Shodan | blogs.cisco.com/security/detecting-exposed-llm-servers-shodan-case-study-on-ollama | Risico van de open Ollama |
| The Register en UpGuard: openstaande Ollama-servers | www.theregister.com/2025/09/02/exposed\_ollama\_servers\_insecure\_research/ en www.upguard.com/blog/understanding-and-securing-exposed-ollama-instances | Idem |
| Docker: aanvalsoppervlak van de Docker-daemon | docs.docker.com/engine/security/#docker-daemon-attack-surface | Portainer en de Docker-socket staan gelijk aan root |
| SecureLayer7: wat is de Docker-socket | securelayer7.net/learn/containers/what-is-the-docker-socket | Idem |
| De docker-groep is root | mvysny.github.io/docker-rootless/ | Idem |
| OWASP Docker Security Cheat Sheet | cheatsheetseries.owasp.org/cheatsheets/Docker\_Security\_Cheat\_Sheet.html | Docker omzeilt de firewall bij gepubliceerde poorten |
| Ubuntu: TPM-ontgrendeling van LUKS met Clevis | ubuntu.com/server/docs/how-to/security/tpm-backed-luks-decryption-with-clevis/ | Wat LUKS wel en niet beschermt |
| CIS: netwerksegmentatie naar gevoeligheid | essentialguide.docs.cisecurity.org/en/latest/bp/network\_segmentation.html | Risico als klanten of omgevingen niet gescheiden zijn |

## Wat nog ontbreekt

Het criterium is compleet. Deze punten maken het bewijs sterker:

| Prio | Wat ontbreekt | Wat je doet | Waar het bewijs komt |
| --- | --- | --- | --- |
| 2 | Er is geen SLA of verwerkersovereenkomst | Vraag de opdrachtgever of die er zijn. Zo niet: leg samen reactie- en hersteltijden vast. Die zijn ook nodig voor W2-T2 | Bijlage bij dit document |
| 2 | Drie security-eisen uit de FIB worden maar deels gehaald: VPN, MFA en HTTPS | Voer R12 en R13 uit (W1-T2) en leg vast welke VPN externe gebruikers krijgen | W1-T2 Verbetervoorstel; platformkeuzes |
| 3 | De pentest (fase H) moet de gevonden risico's nog bevestigen of nieuwe vinden | Voer de pentest uit en zet de bevindingen in de tabel H.3 | Pentesthandleiding H.3 en CookBook Yehor/pentest-jetson/scanresultaten/ |
| 3 | Bij Tijdgebonden staat nog \[invullen: datum\] | Vul de datum in | Dit document |
