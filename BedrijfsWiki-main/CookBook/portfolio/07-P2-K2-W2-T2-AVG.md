# P2-K2-W2-T2 – AVG

Dec 8, 2026 · @Yehor

**Status:** Gedeeltelijk

**Opdracht:** Bouw de bedrijfswiki van de toekomst. Ontwerp, bouw en beveilig een bedrijfswiki voor Addit en Nedinsco die kennis borgt, veilig beheerd wordt en een betrouwbare bron is voor AI.

**Criterium:** De student handelt conform AVG-wetgeving.

**User story:** Als medewerker van Addit of Nedinsco wil ik dat mijn persoonsgegevens beschermd zijn, zodat ik de wiki en de AI veilig kan gebruiken.

**Dekt af:** P2-K2-W2 T2 AVG

| Acceptatiecriterium | Werkproces | Taak |
| --- | --- | --- |
| De student handelt conform AVG-wetgeving. | P2-K2-W2 Reageert op security incidenten | T2 AVG |

**SMART**

- **Specifiek:** Ik pas de AVG toe in ontwerp, bouw en test: gegevens blijven lokaal, er wordt zo weinig mogelijk vastgelegd, toegang is per document geregeld en bij tests gebruik ik geen echte persoonsgegevens.
- **Meetbaar:** Elke maatregel staat in een document, met het AVG-artikel waar hij bij hoort.
- **Acceptabel:** De maatregelen volgen de eisen van de klant (FIB) en van de opdrachtgever (Challenge Bedrijfswiki).
- **Realistisch:** De maatregelen zitten in de software en in de werkafspraken van het project.
- **Tijdgebonden:** Vóór de livegang: \[invullen: datum\].

**Bewijs: beschrijving**

De AVG vraagt passende technische en organisatorische maatregelen (artikel 32) en privacy vanaf het ontwerp (artikel 25). Zo heb ik dat in het project toegepast:

| Maatregel | Wat het inhoudt | AVG-artikel | Vindplaats |
| --- | --- | --- | --- |
| Lokaal en zonder cloud | Alle gegevens en de AI blijven op de eigen server; de AI heeft geen internet. Dit was een eis van de klant en van de opdrachtgever. | 25, 32 | FIB p. 4 en p. 7; Challenge Bedrijfswiki p. 2 |
| Gegevens die niet in de wiki horen | Bij opslaan zoekt de DLP-controle naar BSN's, IBAN's, creditcardnummers, wachtwoorden, salaris en medische termen. De opdrachtgever wil personeelsdossiers, medische gegevens en salarissen niet in de wiki. | 5, 25 | Werking p. 9 (6.1); Challenge p. 5 |
| Zo weinig mogelijk vastleggen | De vragen aan de AI komen niet in het logboek van de backend (LOG\_QUESTIONS=0) | 5, 25 | Werking p. 12 (8.3) |
| Toegang per document | Vertrouwelijke documenten zijn alleen zichtbaar voor de gekozen afdelingen en gebruikers, ook in de AI-antwoorden | 32 | Werking p. 8 (5.2) |
| Alleen testgegevens bij de pentest | Op de Jetson komen alleen testaccounts en verzonnen pagina's | 5, 32 | Pentesthandleiding p. 4 (regel 7) en p. 42 (F.3, F.4) |
| Geen persoonsgegevens of geheimen in de documentatie | Ik heb schermafbeeldingen gecontroleerd voordat ik ze gebruikte. Een schermafbeelding met een sleutel heb ik weggelaten. | 32 | Platformkeuzes p. 1 (inleiding) |
| Datalek melden | Een datalek met persoonsgegevens meld je binnen 72 uur bij de Autoriteit Persoonsgegevens | 33 | Cookbook 44 recepten p. 21 (Recept 44) |

**AVG bij de afhandeling van de incidenten**

De examenopdracht vraagt dat ik bij de incidenten volgens de AVG werk. Per incident bepaal ik of er persoonsgegevens zijn geraakt en of een melding bij de Autoriteit Persoonsgegevens (AP) nodig is. Die afweging leg ik altijd vast, ook als er niet gemeld hoeft te worden (artikel 33 lid 5).

