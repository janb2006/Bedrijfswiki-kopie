# P2-K2-W2-T4 – Informeren

Dec 8, 2026 · @Yehor

**Status:** Ontbreekt

**Opdracht:** Bouw de bedrijfswiki van de toekomst. Ontwerp, bouw en beveilig een bedrijfswiki voor Addit en Nedinsco die kennis borgt, veilig beheerd wordt en een betrouwbare bron is voor AI.

**Criterium:** De juiste betrokken personen en, indien van toepassing, instanties zijn op de hoogte gebracht.

**User story:** Als klant wil ik bij een storing of incident op tijd horen wat er aan de hand is en wat het voor mijn gegevens betekent.

**Dekt af:** P2-K2-W2 T4 Informeren

| Acceptatiecriterium | Werkproces | Taak |
| --- | --- | --- |
| De juiste betrokken personen en, indien van toepassing, instanties zijn op de hoogte gebracht. | P2-K2-W2 Reageert op security incidenten | T4 Informeren |

**SMART**

- **Specifiek:** Ik informeer bij elk incident de mede-beheerder, de projectleider en de klant die het raakt. Ik bepaal of de Autoriteit Persoonsgegevens gemeld moet worden en leg vast waarom wel of niet.
- **Meetbaar:** Per incident staat in het incidentlogboek wie er is geïnformeerd, wanneer en hoe.
- **Acceptabel:** Dit volgt de stap "Meld het" van recept 44 en artikel 33 van de AVG (melden binnen 72 uur).
- **Realistisch:** De betrokkenen zijn bekend en bereikbaar via de vaste kanalen van het project.
- **Tijdgebonden:** Binnen 24 uur na ontdekking, en een datalek met persoonsgegevens binnen 72 uur bij de AP.

**Bewijs: beschrijving**

De aanpak staat in recept 44: informeer de leiding en de functionaris gegevensbescherming. Gaat het om persoonsgegevens, dan meld je het datalek binnen 72 uur bij de Autoriteit Persoonsgegevens. Is een melding niet nodig, dan leg je de reden vast.

Wie ik per incident informeer, wanneer ik escaleer en hoe ik terugkoppel:

| Nr | Incident | Eerste melding aan | Escaleren? | Terugkoppeling na afhandeling | Melding bij de AP? |
| --- | --- | --- | --- | --- | --- |
| I1 | Oude geheimen in chats en gedeelde bestanden | Jan Brouwers (mede-beheerder), de projectleider | Nee, zelf opgelost | Dat alle geheimen zijn vervangen en nu in KeePassXC staan | Hangt af van de persoonsgegevens (zie W2-T2 AVG); reden vastleggen |
| I2 | Qdrant-sleutel van Addit zichtbaar | Jan Brouwers, de projectleider, de contactpersoon van Addit | Nee, zelf oplossen met recept 19 | Dat de sleutel is vervangen en de oude niet meer werkt | Waarschijnlijk niet: Qdrant is alleen intern bereikbaar en de index bevat \[invullen: wel of geen persoonsgegevens\]. Addit beslist; reden vastleggen |
| I3 | GPU van ai-pc weggevallen | Jan Brouwers, de projectleider, de gebruikers van Addit en Nedinsco (AI-chat en zoeken tijdelijk uit) | Ja: naar \[invullen: praktijkbegeleider of projectleider\], en bij een defect naar de leverancier | Dat de AI weer werkt, wat de oorzaak was en wat er is gedaan om herhaling te voorkomen | Nee: er zijn geen gegevens gelekt of verloren |
| I4 | Wazuh-meldingen over Docker | Jan Brouwers (heeft hij dit gedaan?) | Ja, als het onverklaarbaar is: de projectleider, en recept 44 volgen | De uitkomst van het onderzoek | Pas als blijkt dat er gegevens zijn ingezien |

Hoe het project met de klant communiceert, laat de samenvatting van het gesprek van 16 oktober zien: een mail aan alle betrokkenen met de besproken punten.

**Waarom I3 escaleren**

De GPU-uitval kan ik niet zelf oplossen als de oorzaak in de hardware zit: een losse stroomkabel, een PCIe-instelling of een kapotte kaart. Een kaart terugsturen of hardware vervangen valt buiten mijn bevoegdheid en kost geld. Daarom escaleer ik naar \[invullen\], met wat ik al weet en al heb gedaan. Zo blijft de AI niet langer uit dan nodig.

**Opzet van de berichten**

- Eerste melding (binnen 24 uur): wat er is gebeurd, wat het voor de gebruikers betekent, wat ik nu doe en wanneer de volgende update komt.
- Escalatie: wat ik weet, wat ik al heb gedaan, waarom ik escaleer en wat ik nodig heb (een besluit, een monteur of een vervangende kaart).
- Terugkoppeling: dat het is opgelost, wat de oorzaak was, wat er is veranderd en of de gebruiker iets moet doen.

