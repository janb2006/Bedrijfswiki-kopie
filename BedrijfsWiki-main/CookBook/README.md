# CookBook

Cookbooks van het project Bedrijfswiki met AI-chatbot (zie [INFO](INFO)). Elk cookbook staat in een eigen map, met eigen schermafbeeldingen, configuraties, scripts en resultaten.

## Begin hier

| Document | Inhoud |
|---|---|
| [FIB.md](FIB.md) | Functionele informatie behoefte: de eisen van de klant, en per eis waar het bewijs staat |
| [TechnischOntwerp.md](TechnischOntwerp.md) | Netwerk, server, containers, data en AI, met de onderbouwing van elke keuze |
| [Testrapport.md](Testrapport.md) | Alle tests met verwachting, resultaat en screenshot |
| [Portfolio.md](Portfolio.md) | Portfolio P2-K2: per criterium de bewijzen in deze repository |
| [portfolio/](portfolio/) | De negen portfoliodocumenten, één per criterium, als Word (.docx) en als Markdown (.md) |
| [documenten/](documenten/) | De Word-brondocumenten: [FIB](documenten/FIB.docx), [installatiehandboek](documenten/BedrijfsWiki-installatiehandboek.docx), [platformkeuzes](documenten/BedrijfsWiki-platformkeuzes.docx) en [pentesthandleiding Jetson](documenten/BedrijfsWiki-pentestomgeving-Jetson.docx). Gecontroleerd op geheimen voordat ze in Git kwamen |

## Cookbooks

| Map | Omgeving |
|---|---|
| [productie/](productie/Cookbook.md) | De productieomgeving op ai-pc (172.16.60.10, VLAN 60): netwerk, Ubuntu, vLLM en de klantomgevingen van Addit en Nedinsco |
| [pentest-jetson/](pentest-jetson/Cookbook.md) | De pentestomgeving op de Jetson (172.16.70.10, VLAN 70), strikt gescheiden van productie |

In deze mappen staan geen wachtwoorden, sleutels of tokens, en geen persoonsgegevens van gebruikers. Elke schermafbeelding is daarop gecontroleerd voordat hij is toegevoegd.