| Nr | Incident | Persoonsgegevens geraakt? | Melden bij de AP (artikel 33)? | Wat ik deed volgens de AVG |
| --- | --- | --- | --- | --- |
| I1 | Oude geheimen in chats en gedeelde bestanden | \[invullen: bevatte de oude wiki persoonsgegevens?\] | Alleen als er persoonsgegevens zijn ingezien en dat een risico oplevert; reden vastleggen | Alle geheimen vervangen, zodat niemand er nog mee binnenkomt (artikel 32) |
| I2 | Qdrant-sleutel van Addit zichtbaar | \[invullen: bevat de zoekindex van Addit persoonsgegevens?\] | Waarschijnlijk niet: Qdrant is niet gepubliceerd en er is geen aanwijzing van misbruik. Addit beslist; ik lever de feiten | De schermafbeelding niet in de documentatie gebruikt; sleutel vervangen (artikel 32); afweging vastgelegd (artikel 33 lid 5) |
| I3 | GPU van ai-pc weggevallen | Nee: database en zoekindex in orde, niets verloren of ingezien | Nee: tijdelijk geen AI is geen verlies van persoonsgegevens | Vastgelegd dat er geen gegevens verloren zijn |
| I4 | Wazuh: docker.service en docker.socket gewijzigd | Nog onbekend, tot het onderzoek klaar is | Blijkt het een inbraak, dan binnen 72 uur na ontdekking beslissen over een melding | Logs bewaard voor het onderzoek, niet langer dan nodig (artikel 5) |

**Wie meldt wat.** Addit en Nedinsco zijn de verwerkingsverantwoordelijken: zij beslissen of een datalek bij de AP wordt gemeld (artikel 33 lid 1). Het beheerteam is verwerker. Wij melden een datalek zonder onredelijke vertraging aan de klant (artikel 33 lid 2) en leveren de feiten: wat er gebeurde, welke gegevens en wat we hebben gedaan. Die afspraken horen in een verwerkersovereenkomst (artikel 28); die is er nog niet.

## Eisen uit de examenopdracht

Uit Examenopdrachten P2-K2, Opdracht 2 (p. 6):

| Eis | Waar | Gehaald? |
| --- | --- | --- |
| Werk volgens de AVG-wetgeving | Maatregelen in ontwerp en bouw (artikel 5, 25 en 32); per incident de afweging over persoonsgegevens en melding (artikel 33) | Deels: bij I1 en I2 staat nog niet of er persoonsgegevens zijn geraakt; register, DPIA en verwerkersovereenkomst ontbreken |

## Bijlagen en vindplaats

| Bijlage | Waar | Wat het laat zien |
| --- | --- | --- |
| BedrijfsWiki-werking.docx | p. 8 (5.2), p. 9 (6.1), p. 12 (8.3), p. 15 (11. Logboeken) | AVG-maatregelen in de wiki |
| FIB.docx | p. 4 (Eisen en wensen), p. 7 (Security-eisen) | Eisen van de klant |
| Challenge Bedrijfswiki.pdf | p. 2 (Security & Privacy), p. 5 (Werkpakket 4) | Eisen van de opdrachtgever |
| BedrijfsWiki-pentestomgeving-Jetson.docx | p. 4 (2. Regels voor de scheiding), p. 42 (F.3, F.4) | Alleen testgegevens |
| BedrijfsWiki-platformkeuzes.docx | p. 1 (inleiding) | Geen geheimen in documenten |
| BedrijfsWiki-cookbook.docx (44 recepten) | p. 21 (Recept 44) | Datalek melden |
| Gesprek 16 oktober.docx | p. 1 | Wens van de klant over de chatgeschiedenis |

Word heeft de paginanummers berekend op 8 december 2026. Voeg je tekst toe aan een document, controleer de pagina's dan opnieuw.

## Bewijs in GitHub

