# P2-K2-W2-T1 – Security incidenten analyseren en indelen

Dec 8, 2026 · @Yehor

**Status:** Gedeeltelijk

**Opdracht:** Bouw de bedrijfswiki van de toekomst. Ontwerp, bouw en beveilig een bedrijfswiki voor Addit en Nedinsco die kennis borgt, veilig beheerd wordt en een betrouwbare bron is voor AI.

**Criterium:** De security incidenten zijn correct geanalyseerd en ingedeeld.

**User story:** Als beheerder wil ik dat elk beveiligingsincident wordt onderzocht en ingedeeld naar soort en ernst, zodat we eerst de belangrijkste aanpakken.

**Dekt af:** P2-K2-W2 T1 Security incidenten

| Acceptatiecriterium | Werkproces | Taak |
| --- | --- | --- |
| De security incidenten zijn correct geanalyseerd en ingedeeld. | P2-K2-W2 Reageert op security incidenten | T1 Security incidenten |

**SMART**

- **Specifiek:** Ik analyseer elk incident in de omgevingen van BedrijfsWiki: wat er gebeurde, de oorzaak en de gevolgen. Ik deel het in naar het geraakte aspect (beschikbaarheid, integriteit, vertrouwelijkheid) en naar ernst (laag, midden, hoog of kritiek).
- **Meetbaar:** Elk incident heeft een datum, een omschrijving, een indeling en een maatregel.
- **Acceptabel:** De indeling volgt de schaal van de pentesthandleiding (H.3) en de stappen van recept 44 in het cookbook.
- **Realistisch:** De gegevens komen uit mijn eigen controles, de FortiGate, Wazuh en de logboeken van de containers.
- **Tijdgebonden:** \[invullen: datum\]

**Bewijs: beschrijving**

Voor incidenten heb ik een vaste aanpak geschreven: recept 44, "Vermoeden van misbruik of een lek". De stappen zijn: schade beperken, logs vastleggen, de toegang afsluiten, melden en ervan leren. Een incident is pas klaar als de oorzaak is verholpen, de geheimen zijn vervangen en de melding is gedaan of met reden niet nodig bevonden.

Tijdens het project heb ik deze incidenten en kwetsbaarheden ingedeeld:

| Datum | Incident | Aspect | Ernst | Analyse | Vastgelegd in |
| --- | --- | --- | --- | --- | --- |
| vóór 18-11 | Wachtwoorden en sleutels van de oude omgeving stonden in chats en gedeelde bestanden | Vertrouwelijkheid | Hoog | Iedereen met die chats kon bij de oude omgeving. Maatregel: alle geheimen vervangen bij de overstap. | Platformkeuzes p. 11 (3.18) |
| 30-11 | De Qdrant-sleutel van Addit stond zichtbaar op een gedeelde schermafbeelding | Vertrouwelijkheid | Midden | Qdrant heeft geen gepubliceerde poort en is alleen bereikbaar via het interne netwerk van Addit. Misbruik vraagt dus eerst toegang tot de server. Maatregel: sleutel vervangen (recept 19). | Nog niet vastgelegd |
| 07-12 | De GPU van ai-pc viel weg; AI-chat en zoeken lagen plat bij beide klanten | Beschikbaarheid | Hoog | De driver meldde dat de GPU verloren was. Er was sinds 25 november geen update van driver of kernel. Database en zoekindex bleven in orde, dus er zijn geen gegevens verloren. | Nog niet vastgelegd |
| 07-12 | Wazuh meldde dat docker.service en docker.socket werden uit- en aangezet | Integriteit | Midden tot het onderzoek klaar is | Het patroon past bij een beheeractie of een herinstallatie van Docker, maar ook bij een aanvaller die iets vastzet. Onderzoek wie dit deed: \[invullen\]. | Nog niet vastgelegd |
| \[invullen\] | Regel users-mgmt-DENY op de FortiGate stond op ACCEPT | Vertrouwelijkheid (kwetsbaarheid) | Hoog | Gebruikers in VLAN 30 konden bij het beheernetwerk (VLAN 10). | Cookbook productie hoofdstuk 7 en 8 |
| \[invullen\] | Op de Jetson stonden na de reset Wi-Fi, het USB-netwerk en avahi aan | Vertrouwelijkheid (kwetsbaarheid) | Hoog | Een verbinding buiten de FortiGate om breekt de scheiding met productie. Opgelost in stap 10. | Cookbook Jetson hoofdstuk 5, 6 en 8 |
| 01-12 | HTTPS vanaf de beheer-pc gaf een time-out | Geen incident | – | De firewall deed wat hij moest doen: er was nog geen regel voor HTTPS vanuit VLAN 10. | Cookbook productie hoofdstuk 6 |

