# P2-K2-W1-T1 – Tools kiezen

Dec 8, 2026 · @Yehor

**Status:** Compleet

**Opdracht:** Bouw de bedrijfswiki van de toekomst. Ontwerp, bouw en beveilig een bedrijfswiki voor Addit en Nedinsco die kennis borgt, veilig beheerd wordt en een betrouwbare bron is voor AI.

**Criterium:** De juiste tools zijn gekozen en correct gebruikt.

**User story:** Als beheerder wil ik met de juiste tools aantonen dat de servers veilig zijn ingericht, zodat ik op de uitkomsten kan vertrouwen.

**Dekt af:** P2-K2-W1 T1 Tools kiezen

| Acceptatiecriterium | Werkproces | Taak |
| --- | --- | --- |
| De juiste tools zijn gekozen en correct gebruikt. | P2-K2-W1 Geeft security advies en verbetert de security | T1 Tools kiezen |

**SMART**

- **Specifiek:** Ik kies per securityvraag een tool die het antwoord kan aantonen: netwerkscheiding, open poorten, ongewijzigde code, veilige geheimen en monitoring. Ik gebruik ze op ai-pc, de Jetson en de FortiGate.
- **Meetbaar:** Elke tool heeft een vastgelegde uitkomst, zoals "dicht", "Alles in orde" of gelijke controlegetallen.
- **Acceptabel:** De tools zijn gratis of al aanwezig (FortiGate, Wazuh) en passen bij de security-eisen uit de FIB.
- **Realistisch:** Ik heb beheertoegang tot de FortiGate, ai-pc en de Jetson en heb de tests zelf uitgevoerd.
- **Tijdgebonden:** Vóór de pentest (fase H): \[invullen: datum\].

**Bewijs: beschrijving**

Ik heb de tools gekozen op wat ik wilde aantonen. Per tool staat hieronder waarom ik hem koos, hoe ik hem gebruikte en wat eruit kwam. De letterlijke uitvoer staat in de map results/ van de cookbooks.

| Wat ik wilde aantonen | Tool | Waarom deze tool | Uitkomst | Vindplaats |
| --- | --- | --- | --- | --- |
| Netwerkscheiding tussen de VLAN's | FortiGate-policies met "Log Violation Traffic", Test-NetConnection en een poorttest in bash | Ik test vanaf drie kanten of verkeer echt wordt tegengehouden. De FortiGate logt elke geweigerde poging. | Alles naar binnen gaf "dicht" | Pentesthandleiding p. 15 (A.9); CookBook Yehor/pentest-jetson/results/scheidingstest.txt |
| Welke diensten luisteren | `ss -tulnp` | Laat per poort het proces zien, vóór en na het afsluiten van diensten | Na het afsluiten luistert niets meer op UDP 67 en 5353 | Pentesthandleiding p. 18 (B.1) en p. 24 (B.5); CookBook Yehor/pentest-jetson/results/luisterende-poorten.txt |
| Welke poorten van buiten open zijn | nmap | Kijkt van buitenaf, zoals een aanvaller | Doel: poort 8000 (vLLM) is niet bereikbaar. Uitkomst: \[invullen\] | Installatiehandboek p. 35 (3.7); Cookbook productie stap 22 |
| Code ongewijzigd op de Jetson | SHA-256-controlegetallen (`sha256sum`) | Gelijke getallen op de beheer-pc en de Jetson bewijzen dat de bestanden onderweg niet zijn veranderd | Alle drie de getallen gelijk (7 december) | Pentesthandleiding p. 26–27 (C.1, C.2); Cookbook Jetson stap 17 en 19; results/sha256-pakketten.txt |
| Geheimen veilig bewaren en controleren | KeePassXC en controleer-sleutels.sh | KeePassXC is een versleutelde kluis. Het script toont alleen OK of FOUT, nooit een sleutel. | "Alles in orde" (1 december) | Installatiehandboek p. 11 (0.1); Configuratie p. 13 (5.3); CookBook Yehor/productie/results/controleer-sleutels-addit.txt |
| Aanvallen testen zonder productie te raken | Aparte pentestomgeving op de Jetson in VLAN 70, met een checklist | Productie blijft buiten schot. De checklist dekt XSS, SQL-injectie, CSRF, IDOR, prompt-injectie en HTTPS-headers. | Omgeving klaar; de pentest zelf (fase H) volgt | Pentesthandleiding p. 3 (1), p. 4 (2), p. 45 (H.1, H.2) |
| Wijzigingen op de server zien | Wazuh-agent op ai-pc | Meldt wijzigingen aan bestanden aan monitoring01. Op ai-pc hoeft daarvoor geen poort open. | Meldde op 7 december dat docker.service werd uit- en aangezet (zie W2-T1) | Cookbook productie stap 35 |

