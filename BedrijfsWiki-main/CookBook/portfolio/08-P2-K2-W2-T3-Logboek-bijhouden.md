# P2-K2-W2-T3 – Logboek bijhouden

Dec 8, 2026 · @Yehor

**Status:** Gedeeltelijk

**Opdracht:** Bouw de bedrijfswiki van de toekomst. Ontwerp, bouw en beveilig een bedrijfswiki voor Addit en Nedinsco die kennis borgt, veilig beheerd wordt en een betrouwbare bron is voor AI.

**Criterium:** De incidenten zijn correct en volledig gedocumenteerd.

**User story:** Als beheerder wil ik van elk incident kunnen teruglezen wat er gebeurde, wat we deden en wie het wist, zodat we ervan leren en het kunnen verantwoorden.

**Dekt af:** P2-K2-W2 T3 Logboek bijhouden

| Acceptatiecriterium | Werkproces | Taak |
| --- | --- | --- |
| De incidenten zijn correct en volledig gedocumenteerd. | P2-K2-W2 Reageert op security incidenten | T3 Logboek bijhouden |

**SMART**

- **Specifiek:** Ik houd een incidentlogboek bij met per incident de tijd, de ontdekking, de indeling, de maatregelen, wie er is geïnformeerd en de hertest.
- **Meetbaar:** Elk incident uit W2-T1 staat in het logboek, met alle kolommen ingevuld.
- **Acceptabel:** Het logboek volgt de stap "Leg vast" van recept 44 en de kolommen van de bevindingentabel in de pentesthandleiding (H.3).
- **Realistisch:** De gegevens staan al in de logboeken van de FortiGate, Wazuh, de containers en de wiki.
- **Tijdgebonden:** \[invullen: datum\]

**Bewijs: beschrijving**

De systemen leggen zelf veel vast. Het logboek van de wiki bewaart logins, mislukte en geblokkeerde logins, wijzigingen, DLP-meldingen en beheeracties (Werking p. 15). De FortiGate logt elke geweigerde poging van de Jetson via de regel pentest-intern-DENY. Wazuh meldt wijzigingen aan bestanden op ai-pc.

Daarnaast heb ik zelf drie soorten logboeken bijgehouden:

- **Versiebeheer:** elke wijziging aan de server met datum, omschrijving en naam (Versiebeheer p. 1).
- **Problemen en oplossingen:** in hoofdstuk 6 van beide cookbooks staat per probleem de oorzaak, de oplossing en de controle.
- **Bevindingen van de pentest:** een tabel met nummer, datum, plek, ernst, of het ook voor productie geldt, oplossing en hertest (Pentesthandleiding p. 45). Die vul ik tijdens fase H.

Recept 44 beschrijft hoe je bij een incident de logs bewaart voordat ze worden overschreven. Je slaat de logs van de containers op in /var/backups/bedrijfswiki en exporteert het logboek van de wiki als CSV.

**Voorstel incidentlogboek**

De kolommen, met de incidenten die al bekend zijn:

| Nr | Ontdekt (datum, tijd) | Hoe ontdekt | Omschrijving | Aspect en ernst | Persoonsgegevens? | Maatregelen | Geïnformeerd (wie, wanneer) | Hertest en status |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| I1 | vóór 18-11 | Bij de overstap naar de nieuwe server | Wachtwoorden en sleutels van de oude omgeving in chats en gedeelde bestanden | Vertrouwelijkheid, hoog | \[invullen\] | Alle geheimen vervangen en bewaard in KeePassXC | \[invullen\] | controleer-sleutels.sh: "Alles in orde" (1 december). Opgelost |
| I2 | 30-11 | Eigen controle van schermafbeeldingen | Qdrant-sleutel van Addit zichtbaar op een gedeelde schermafbeelding | Vertrouwelijkheid, midden | \[invullen\] | Sleutel vervangen (recept 19): \[invullen\] | \[invullen\] | \[invullen\] |
| I3 | 07-12, 14:37 | nvidia-smi en de controle van de backend | GPU van ai-pc weggevallen; AI-chat en zoeken uit bij beide klanten | Beschikbaarheid, hoog | Nee | Foutmeldingen bewaard: \[invullen\]; oplossing: \[invullen\] | \[invullen\] | \[invullen\]; geëscaleerd naar \[invullen\] |
| I4 | 07-12, 14:44 | Wazuh (bestandscontrole) | docker.service en docker.socket uit- en weer aangezet | Integriteit, midden | Nog onbekend | Onderzoek met journalctl \_COMM=sudo en last: \[invullen\] | \[invullen\] | \[invullen\] |

Zet dit logboek bij de projectdocumentatie, bijvoorbeeld als CookBook Yehor/incidentlogboek.md in Git. Schrijf er geen sleutels of wachtwoorden in.

**Handelingen per incident (tijdlijn)**

Het logboek hierboven is de samenvatting. De examenopdracht vraagt ook de handelingen zelf. Daarom komt bij elk incident een tijdlijn: wat er wanneer is gedaan, door wie, en met welk resultaat. Voorbeeld voor I3 en I4, met wat nu bekend is:

| Datum en tijd | Handeling | Wie | Resultaat |
| --- | --- | --- | --- |
| 07-12, 14:37 | GPU-fout ontdekt met nvidia-smi | Beheerder (Yehor) | NV\_ERR\_GPU\_IS\_LOST; AI-chat en zoeken uit |
| 07-12, 14:44 | Wazuh meldt een wijziging aan docker.service en docker.socket | Wazuh | Melding op monitoring01 |
| \[invullen\] | Logs bewaard (journalctl -k en nvidia-bug-report.sh) | \[invullen\] | \[invullen\] |
| \[invullen\] | Betrokkenen geïnformeerd (zie W2-T4) | \[invullen\] | \[invullen\] |
| \[invullen\] | Herstart en controle met nvidia-smi en de backend | \[invullen\] | \[invullen\] |
| \[invullen\] | Terugkoppeling aan de betrokkenen | \[invullen\] | \[invullen\] |