De laatste rij laat zien dat ik ook bepaal wanneer iets geen security-incident is. Een time-out zonder weigering wijst op een firewall die verkeer stil tegenhoudt. Dat was hier de bedoeling.

**Potentie en omvang**

Van de vier echte incidenten (I1 tot en met I4) heb ik ingeschat wat er nu geraakt is (omvang) en wat er had kunnen gebeuren (potentie). De kwetsbaarheden uit de tabel hierboven tellen hier niet mee: die zijn gevonden voordat er iets misging.

| Nr | Incident | Onderwerp (examenopdracht) | Omvang: wat is geraakt | Potentie: wat had kunnen gebeuren | Afhandeling |
| --- | --- | --- | --- | --- | --- |
| I1 | Oude geheimen in chats en gedeelde bestanden (vóór 18-11) | Sleutels | Alle wachtwoorden en sleutels van de oude omgeving. Niet bekend of iemand ze heeft gebruikt | Volledige toegang tot de oude omgeving en de documenten van beide klanten | Opgelost: alle geheimen vervangen; controleer-sleutels.sh gaf "Alles in orde" (1 december) |
| I2 | Qdrant-sleutel van Addit zichtbaar op een schermafbeelding (30-11) | Sleutels | Eén sleutel van één klant. Nedinsco heeft een eigen sleutel en is niet geraakt | Wie ook toegang krijgt tot het interne netwerk van Addit op de server, kan de zoekindex van Addit lezen, wijzigen of wissen | Oplossen met recept 19: \[invullen\] |
| I3 | GPU van ai-pc weggevallen (07-12, 14:37) | Webserver en redundantie (beschikbaarheid) | AI-chat en zoeken uit bij beide klanten. Database en zoekindex in orde, geen gegevens verloren | Bij een hardwaredefect blijft de AI dagen uit: er is maar één GPU en geen reserve | Escaleren: de oorzaak ligt mogelijk in de hardware (zie W2-T4 Informeren) |
| I4 | Wazuh: docker.service en docker.socket uit- en aangezet (07-12, 14:44) | Log auditing | Twee systemd-onderdelen op ai-pc gewijzigd. Geen aanwijzing dat gegevens zijn ingezien | Was het een aanvaller, dan heeft hij rootrechten op ai-pc en dus toegang tot de gegevens van beide klanten | Onderzoeken. Verklaarbaar: opgelost. Onverklaarbaar: escaleren volgens recept 44 |

I3 en I4 vielen zeven minuten na elkaar. Een mogelijke verklaring is dat Docker is herstart tijdens het herstel van de GPU. Dat moet het onderzoek van I4 bevestigen; tot dan blijft I4 op midden.

## Eisen uit de examenopdracht

Uit Examenopdrachten P2-K2, Opdracht 2 (p. 6) en Bijlage 1 (p. 7):

| Eis | Waar | Gehaald? |
| --- | --- | --- |
| Detecteer en analyseer ten minste drie security-incidenten | Vier incidenten (I1 tot en met I4), met aspect, ernst en analyse | Ja |
| De incidenten gaan over een onderwerp uit opdracht 1 | Kolom Onderwerp: sleutels, webserver en redundantie, log auditing | Ja |
| Schat de potentie en omvang van het incident in | Tabel Potentie en omvang | Ja |
| Los ten minste twee incidenten op | I1 is opgelost; I2 en I4 nog niet (zie W2-T2 Technische oplossingen) | Nog niet: 1 van 2 |
| Escaleer ten minste één incident | I3 wordt geëscaleerd (zie W2-T4 Informeren) | Nog niet |
| Indicatief drie uur per incident om op te lossen en te documenteren | Analyse, oplossing en logboek per incident | Deels: I2, I3 en I4 zijn nog niet volledig gedocumenteerd |

## Bijlagen en vindplaats

| Bijlage | Waar | Wat het laat zien |
| --- | --- | --- |
| BedrijfsWiki-cookbook.docx (44 recepten) | p. 21, "Recept 44. Vermoeden van misbruik of een lek"; p. 10, "Recept 19. Qdrant-sleutel vervangen" | Aanpak van incidenten |
| BedrijfsWiki-pentestomgeving-Jetson.docx | p. 45, "H.3 Bevindingen" | Indeling naar ernst |
| BedrijfsWiki-platformkeuzes.docx | p. 11, "3.18 Geheimen en documentatie" | Incident met de oude geheimen |
| [CookBook Yehor/productie/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) (GitHub) | Hoofdstuk 5 (Indicatoren en interpretatie), 6 en 8 | Analyse van de bevindingen in productie |
| [CookBook Yehor/pentest-jetson/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md) (GitHub) | Hoofdstuk 5, 6 en 8 | Analyse van de bevindingen op de Jetson |
| Schermafbeelding van de Wazuh-meldingen (7 december) | Nog toevoegen | Melding over docker.service en docker.socket |

