# P2-K2-W1-T1 – Communicatie

Dec 8, 2026 · @Yehor

**Status:** Gedeeltelijk

**Opdracht:** Bouw de bedrijfswiki van de toekomst. Ontwerp, bouw en beveilig een bedrijfswiki voor Addit en Nedinsco die kennis borgt, veilig beheerd wordt en een betrouwbare bron is voor AI.

**Criterium:** De communicatie is helder en duidelijk.

**User story:** Als projectleider wil ik de securityadviezen begrijpen zonder diepe technische kennis, zodat ik kan beslissen wat er gebeurt.

**Dekt af:** P2-K2-W1 T1 Communicatie

| Acceptatiecriterium | Werkproces | Taak |
| --- | --- | --- |
| De communicatie is helder en duidelijk. | P2-K2-W1 Geeft security advies en verbetert de security | T1 Communicatie |

**SMART**

- **Specifiek:** Ik schrijf voor elke doelgroep een eigen document: beslissers, beheerders en de klant. Elk document gebruikt de taal en het detail dat die lezer nodig heeft.
- **Meetbaar:** Elk advies staat in een document met een reden in één zin. Elke wijziging staat met datum en naam in het versiebeheer.
- **Acceptabel:** De documenten volgen de wensen van de klant uit het gesprek van 16 oktober en de eisen van de opdrachtgever.
- **Realistisch:** De documenten bestaan al en worden bij elke wijziging bijgewerkt.
- **Tijdgebonden:** \[invullen: datum\]

**Bewijs: beschrijving**

Ik communiceer per doelgroep op een andere manier:

| Doelgroep | Wat ze nodig hebben | Hoe ik het geef | Vindplaats |
| --- | --- | --- | --- |
| Beslissers (projectleider, klant) | Wat we kiezen en waarom, zonder details | Eén tabel met alle keuzes en per keuze "waarom, in één zin". Wat nog niet beslist is, staat apart bij de open punten. | Platformkeuzes p. 3 (2. Alle keuzes in één tabel) en p. 14 (6. Open punten) |
| Beheerders | Precies wat ze moeten doen, en hoe ze controleren dat het werkt | Installatiehandboek met een controle na elke stap, en een cookbook met 44 korte recepten voor terugkerende taken | Installatiehandboek; Cookbook 44 recepten |
| Beheerders en docent | Wie wat wanneer heeft gedaan | Versiebeheer met datum, omschrijving en naam | Versiebeheer p. 1 |
| Beslissers en beheerders | Welke risico's er nog zijn en wat eerst moet | Tabel Securityadvies met risico, prioriteit en advies | Cookbook productie en cookbook pentestomgeving, hoofdstuk 8 |
| Klant | Dat hun wensen zijn begrepen | Notities van het gesprek en een samenvatting per mail aan alle betrokkenen | Gesprek 16 oktober p. 1 |

Daarnaast houd ik me aan twee regels. Er staan geen wachtwoorden of sleutels in de documenten (Platformkeuzes p. 1). En menupaden schrijf ik als "A - B", zodat ze in elk programma goed te lezen zijn.

**Bevindingen toelichten**

De bevindingen van de security-analyse leg ik zo uit dat een beslisser kan kiezen. De risicomatrix in W1-T2 laat in één overzicht zien welke risico's het grootst zijn. Per risico staat in één zin waarom ik die kans en impact koos, en welk voorstel erbij hoort. Wat al is opgelost, staat apart van wat nog moet.

**Opzet van de mail aan de opdrachtgever**

Deze mail moet nog worden verstuurd (zie Wat nog ontbreekt). Zet er geen wachtwoorden of sleutels in.

- Onderwerp: Securityadvies BedrijfsWiki, graag uw reactie vóór \[datum\].
- Wat ik heb onderzocht: de oude omgeving, de AI-server en de pentestomgeving, getoetst aan de security-eisen uit de FIB.
- De belangrijkste uitkomst: de twee kritieke risico's zijn opgelost; twee hoge risico's staan nog open (back-ups en een FortiGate-regel).
- Wat ik adviseer en waarom, in één zin per punt, met de risicomatrix erbij.
- De vraag: akkoord met de volgorde, of een andere keuze.
- Bijlagen: W1-T1 Security analyse en W1-T2 Verbetervoorstel.

## Eisen uit de examenopdracht

Uit Examenopdrachten P2-K2, Opdracht 1 (p. 5):