Elk bewijs hieronder opent met één klik in GitHub, in de map CookBook Yehor van de repository QuintenIT/BedrijfsWiki. Het overzicht van alle criteria staat in [Portfolio.md, criterium 7](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/Portfolio.md#7-w2-t2-avg).

| Bewijs | Waar in GitHub |
| --- | --- |
| Privacy by design: scheiding per klant, rechten per rol en per document | [Technisch ontwerp, hoofdstuk 7](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/TechnischOntwerp.md#7-data-rechten-en-scheiding-van-de-klanten) |
| Beveiliging van de verwerking (artikel 32) | [Technisch ontwerp, hoofdstuk 10](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/TechnischOntwerp.md#10-beveiligingsmaatregelen-per-laag), versleutelde schijven ([15-raid-lsblk](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/screenshots/15-raid-lsblk.png)) |
| Data blijft lokaal; de AI heeft geen internet | [Test T11](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/Testrapport.md#2-netwerk-en-https-productie), [ai/compose.yaml](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/configs/BedrijfsWiki-installatie/ai/compose.yaml) |
| Alleen testgegevens op de pentestomgeving | [Technisch ontwerp, hoofdstuk 11](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/TechnischOntwerp.md#11-pentestomgeving-op-de-jetson) |
| Geen geheimen of persoonsgegevens in Git | [README van de map CookBook Yehor](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/README.md) |

Basisdocumenten: [FIB](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/FIB.md) · [Technisch ontwerp](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/TechnischOntwerp.md) · [Testrapport](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/Testrapport.md) · [Cookbook productie](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) · [Cookbook pentest](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md)

## Bronnen

### Projectdocumenten

| Document | Bestand |
| --- | --- |
| BedrijfsWiki-werking en BedrijfsWiki-cookbook | Desktop\\BedrijfsWiki-documentatie\\ |
| BedrijfsWiki-pentestomgeving-Jetson | GitHub: [CookBook Yehor/documenten/BedrijfsWiki-pentestomgeving-Jetson.docx](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/documenten/BedrijfsWiki-pentestomgeving-Jetson.docx) |
| BedrijfsWiki-platformkeuzes | GitHub: [CookBook Yehor/documenten/BedrijfsWiki-platformkeuzes.docx](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/documenten/BedrijfsWiki-platformkeuzes.docx) |
| FIB | GitHub: [CookBook Yehor/documenten/FIB.docx](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/documenten/FIB.docx) |
| Challenge Bedrijfswiki | Downloads\\Challenge Bedrijfswiki.pdf |
| Gesprek 16 oktober | Downloads\\Gesprek 16 oktober.docx |
| Examenopdrachten P2-K2 (EX\_IT20\_PF8, versie 1v1) | Downloads\\Examenopdrachten\_EX\_IT20\_PF8\_P2-K2\_1v1.docx |

### Wet- en regelgeving

AVG, Verordening (EU) 2016/679 (eur-lex.europa.eu/eli/reg/2016/679/oj):

- artikel 5, lid 1c en 1e: minimale gegevensverwerking en opslagbeperking;
- artikel 25: gegevensbescherming door ontwerp en standaardinstellingen;
- artikel 28: afspraken tussen verwerkingsverantwoordelijke en verwerker (verwerkersovereenkomst);
- artikel 30: register van verwerkingsactiviteiten;
- artikel 32: beveiliging van de verwerking;
- artikel 33: datalek melden bij de Autoriteit Persoonsgegevens (lid 1), de verwerker meldt aan de verwerkingsverantwoordelijke (lid 2), elk datalek documenteren (lid 5);
- artikel 35: gegevensbeschermingseffectbeoordeling (DPIA).

## Wat nog ontbreekt

| Prio | Wat ontbreekt | Wat je doet | Waar het bewijs komt |
| --- | --- | --- | --- |
| 1 | Bij I1 en I2 staat nog niet of er persoonsgegevens zijn geraakt | Kijk wat de oude wiki en de zoekindex van Addit bevatten, en schrijf per incident de afweging op | Dit document en het incidentlogboek |
| 2 | Er is geen verwerkersovereenkomst (artikel 28) | Vraag de opdrachtgever of die er is, of stel er een op met de afspraken over melden | Bijlage bij dit document |
| 2 | Er is geen verwerkingsregister | Maak een kort register (artikel 30): welke persoonsgegevens, waarom, hoe lang, wie erbij kan | Nieuw document, bijvoorbeeld docs\\avg-register.md |
| 2 | Er is geen afweging of een DPIA nodig is | Schrijf op waarom een DPIA wel of niet nodig is (artikel 35) | Hetzelfde document |
| 2 | Het websitelog wordt "blijvend" bewaard (Werking p. 15). Dat botst met opslagbeperking (artikel 5) | Kies een bewaartermijn en stel die in | Installatiehandboek en configuratie |
| 2 | De bewaartermijn van de chatgeschiedenis is niet vastgelegd. De klant vroeg om verwijderen na 24 uur of een wisknop (gesprek 16 oktober) | Bouw of documenteer de keuze | Werking-document en installatiehandboek |