Word heeft de paginanummers berekend op 8 december 2026. Voeg je tekst toe aan een document, controleer de pagina's dan opnieuw.

## Bewijs in GitHub

Elk bewijs hieronder opent met één klik in GitHub, in de map CookBook Yehor van de repository QuintenIT/BedrijfsWiki. Het overzicht van alle criteria staat in [Portfolio.md, criterium 5](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/Portfolio.md#5-w2-t1-security-incidenten).

| Bewijs | Waar in GitHub |
| --- | --- |
| Indicatoren en analyse van wat er misging | [Productie hoofdstuk 5](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md#5-analyse-en-bevindingen) (Indicatoren en Interpretatie) |
| Fout in de sleutels van Nedinsco gedetecteerd | [Productie stap 32](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md#stap-32--configureer-de-omgeving-van-nedinsco-51-tot-en-met-57), [results/controleer-sleutels-nedinsco-fout.txt](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/results/controleer-sleutels-nedinsco-fout.txt) |
| Problemen met oorzaak | [Productie hoofdstuk 6](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md#6-problemen-en-troubleshooting), [pentest hoofdstuk 6](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md#6-problemen-en-troubleshooting) |

Basisdocumenten: [FIB](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/FIB.md) · [Technisch ontwerp](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/TechnischOntwerp.md) · [Testrapport](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/Testrapport.md) · [Cookbook productie](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) · [Cookbook pentest](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md)

## Bronnen

### Projectdocumenten

| Document | Bestand |
| --- | --- |
| BedrijfsWiki-cookbook (44 recepten) | Desktop\\BedrijfsWiki-documentatie\\BedrijfsWiki-cookbook.docx |
| BedrijfsWiki-pentestomgeving-Jetson | GitHub: [CookBook Yehor/documenten/BedrijfsWiki-pentestomgeving-Jetson.docx](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/documenten/BedrijfsWiki-pentestomgeving-Jetson.docx) |
| BedrijfsWiki-platformkeuzes | GitHub: [CookBook Yehor/documenten/BedrijfsWiki-platformkeuzes.docx](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/documenten/BedrijfsWiki-platformkeuzes.docx) |
| Cookbook productie en cookbook pentestomgeving | GitHub: [CookBook Yehor/productie/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) en [CookBook Yehor/pentest-jetson/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md) |
| Examenopdrachten P2-K2 (EX\_IT20\_PF8, versie 1v1) | Downloads\\Examenopdrachten\_EX\_IT20\_PF8\_P2-K2\_1v1.docx |

### Externe bronnen

| Bron | Adres | Onderbouwt |
| --- | --- | --- |
| Qdrant: Security | qdrant.tech/documentation/guides/security/ | Waarom de zichtbare Qdrant-sleutel "midden" is: Qdrant is niet gepubliceerd (bron in Platformkeuzes H7) |
| AVG, artikel 33 | eur-lex.europa.eu/eli/reg/2016/679/oj | Bij elk incident bepalen of er persoonsgegevens zijn geraakt |

## Wat nog ontbreekt

| Prio | Wat ontbreekt | Wat je doet | Waar het bewijs komt |
| --- | --- | --- | --- |
| 1 | Pas 1 van de minimaal 2 incidenten is opgelost, en er is nog geen incident geëscaleerd | Los I2 op (recept 19) en rond I4 af; escaleer I3 | W2-T2, W2-T4 en het incidentlogboek |
| 1 | De incidenten van 30 november en 7 december staan nog in geen enkel document | Leg ze vast met aspect en ernst in het incidentlogboek (zie W2-T3) | Incidentlogboek en cookbook productie, hoofdstuk 6 |
| 1 | Het Wazuh-onderzoek is niet af: wie heeft docker.service om 14:44 uit- en aangezet? | Controleer sudo-log, last, who en apt-geschiedenis, en kijk of het samenvalt met het herstel van de GPU (14:37). Was het niet verklaarbaar, volg dan recept 44 | Incidentlogboek |
| 1 | Bij twee kwetsbaarheden staat de datum op \[invullen\] | Zoek de datums op in de mail of in Trello | Deze tabel |
| 2 | De schermafbeelding van de Wazuh-meldingen | Voeg een schermafbeelding toe zonder wachtwoorden of sleutels | Bijlage bij dit document |