## Eisen uit de examenopdracht

Uit Examenopdrachten P2-K2, Opdracht 2 (p. 6):

| Eis | Waar | Gehaald? |
| --- | --- | --- |
| Verwerk je handelingen in een logboek | Voorstel incidentlogboek en tijdlijn per incident | Nee: het logboek is nog niet gemaakt |
| Doe dat conform de procedures van de organisatie | Het logboek volgt recept 44 (stap "Leg vast") en de kolommen van H.3 in de pentesthandleiding | Ja, als opzet |
| Resultaat: logboek (verslag met logboek), met de bedrijfsafspraken | Incidentlogboek met een verwijzing naar recept 44 | Nee |

## Bijlagen en vindplaats

| Bijlage | Waar | Wat het laat zien |
| --- | --- | --- |
| BedrijfsWiki-versiebeheer.docx | p. 1 | Wijzigingen met datum en naam |
| BedrijfsWiki-werking.docx | p. 15, "11. Logboeken" | Wat de systemen zelf vastleggen |
| BedrijfsWiki-pentestomgeving-Jetson.docx | p. 45, "H.3 Bevindingen"; p. 48, "Bijlage A – Rijen voor het versiebeheer" | Logboek voor de pentest |
| BedrijfsWiki-cookbook.docx (44 recepten) | p. 21, "Recept 44", stap "Leg vast" | Logs bewaren bij een incident |
| [CookBook Yehor/productie/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) en [CookBook Yehor/pentest-jetson/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md) (GitHub) | Hoofdstuk 6 (Problemen en troubleshooting) | Problemen met oorzaak, oplossing en controle |
| Incidentlogboek | Nog maken | De echte incidenten |

Word heeft de paginanummers berekend op 8 december 2026. Voeg je tekst toe aan een document, controleer de pagina's dan opnieuw.

## Bewijs in GitHub

Elk bewijs hieronder opent met één klik in GitHub, in de map CookBook Yehor van de repository QuintenIT/BedrijfsWiki. Het overzicht van alle criteria staat in [Portfolio.md, criterium 8](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/Portfolio.md#8-w2-t3-logboek-bijhouden).

| Bewijs | Waar in GitHub |
| --- | --- |
| Handelingen met datum per stap | [Cookbook productie](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) en [cookbook pentest](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md), met de datums in de tabel van [productie stap 5](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md#stap-5--configureer-de-firewallpolicies-op-de-fortigate-03) |
| Problemen met oorzaak, oplossing en controle | [Productie hoofdstuk 6](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md#6-problemen-en-troubleshooting), [pentest hoofdstuk 6](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md#6-problemen-en-troubleshooting) |
| Logboeken van de systemen | [results/controle-addit.txt](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/results/controle-addit.txt), tabel `beheer.audit_log` ([33-postgres-tabellen](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/screenshots/33-postgres-tabellen.png)) |
| Wijzigingen in de documentatie | [Commitgeschiedenis van de map CookBook Yehor](https://github.com/QuintenIT/BedrijfsWiki/commits/main/CookBook%20Yehor) |

Basisdocumenten: [FIB](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/FIB.md) · [Technisch ontwerp](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/TechnischOntwerp.md) · [Testrapport](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/Testrapport.md) · [Cookbook productie](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) · [Cookbook pentest](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md)

## Bronnen

### Projectdocumenten

| Document | Bestand |
| --- | --- |
| BedrijfsWiki-versiebeheer, BedrijfsWiki-werking en BedrijfsWiki-cookbook | Desktop\\BedrijfsWiki-documentatie\\ |
| BedrijfsWiki-pentestomgeving-Jetson | GitHub: [CookBook Yehor/documenten/BedrijfsWiki-pentestomgeving-Jetson.docx](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/documenten/BedrijfsWiki-pentestomgeving-Jetson.docx) |
| Cookbook productie en cookbook pentestomgeving | GitHub: [CookBook Yehor/productie/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) en [CookBook Yehor/pentest-jetson/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md) |
| Examenopdrachten P2-K2 (EX\_IT20\_PF8, versie 1v1) | Downloads\\Examenopdrachten\_EX\_IT20\_PF8\_P2-K2\_1v1.docx |

### Wet- en regelgeving

AVG, Verordening (EU) 2016/679, artikel 33 lid 5: de verwerkingsverantwoordelijke documenteert elk datalek, met de feiten, de gevolgen en de genomen maatregelen. Bron: eur-lex.europa.eu/eli/reg/2016/679/oj.

## Wat nog ontbreekt

Zonder een incidentlogboek met de echte incidenten scoort dit criterium nu 0.

| Prio | Wat ontbreekt | Wat je doet | Waar het bewijs komt |
| --- | --- | --- | --- |
| 1 | Er is geen incidentlogboek | Maak het logboek en zet de vier incidenten erin (I1 tot en met I4) | CookBook Yehor/incidentlogboek.md in de repo |
| 1 | Er is geen tijdlijn met handelingen per incident | Schrijf per incident op wat je wanneer deed, door wie, met het resultaat | Incidentlogboek |
| 1 | De kolommen Maatregelen, Geïnformeerd en Hertest staan op \[invullen\] | Vul ze in zodra de oplossing en de melding klaar zijn | Incidentlogboek |
| 2 | De GPU- en Wazuh-incidenten staan nog niet in hoofdstuk 6 van het cookbook productie | Voeg ze toe met oorzaak, oplossing en controle | CookBook Yehor/productie/Cookbook.md, hoofdstuk 6 |
