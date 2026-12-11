# Governance-ontwerp bedrijfswiki

Dit document beschrijft hoe vertrouwelijkheid, rollen, controle van content en de AI-chat in de wiki samenwerken. Het is een conceptversie: de regels staan in de code (`includes/governance.php`, `includes/workflow.php`, `includes/dlp.php`, `api/wiki.php`, `api/ai-chat.php`) en kunnen via de beheerpagina worden aangepast.

## 1. Uitgangspunten

- **Niets komt ongecontroleerd in de wiki of de AI.** Nieuwe of gewijzigde inhoud wordt pas gepubliceerd en geïndexeerd nadat een toegewezen controleur akkoord geeft (vier-ogenprincipe).
- **Least privilege.** Nieuwe gebruikers krijgen de rol *Lezer*. Meer rechten geeft een beheerder.
- **Toegang wordt op de server afgedwongen.** De browser praat niet meer rechtstreeks met de FastAPI-backend. Alles loopt via `api/wiki.php`, dat bij elke aanvraag rol en toegang controleert.
- **De AI geeft geen antwoord uit documenten waar de vrager geen toegang toe heeft.**
- **Alles wat telt wordt gelogd** (Beheer → Logboek).

## 2. Rollen en rechten

Rollen zijn in te stellen onder Beheer → Rollen. Elke rol is een combinatie van vier rechten:

| Recht | Betekenis |
|---|---|
| Bewerken (`can_edit`) | Documenten maken en wijzigen. Elke wijziging gaat langs een controleur. |
| Controleren (`can_review`) | Inhoud van anderen goedkeuren of afkeuren. |
| Beheer (`can_manage`) | Beheerpagina gebruiken, elke openstaande controle afronden. |
| Alles zien (`can_view_all`) | Ook vertrouwelijke documenten zien zonder toegewezen te zijn. |

Standaardrollen:

| Rol | Bewerken | Controleren | Beheer | Alles zien |
|---|:-:|:-:|:-:|:-:|
| Beheerder | ✓ | ✓ | ✓ | ✓ |
| Controleur | ✓ | ✓ | | |
| Auteur | ✓ | | | |
| Lezer | | | | |

Extra regels:

- Niemand keurt zijn eigen inhoud goed (instelbaar met `GOV_ALLOW_SELF_REVIEW`).
- Er blijft altijd minstens één actieve beheerder over.
- Een beheerder kan een account deactiveren; de gebruiker wordt dan direct uitgelogd en kan niet meer inloggen.

## 3. Vertrouwelijkheid

Bij het maken of uploaden van een document kiest de auteur onder **Toegang en controle**:

| Niveau | Wie ziet het document en krijgt AI-antwoorden eruit |
|---|---|
| Intern | Iedereen die is ingelogd. |
| Vertrouwelijk | Alleen gekozen afdelingen en gebruikers, plus de eigenaar, de toegewezen controleur (tijdens de controle) en rollen met *Alles zien*. |

Alleen de eigenaar of een beheerder kan de toegang van een bestaand document wijzigen. Afdelingen en lidmaatschappen beheer je onder Beheer → Afdelingen en Beheer → Gebruikers.

Documenten die al bestonden voordat de governance er was, gelden als *Intern* en *goedgekeurd*.

## 4. Controle-workflow

```
Auteur slaat op ──► status "Ter controle" ──► e-mail naar controleur
                                                    │
                    ┌───────────────────────────────┴──────────────┐
                    ▼                                              ▼
              Goedkeuren                                       Afkeuren
   publiceren in de backend                           opmerking verplicht
   indexeren voor de AI (/pages/{id}/index)           e-mail naar de auteur
   goedgekeurde versie bewaren voor de wiki           document blijft concept
   e-mail naar de auteur
```

- Er is geen losse knop "Indexeren voor AI" meer. Opslaan is altijd *ter controle aanbieden*.
- Bij een wijziging van een goedgekeurd document blijft de **vorige goedgekeurde versie** in de wiki staan (`storage/approved/<id>.json`) tot de nieuwe versie is goedgekeurd.
- Wordt het document gewijzigd terwijl de controleur kijkt, dan weigert de goedkeuring (versiecontrole), zodat nooit iets wordt gepubliceerd dat de controleur niet heeft gezien.
- Een PDF-upload volgt dezelfde weg: tekst en pagina's met afbeeldingen worden aan het document toegevoegd en ter controle aangeboden.

