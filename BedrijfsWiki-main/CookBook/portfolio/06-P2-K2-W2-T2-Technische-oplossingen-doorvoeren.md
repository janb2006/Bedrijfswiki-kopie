# P2-K2-W2-T2 – Technische oplossingen doorvoeren

Dec 8, 2026 · @Yehor

**Status:** Gedeeltelijk

**Opdracht:** Bouw de bedrijfswiki van de toekomst. Ontwerp, bouw en beveilig een bedrijfswiki voor Addit en Nedinsco die kennis borgt, veilig beheerd wordt en een betrouwbare bron is voor AI.

**Criterium:** De technische aanpassingen zijn correct doorgevoerd.

**User story:** Als beheerder wil ik dat elk incident en elke kwetsbaarheid technisch wordt opgelost en gecontroleerd, zodat het probleem echt weg is.

**Dekt af:** P2-K2-W2 T2 Technische oplossingen doorvoeren

| Acceptatiecriterium | Werkproces | Taak |
| --- | --- | --- |
| De technische aanpassingen zijn correct doorgevoerd. | P2-K2-W2 Reageert op security incidenten | T2 Technische oplossingen doorvoeren |

**SMART**

- **Specifiek:** Ik voer per incident of kwetsbaarheid een oplossing door en controleer met een test dat die werkt.
- **Meetbaar:** Elke oplossing heeft een controle met een vastgelegde uitkomst in de map results/ of in het cookbook.
- **Acceptabel:** De oplossingen volgen de aanpak van recept 44 en de security-eisen uit de FIB.
- **Realistisch:** Ik heb de rechten en de kennis om de FortiGate, ai-pc en de Jetson aan te passen.
- **Tijdgebonden:** \[invullen: datum\]

**Bewijs: beschrijving**

Elke oplossing heb ik met een test gecontroleerd. De uitvoer staat letterlijk in de map results/ van de cookbooks.

| Probleem | Oplossing | Controle en uitkomst | Vindplaats |
| --- | --- | --- | --- |
| Oude geheimen uitgelekt | Alle wachtwoorden en sleutels nieuw gemaakt en gekoppeld zonder overtypen | controleer-sleutels.sh: "Alles in orde" (1 december) | Installatiehandboek p. 39 (5.1, 5.2); Cookbook productie stap 26 en results/controleer-sleutels-addit.txt |
| Inloggen met wachtwoord op SSH | Alleen sleutels, root uit, persoonlijke accounts | Inloggen zonder sleutel wordt geweigerd | Installatiehandboek p. 22 (1.6); Versiebeheer p. 1 (25-11); Cookbook productie stap 12 |
| Wi-Fi, USB-netwerk en avahi aan op de Jetson | Wi-Fi uit; diensten met `systemctl mask --now` uitgezet | Na de herstart luistert niets meer op UDP 67 en 5353 | Pentesthandleiding p. 19 (B.2) en p. 24 (B.5); Cookbook Jetson stap 10 en 16, results/luisterende-poorten.txt |
| Jetson kon geen namen opzoeken | DNS 9.9.9.9 met `ipv4.ignore-auto-dns yes` | Scheidingstest: intern alles dicht, internet HTTP 200 | Pentesthandleiding p. 14 (A.8); Cookbook Jetson hoofdstuk 6, results/scheidingstest.txt |
| HTTPS vanaf de beheer-pc geblokkeerd | Regel mgmt-ai-HTTPS-ALLOW, alleen voor 172.16.10.50 | TcpTestSucceeded: True | Cookbook productie stap 31 en results/test-netconnection-https.txt |
| Fout instellingenbestand bij Nedinsco | backend.env opnieuw gemaakt met een script | controleer-sleutels.sh opnieuw: \[invullen\] | Cookbook productie hoofdstuk 6 en scripts/herstel-backend-env-nedinsco.sh |
| Qdrant-sleutel van Addit zichtbaar | Sleutel vervangen volgens recept 19 | \[invullen: uitgevoerd op, en uitkomst controleer-sleutels.sh\] | Cookbook 44 recepten p. 10 |
| GPU van ai-pc weggevallen | \[invullen: herstart, of stroomkabel en PCIe-instelling\] | `nvidia-smi` en de controle van de backend: \[invullen\] | Nog vastleggen |

De eerste vijf oplossingen zijn doorgevoerd en gecontroleerd. De laatste drie zijn nog niet af of nog niet vastgelegd.

**Termijnen (SLA)**

De examenopdracht vraagt oplossingen "conform het SLA". Voor BedrijfsWiki is er nog geen SLA. Tot die er is, werk ik volgens recept 44: eerst de schade beperken, dan oplossen en controleren. De ernst bepaalt de volgorde: kritiek en hoog eerst. Voorstel voor de afspraken met de opdrachtgever:

| Ernst | Reageren binnen | Opgelost of geëscaleerd binnen |
| --- | --- | --- |
| Kritiek | \[invullen\] | \[invullen\] |
| Hoog | \[invullen\] | \[invullen\] |
| Midden | \[invullen\] | \[invullen\] |
| Laag | \[invullen\] | Bij het volgende onderhoud |

Noteer per incident in het logboek of de termijn is gehaald.

## Eisen uit de examenopdracht

Uit Examenopdrachten P2-K2, Opdracht 2 (p. 6):

| Eis | Waar | Gehaald? |
| --- | --- | --- |
| Los ten minste twee incidenten op | I1 (oude geheimen) is opgelost en gecontroleerd. I2 (Qdrant-sleutel) en I4 (Wazuh) zijn nog niet af | Nog niet: 1 van 2 |
| Voer (technische) oplossingen door om het incident te bestrijden en de schade te beperken | Tabel bij Bewijs: oplossing en controle per probleem | Ja, voor de eerste vijf |
| Doe dat conform het SLA | Termijnen (SLA): er is nog geen SLA | Nee |
| Werk volgens de bedrijfsafspraken | Recept 44 en de recepten in het cookbook | Ja |

## Bijlagen en vindplaats

| Bijlage | Waar | Wat het laat zien |
| --- | --- | --- |
| BedrijfsWiki-installatiehandboek.docx | p. 22 (1.6), p. 39 (5.1, 5.2) | SSH-sleutels en nieuwe geheimen |
| BedrijfsWiki-pentestomgeving-Jetson.docx | p. 14 (A.8), p. 19 (B.2), p. 24 (B.5) | Oplossingen op de Jetson |
| BedrijfsWiki-versiebeheer.docx | p. 1 (25-11) | SSH alleen met sleutels |
| BedrijfsWiki-cookbook.docx (44 recepten) | p. 10, "Recept 19. Qdrant-sleutel vervangen" | Hoe de sleutel wordt vervangen |
| [CookBook Yehor/productie/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) (GitHub) | Stap 12, 26 en 31, hoofdstuk 6; results/ en scripts/ | Oplossingen en controles in productie |
| [CookBook Yehor/pentest-jetson/Cookbook.md](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md) (GitHub) | Stap 10 en 16, hoofdstuk 6; results/ | Oplossingen en controles op de Jetson |

Word heeft de paginanummers berekend op 8 december 2026, die van het installatiehandboek op 9 december 2026. Voeg je tekst toe aan een document, controleer de pagina's dan opnieuw.

## Bewijs in GitHub