Zet in geen enkel bericht wachtwoorden of sleutels. Bewaar elk bericht en elk antwoord als bijlage bij dit document.

## Eisen uit de examenopdracht

Uit Examenopdrachten P2-K2, Opdracht 2 (p. 6):

| Eis | Waar | Gehaald? |
| --- | --- | --- |
| Breng betrokken personen (en indien van toepassing instanties) op de hoogte | Tabel: kolommen Eerste melding aan en Melding bij de AP | Nee: nog niet gedaan of vastgelegd |
| Escaleer ten minste één incident | I3, en I4 als het onverklaarbaar is | Nee: nog niet gedaan |
| Koppel de afhandeling terug aan de betrokkenen | Kolom Terugkoppeling na afhandeling | Nee: nog niet gedaan |
| Resultaat: de communicatie met betrokken personen en instanties (verslag, e-mail, opname of observatie) | Opzet van de berichten; de mails komen als bijlage | Nee |

## Bijlagen en vindplaats

| Bijlage | Waar | Wat het laat zien |
| --- | --- | --- |
| BedrijfsWiki-cookbook.docx (44 recepten) | p. 21, "Recept 44", stap "Meld het" | Wie je informeert en wanneer |
| Gesprek 16 oktober.docx | p. 1 | Hoe het project met de klant communiceert |
| Incidentlogboek met de meldingen | Nog maken | Wie wanneer is geïnformeerd |
| Mails of berichten aan de betrokkenen | Nog bewaren | Het bewijs van de melding |

Word heeft de paginanummers berekend op 8 december 2026. Voeg je tekst toe aan een document, controleer de pagina's dan opnieuw.

## Bewijs in GitHub

Voor dit criterium staat nog geen bewijs in GitHub. Na het escaleren van I3 komen het incidentlogboek en de berichten (zonder persoonsgegevens) in de map CookBook Yehor; het overzicht staat in [Portfolio.md, criterium 9](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/Portfolio.md#9-w2-t4-informeren).

Basisdocumenten: [FIB](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/FIB.md) · [Technisch ontwerp](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/TechnischOntwerp.md) · [Testrapport](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/Testrapport.md) · [Cookbook productie](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) · [Cookbook pentest](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md)

## Bronnen

### Projectdocumenten

| Document | Bestand |
| --- | --- |
| BedrijfsWiki-cookbook (44 recepten) | Desktop\\BedrijfsWiki-documentatie\\BedrijfsWiki-cookbook.docx |
| Gesprek 16 oktober | Downloads\\Gesprek 16 oktober.docx |
| Examenopdrachten P2-K2 (EX\_IT20\_PF8, versie 1v1) | Downloads\\Examenopdrachten\_EX\_IT20\_PF8\_P2-K2\_1v1.docx |

### Wet- en regelgeving

AVG, Verordening (EU) 2016/679 (eur-lex.europa.eu/eli/reg/2016/679/oj):

- artikel 33: een datalek met persoonsgegevens binnen 72 uur melden bij de Autoriteit Persoonsgegevens, tenzij het waarschijnlijk geen risico oplevert;
- artikel 34: de betrokkenen zelf informeren als het lek waarschijnlijk een hoog risico voor hen oplevert.

## Wat nog ontbreekt

In geen enkel document staat dat iemand over deze incidenten is geïnformeerd. Zonder dat bewijs scoort dit criterium 0.

| Prio | Wat ontbreekt | Wat je doet | Waar het bewijs komt |
| --- | --- | --- | --- |
| 1 | Geen meldingen gedaan of vastgelegd | Informeer per incident de mensen uit de tabel hierboven en bewaar de mails of berichten | Mails als bijlage bij dit document |
| 1 | Geen incident geëscaleerd | Escaleer I3 met een mail volgens Opzet van de berichten; bewaar de mail en het antwoord | Bijlage; kolom Geïnformeerd in het incidentlogboek |
| 1 | Geen terugkoppeling na afhandeling | Stuur na elke oplossing een korte terugkoppeling aan dezelfde mensen | Bijlage; incidentlogboek |
| 1 | Niet vastgelegd wie wanneer is geïnformeerd | Vul per incident de kolom "Geïnformeerd (wie, wanneer)" in | Incidentlogboek (zie W2-T3) |
| 1 | Niet vastgelegd waarom de AP niet gemeld hoeft te worden | Schrijf per incident de reden op, bijvoorbeeld "geen persoonsgegevens geraakt" | Incidentlogboek |
| 2 | Bij de Qdrant-sleutel staat nog \[invullen: wel of geen persoonsgegevens\] | Controleer of de zoekindex van Addit persoonsgegevens bevat | Deze tabel en het incidentlogboek |