De tools vullen elkaar aan. De FortiGate en de poorttest laten zien wat het netwerk tegenhoudt. `ss` en nmap laten zien wat er op de server zelf open staat. De controlegetallen en het sleutelscript laten zien dat code en geheimen kloppen.

**Volgens de afspraken**

Ik heb getest volgens de regels uit de pentesthandleiding (p. 4, 2. Regels voor de scheiding). Aanvallen doe ik alleen vanaf de Jetson in VLAN 70, nooit op productie. Op de Jetson staan alleen testgegevens, en alle geheimen daar zijn nieuw. Bestanden gaan alleen van de beheer-pc naar de Jetson, nooit terug. De scripts tonen nooit een sleutel, alleen OK of FOUT. In productie heb ik alleen gecontroleerd (ss, nmap en controleer-sleutels.sh), niet aangevallen.

## Eisen uit de examenopdracht

Uit Examenopdrachten P2-K2, Opdracht 1 (p. 5):

| Eis | Waar in dit document | Gehaald? |
| --- | --- | --- |
| Zet tools in en voer testen uit om veiligheidslekken en kwetsbaarheden op te sporen | Bewijs: tabel met per tool het doel, de reden en de uitkomst | Ja |
| Benoem de oorzaken | De oorzaken staan in W1-T1 Security analyse, kolom Oorzaak | Ja |
| Werk volgens de bedrijfsafspraken | Volgens de afspraken: de regels uit de pentesthandleiding | Ja |
| Resultaat: overzicht met gevonden kwetsbaarheden | Letterlijke uitvoer in de map results/ van de cookbooks; het overzicht staat in W1-T1 Security analyse | Ja; de uitkomst van nmap ontbreekt nog |

## Bijlagen en vindplaats

| Bijlage | Waar | Wat het laat zien |
| --- | --- | --- |
| BedrijfsWiki-pentestomgeving-Jetson.docx | p. 3 (1), p. 4 (2), p. 15 (A.9), p. 18 (B.1), p. 24 (B.5), p. 26–27 (C.1, C.2), p. 45 (H.1, H.2) | Keuze en gebruik van de tools op de Jetson |
| BedrijfsWiki-installatiehandboek.docx | p. 11 (0.1 Wachtwoordkluis), p. 35 (3.7 Poortscan) | KeePassXC en nmap |
| BedrijfsWiki-configuratie-en-installatie.docx | p. 13, "5.3 Controleren" | controleer-sleutels.sh |
| [CookBook Yehor/pentest-jetson/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md) (GitHub) | Stap 10, 16, 17 en 19; results/scheidingstest.txt, luisterende-poorten.txt, sha256-pakketten.txt | Uitvoer van de tests |
| [CookBook Yehor/productie/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) (GitHub) | Stap 22, 26 en 35; results/controleer-sleutels-addit.txt | nmap, sleutelcontrole en Wazuh |

Word heeft de paginanummers berekend op 8 december 2026, die van het installatiehandboek op 9 december 2026. Voeg je tekst toe aan een document, controleer de pagina's dan opnieuw. De cookbooks in Git hebben geen pagina's; daar staat de stap.

## Bewijs in GitHub