Elk bewijs hieronder opent met één klik in GitHub, in de map CookBook Yehor van de repository QuintenIT/BedrijfsWiki. Het overzicht van alle criteria staat in [Portfolio.md, criterium 6](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/Portfolio.md#6-w2-t2-technische-oplossingen-doorvoeren).

| Bewijs | Waar in GitHub |
| --- | --- |
| Oplossing voor de fout bij Nedinsco, met controle | [scripts/herstel-backend-env-nedinsco.sh](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/scripts/herstel-backend-env-nedinsco.sh), [38-nedinsco-controle](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/screenshots/38-nedinsco-controle.png) ("Alles in orde") |
| HTTPS-time-out opgelost met een FortiGate-regel | [Productie stap 31](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md#stap-31--configureer-dns-https-vanaf-de-beheer-pc-en-het-rootcertificaat-59), [35-https-timeout](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/screenshots/35-https-timeout.png), [results/test-netconnection-https.txt](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/results/test-netconnection-https.txt) |
| Oude geheimen vervangen (I1), SSH alleen met sleutels | [Productie stap 12](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md#stap-12--configureer-de-accounts-en-ssh-sleutels-16) en [stap 26](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md#stap-26--configureer-de-wachtwoorden-en-sleutels-van-addit-51-en-52), [17-ssh-sleutel](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/screenshots/17-ssh-sleutel.png) |
| Alle problemen met oorzaak, oplossing en controle | [Productie hoofdstuk 6](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md#6-problemen-en-troubleshooting), [pentest hoofdstuk 6](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md#6-problemen-en-troubleshooting) |
| Overbodige diensten uit op de Jetson | [Pentest stap 10](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md#stap-10--configureer-de-diensten-wi-fi-usb-netwerk-avahi-en-grafische-omgeving-uit) en [stap 16](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md#stap-16--controleer-de-jetson-na-de-herstart), [24-controle-na-herstart](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/screenshots/24-controle-na-herstart.png) |

Basisdocumenten: [FIB](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/FIB.md) · [Technisch ontwerp](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/TechnischOntwerp.md) · [Testrapport](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/Testrapport.md) · [Cookbook productie](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/productie/Cookbook.md) · [Cookbook pentest](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/pentest-jetson/Cookbook.md)

## Bronnen

### Projectdocumenten

| Document | Bestand |
| --- | --- |
| BedrijfsWiki-installatiehandboek | GitHub: [CookBook Yehor/documenten/BedrijfsWiki-installatiehandboek.docx](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/documenten/BedrijfsWiki-installatiehandboek.docx) |
| BedrijfsWiki-versiebeheer en BedrijfsWiki-cookbook | Desktop\\BedrijfsWiki-documentatie\\ |
| BedrijfsWiki-pentestomgeving-Jetson | GitHub: [CookBook Yehor/documenten/BedrijfsWiki-pentestomgeving-Jetson.docx](https://github.com/QuintenIT/BedrijfsWiki/blob/main/CookBook%20Yehor/documenten/BedrijfsWiki-pentestomgeving-Jetson.docx) |
| Cookbook productie en cookbook pentestomgeving | GitHub: [CookBook Yehor/productie](https://github.com/QuintenIT/BedrijfsWiki/tree/main/CookBook%20Yehor/productie) en [CookBook Yehor/pentest-jetson](https://github.com/QuintenIT/BedrijfsWiki/tree/main/CookBook%20Yehor/pentest-jetson) (Cookbook.md, results, scripts) |
| Examenopdrachten P2-K2 (EX\_IT20\_PF8, versie 1v1) | Downloads\\Examenopdrachten\_EX\_IT20\_PF8\_P2-K2\_1v1.docx |

### Externe bronnen

Deze bronnen staan in Platformkeuzes hoofdstuk 7 (p. 15–17) en in het installatiehandboek onder Bronnen (p. 95).

| Bron | Adres | Onderbouwt |
| --- | --- | --- |
| OpenSSH: sshd\_config | man.openbsd.org/sshd\_config | SSH alleen met sleutels, root uit |
| Docker Compose: secrets gebruiken | docs.docker.com/compose/how-tos/use-secrets/ | Nieuwe geheimen als bestand, niet in de compose-file |
| KeePassXC: gebruikershandleiding | keepassxc.org/docs/KeePassXC\_UserGuide | Geheimen in een kluis |
| Qdrant: Security | qdrant.tech/documentation/guides/security/ | Qdrant-sleutel per klant vervangen |
| CIS: netwerksegmentatie naar gevoeligheid | essentialguide.docs.cisecurity.org/en/latest/bp/network\_segmentation.html | Scheiding van de Jetson en HTTPS alleen vanaf de beheer-pc |

## Wat nog ontbreekt

| Prio | Wat ontbreekt | Wat je doet | Waar het bewijs komt |
| --- | --- | --- | --- |
| 1 | Pas 1 van de minimaal 2 incidenten is opgelost | Rond I4 (Wazuh) en I2 (Qdrant-sleutel) af; dan zijn er drie opgelost | Incidentlogboek |
| 1 | Het Wazuh-onderzoek is niet af: wie heeft docker.service om 14:44 uit- en aangezet? | Controleer sudo-log, last, who en apt-geschiedenis, en kijk of het samenvalt met het herstel van de GPU (14:37). Was het niet verklaarbaar, volg dan recept 44 | Incidentlogboek |
| 1 | De Qdrant-sleutel van Addit is nog niet vervangen | Voer recept 19 uit en controleer daarna dat de oude sleutel niet meer werkt | Incidentlogboek en de tabel hierboven |
| 1 | Er is geen SLA | Spreek de termijnen af met de opdrachtgever en vul de tabel Termijnen in | Dit document; de afspraak als bijlage |
| 2 | De oorzaak van de GPU-uitval is niet bekend | Bewaar de logs, herstart en zoek naar Xid- en AER-meldingen. Controleer de stroomstekker en PCIe Gen4 of Gen5. Ligt het aan de hardware, escaleer dan (W2-T4) | Incidentlogboek, cookbook productie hoofdstuk 6 |
| 2 | De FortiGate-regels voor de pentestomgeving zijn nog te ruim | Beperk de bron van mgmt-pentest-ALLOW tot de beheer-pc en maak pentest-wan-ALLOW kleiner | Cookbook pentestomgeving, schermafbeelding van de regels |
| 2 | De uitkomst van controleer-sleutels.sh bij Nedinsco staat op \[invullen\] | Draai het script opnieuw en bewaar de uitvoer | CookBook Yehor/productie/results/ |