## 5. Data Loss Prevention: meerdere lagen

| Laag | Waar | Wat |
|---|---|---|
| 1. Inloggen | `includes/auth.php` | Sessie, gedeactiveerde accounts geweigerd, CSRF-token op elke wijziging. |
| 2. Rol | `api/wiki.php` | Alleen rollen met *Bewerken* mogen opslaan of uploaden. |
| 3. Inhoudscontrole | `includes/dlp.php` | Zoekt IBAN (mod-97), BSN (elfproef + context), creditcardnummers (Luhn), wachtwoorden en API-sleutels. Staat zoiets in een *Intern* document, dan wordt opslaan geweigerd tot de auteur de toegang beperkt of bewust bevestigt. Ook markeringen als "vertrouwelijk" en salaris/medische termen worden gemeld. |
| 4. Controleur | `review.php` | Ziet de inhoud, de DLP-bevindingen en wie er na goedkeuring toegang krijgt. |
| 5. Toegang per document | `includes/governance.php` | Elke lijst, pagina, afbeelding en download wordt gefilterd op toegang. Wie geen toegang heeft, krijgt "niet gevonden". |
| 6. AI-antwoord | `api/ai-chat.php` | Bevat het antwoord een bron waar de vrager geen toegang toe heeft, dan wordt het hele antwoord geweigerd en gelogd. |
| 7. Logboek | `audit_log` | Logins, wijzigingen, controles, DLP-meldingen, bevestigingen en geblokkeerde AI-antwoorden. |

## 6. AI-chat

- **Link naar bron:** elke bron onder een antwoord linkt naar `page.php?id=…`, de wiki-weergave van de goedgekeurde versie.
- **Afbeeldingen:** vraagt de gebruiker om een afbeelding of naar een knop/scherm, dan zoekt de chat in de bronpagina's naar afbeeldingen waarvan de omringende tekst het best past bij vraag en antwoord. Hij toont een voorbeeld met een link naar precies die plek op de pagina (`page.php?id=…#afb-N`), inclusief het PDF-paginanummer. Vindt de AI geen antwoord, dan zoekt de chat zelf in de afbeeldingen van goedgekeurde documenten waar de gebruiker toegang toe heeft.
- Afbeeldingen komen uit de editor (knop 🖼) of uit PDF's: bij het uploaden wordt elke PDF-pagina met een foto of schermafbeelding als afbeelding bewaard en in de tekst gezet.

## 7. Datamodel (MySQL, database `bedrijfswiki`)

| Tabel | Inhoud |
|---|---|
| `roles` | Rollen en hun vier rechten |
| `departments`, `user_departments` | Afdelingen en wie erin zit |
| `users` | Gebruikers, rol, e-mail, actief, optioneel lokaal wachtwoord |
| `documents` | Per wiki-pagina: eigenaar, zichtbaarheid, DLP-bevindingen, goedgekeurde versie |
| `document_users`, `document_departments` | Wie een vertrouwelijk document mag zien |
| `reviews` | Elke controleronde met status en opmerking |
| `images` | Geüploade afbeeldingen (bestanden in `storage/images`) |
| `mail_log`, `audit_log` | Verstuurde e-mails en het logboek |

De documenten zelf blijven in de FastAPI-backend.

## 8. Bekende beperkingen en vervolgstappen

- **De backend zelf is open, tenzij er een API-sleutel is ingesteld.** Wie in het netwerk rechtstreeks `http://172.16.10.12:8000` aanroept, omzeilt deze controles. Zet `API_KEY` op de backend en dezelfde waarde als `WIKI_API_KEY` op de webserver, en zet bij voorkeur ook een firewall zodat alleen de webserver de backend kan bereiken.
- **Filteren vóór de AI (gebouwd).** De website stuurt bij elke vraag `excluded_page_ids` mee: de vertrouwelijke documenten waar de gebruiker geen toegang toe heeft. De backend zoekt daar dan niet in. Daardoor krijgt een gebruiker ook antwoord als een vertrouwelijk document toevallig hoog scoort. De controle van de bronnen ná het antwoord blijft bestaan als tweede laag.
- **E-mail.** Standaard worden e-mails alleen gelogd (`MAIL_TRANSPORT = log`). Stel SMTP in via `includes/config.php` of omgevingsvariabelen om echt te versturen.
- **DLP** werkt op patronen en kan dus iets missen of te veel melden; de controleur is de laatste controle.