Elk bewijs hieronder opent met één klik in GitHub, in de map CookBook Yehor van de repository QuintenIT/BedrijfsWiki. Het overzicht van alle criteria staat in [Portfolio.md, criterium 1](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/Portfolio.md#1-w1-t1-tools-kiezen).

| Bewijs | Waar in GitHub |
| --- | --- |
| Welke tools ik gebruik en waarvoor | [Cookbook productie, hoofdstuk 3](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md#3-requirements), [cookbook pentest, hoofdstuk 3](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md#3-requirements) |
| Scheidingstest tussen VLAN 70 en de rest (Test-NetConnection, bash) | [Pentest stap 7](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md#stap-7--test-de-scheiding-tussen-vlan-70-en-de-rest-van-het-netwerk), screenshots [12](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/screenshots/12-scheiding-beheerpc.png), [13](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/screenshots/13-scheiding-jetson.png), [14](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/screenshots/14-scheiding-aipc.png), [results/scheidingstest.txt](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/results/scheidingstest.txt) |
| Inventaris en luisterende poorten (ss, systemctl) | [Pentest stap 9](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md#stap-9--analyseer-de-inventaris-van-de-jetson) en [stap 16](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md#stap-16--controleer-de-jetson-na-de-herstart), [15-inventaris](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/screenshots/15-inventaris.png), [results/luisterende-poorten.txt](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/results/luisterende-poorten.txt) |
| Controle van de pakketten (sha256sum) | [Pentest stap 17](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md#stap-17--verifieer-de-bronpakketten-op-de-beheer-pc) en [stap 19](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md#stap-19--verifieer-de-controlegetallen-en-pak-de-pakketten-uit), [results/sha256-pakketten.txt](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/results/sha256-pakketten.txt) |
| Sleutelcontrole (controleer-sleutels.sh) | [Productie stap 26](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md#stap-26--configureer-de-wachtwoorden-en-sleutels-van-addit-51-en-52) en [stap 32](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md#stap-32--configureer-de-omgeving-van-nedinsco-51-tot-en-met-57), [38-nedinsco-controle](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/screenshots/38-nedinsco-controle.png), [results/controleer-sleutels-addit.txt](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/results/controleer-sleutels-addit.txt) |
| SSH, ufw en HTTPS getest | [Productie stap 12](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md#stap-12--configureer-de-accounts-en-ssh-sleutels-16) ([17-ssh-sleutel](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/screenshots/17-ssh-sleutel.png)), [stap 13](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md#stap-13--configureer-de-firewall-ufw-17) ([18-ufw-status](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/screenshots/18-ufw-status.png)), [stap 31](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md#stap-31--configureer-dns-https-vanaf-de-beheer-pc-en-het-rootcertificaat-59) ([results/test-netconnection-https.txt](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/results/test-netconnection-https.txt)) |
| Alle tests met resultaat | [Testrapport, hoofdstuk 1 tot en met 4](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/Testrapport.md) |

Basisdocumenten: [FIB](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/FIB.md) · [Technisch ontwerp](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/TechnischOntwerp.md) · [Testrapport](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/Testrapport.md) · [Cookbook productie](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) · [Cookbook pentest](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md)

## Bronnen

### Projectdocumenten

| Document | Bestand |
| --- | --- |
| BedrijfsWiki-pentestomgeving-Jetson | GitHub: [CookBook Yehor/documenten/BedrijfsWiki-pentestomgeving-Jetson.docx](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/documenten/BedrijfsWiki-pentestomgeving-Jetson.docx) |
| BedrijfsWiki-installatiehandboek | GitHub: [CookBook Yehor/documenten/BedrijfsWiki-installatiehandboek.docx](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/documenten/BedrijfsWiki-installatiehandboek.docx) |
| BedrijfsWiki-configuratie-en-installatie | Desktop\\BedrijfsWiki-documentatie\\ |
| Cookbook productie en cookbook pentestomgeving | GitHub: [CookBook Yehor/productie](https://github.com/QuintenIT/BedrijfsWiki/tree/main/CookBook%20Yehor/productie) en [CookBook Yehor/pentest-jetson](https://github.com/QuintenIT/BedrijfsWiki/tree/main/CookBook%20Yehor/pentest-jetson) (Cookbook.md, results, screenshots) |
| Examenopdrachten P2-K2 (EX\_IT20\_PF8, versie 1v1) | Downloads\\Examenopdrachten\_EX\_IT20\_PF8\_P2-K2\_1v1.docx |

### Externe bronnen

| Bron | Adres | Onderbouwt |
| --- | --- | --- |
| CIS: netwerksegmentatie naar gevoeligheid | essentialguide.docs.cisecurity.org/en/latest/bp/network\_segmentation.html | Testen of de scheiding tussen de VLAN's werkt (Platformkeuzes H7) |
| KeePassXC: gebruikershandleiding | keepassxc.org/docs/KeePassXC\_UserGuide | Keuze voor een wachtwoordkluis (installatiehandboek, Bronnen) |

## Wat nog ontbreekt

Het criterium is compleet. Deze punten maken het bewijs sterker:

| Prio | Wat ontbreekt | Wat je doet | Waar het bewijs komt |
| --- | --- | --- | --- |
| 2 | De uitkomst van de nmap-scan is niet vastgelegd | Draai `nmap -Pn 172.16.60.10` vanaf een kantoor-pc en bewaar de uitvoer | CookBook Yehor/productie/results/ en stap 22 |
| 3 | De pentest zelf (fase H) is nog niet gedaan | Voer de pentest uit vanaf de Jetson en bewaar de uitvoer van de tools | CookBook Yehor/pentest-jetson/scanresultaten/ |
| 3 | Bij Tijdgebonden staat nog \[invullen: datum\] | Vul de datum in | Dit document |