| Eis | Waar in dit document | Gehaald? |
| --- | --- | --- |
| Communiceer je bevindingen met betrokken personen | Bewijs: tabel per doelgroep | Deels: de documenten zijn er, maar er is nog geen bewijs dat de opdrachtgever het advies heeft ontvangen |
| Licht je gemaakte keuzes toe | Platformkeuzes ("waarom, in één zin") en de risicomatrix met onderbouwing (W1-T2) | Ja |
| Resultaat: verslag met instructie | Installatiehandboek en cookbook met 44 recepten | Ja |
| Resultaat: de communicatie met de opdrachtgever (e-mail, opname van een gesprek of observatie van de praktijkbegeleider) | Opzet van de mail; nog niet verstuurd | Nee |

## Bijlagen en vindplaats

| Bijlage | Waar | Wat het laat zien |
| --- | --- | --- |
| BedrijfsWiki-platformkeuzes.docx | p. 1 (inleiding), p. 3, "2. Alle keuzes in één tabel"; p. 14, "6. Open punten" | Communicatie met beslissers |
| BedrijfsWiki-installatiehandboek.docx | Hele document, controle na elke stap | Communicatie met beheerders |
| BedrijfsWiki-cookbook.docx (44 recepten) | Hele document | Korte recepten voor beheerders |
| BedrijfsWiki-versiebeheer.docx | p. 1 | Wie wat wanneer deed |
| [CookBook Yehor/productie/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) en [CookBook Yehor/pentest-jetson/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md) (GitHub) | Hoofdstuk 8 (Securityadvies) | Risico's met prioriteit en advies |
| Gesprek 16 oktober.docx | p. 1 | Afspraken met de klant |

Word heeft de paginanummers berekend op 8 december 2026. Voeg je tekst toe aan een document, controleer de pagina's dan opnieuw.

## Bewijs in GitHub

Elk bewijs hieronder opent met één klik in GitHub, in de map CookBook Yehor van de repository QuintenIT/BedrijfsWiki. Het overzicht van alle criteria staat in [Portfolio.md, criterium 2](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/Portfolio.md#2-w1-t1-communicatie).

| Bewijs | Waar in GitHub |
| --- | --- |
| Keuzes toegelicht, met alternatieven en bronnen | [Technisch ontwerp, hoofdstuk 9](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/TechnischOntwerp.md#9-architectuurkeuzes-met-onderbouwing) |
| Wat de klant vroeg en wat ervan terechtkwam | [FIB, hoofdstuk 15](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/FIB.md#15-van-eis-naar-bewijs) |
| Advies aan de opdrachtgever, met risico en prioriteit | [Productie hoofdstuk 8](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md#8-securityadvies), [pentest hoofdstuk 8](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md#8-securityadvies) |
| Instructie voor beheerders | De [cookbook productie](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) en de [cookbook pentest](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md) |

Basisdocumenten: [FIB](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/FIB.md) · [Technisch ontwerp](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/TechnischOntwerp.md) · [Testrapport](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/Testrapport.md) · [Cookbook productie](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) · [Cookbook pentest](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md)

## Bronnen

### Projectdocumenten

| Document | Bestand |
| --- | --- |
| BedrijfsWiki-platformkeuzes | GitHub: [CookBook Yehor/documenten/BedrijfsWiki-platformkeuzes.docx](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/documenten/BedrijfsWiki-platformkeuzes.docx) |
| BedrijfsWiki-installatiehandboek | GitHub: [CookBook Yehor/documenten/BedrijfsWiki-installatiehandboek.docx](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/documenten/BedrijfsWiki-installatiehandboek.docx) |
| BedrijfsWiki-cookbook en BedrijfsWiki-versiebeheer | Desktop\\BedrijfsWiki-documentatie\\ |
| Gesprek 16 oktober | Downloads\\Gesprek 16 oktober.docx |
| Cookbook productie en cookbook pentestomgeving | GitHub: [CookBook Yehor/productie/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) en [CookBook Yehor/pentest-jetson/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md) |
| Examenopdrachten P2-K2 (EX\_IT20\_PF8, versie 1v1) | Downloads\\Examenopdrachten\_EX\_IT20\_PF8\_P2-K2\_1v1.docx |

Voor dit criterium zijn geen externe bronnen nodig: het bewijs is de communicatie zelf.

## Wat nog ontbreekt

De documenten zijn helder, maar het bewijs dat de bevindingen met de opdrachtgever zijn gecommuniceerd ontbreekt nog. De examenopdracht vraagt dat als resultaat.

| Prio | Wat ontbreekt | Wat je doet | Waar het bewijs komt |
| --- | --- | --- | --- |
| 1 | Er is geen bewijs dat de bevindingen met de opdrachtgever zijn gecommuniceerd | Stuur de mail uit Opzet van de mail, of bespreek het advies en laat de praktijkbegeleider een observatie invullen. Bewaar de mail en het antwoord | Bijlage bij dit document |
| 3 | Bij Tijdgebonden staat nog \[invullen: datum\] | Vul de datum in | Dit document |
