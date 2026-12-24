# Rollen en schermen

Dit bestand laat zien welke rol welk scherm van het CMS opent, waarom, en wat al besloten is maar nog niet gebouwd. Het geldt voor wat de rollen in het CMS mogen; het gaat niet over de gebruikers van de site.

- **De code is leidend.** Welke rol welk scherm opent, staat alleen in `Role::screens()` (`src/Access/Enums/Role.php`). Dit bestand legt dat uit en houdt de besluiten bij.
- **Een test houdt het gelijk.** `tests/Unit/Docs/RolesDocumentTest.php` faalt als de tabel hieronder niet past bij `Role::screens()`.
- **Design:** "Made CMS — Inloggen", rij 7 en 8 (startpagina per rol): https://claude.ai/artifact/3Qe9mFpPe9TvWNurRaU62Q

## Rollen

| Rol (code) | Naam in het CMS | Wat de rol doet | Startpagina in het design |
|---|---|---|---|
| `Admin` | Admin | Toegang tot alles in het CMS, ook tot onderdelen die later worden toegevoegd. | 7.5 Meerdere rollen |
| `Webmaster` | Beheerder | Houdt de site draaiende: gebruikers en rollen, redirects, formulieren, back-ups, logboek en domein. | 7.3 Beheerder / webmaster |
| `ContentManager` | Contentbeheerder | Schrijft en publiceert pagina's en nieuws, en beheert de media en berichten. | 7.1 Contentbeheerder |
| `SeoSpecialist` | SEO-specialist | Zorgt dat de site gevonden wordt: meta's, alt-teksten, links, redirects, sitemap en zoekwoorden. | 7.2 SEO-specialist |
| `Owner` | Eigenaar | Houdt overzicht: pagina's, nieuws en de berichten van bezoekers. | 7.4 Eigenaar |

De namen en omschrijvingen komen uit `lang/nl/roles.php`. Een redacteur kan meer rollen tegelijk hebben (`cms_editors.roles`).

## Wie opent welk scherm

- ✓ betekent dat de rol het scherm opent (het staat in `Role::screens()`).
- ○ betekent: besloten, maar nog niet gebouwd. Het issue staat in de laatste kolom.
- Leeg betekent dat de rol het scherm niet opent.

<!-- matrix:start -->
| Scherm | Admin | Beheerder | Contentbeheerder | SEO-specialist | Eigenaar | Groep | Stand |
|---|:-:|:-:|:-:|:-:|:-:|---|---|
| Pagina's (`pages`) | ✓ | ✓ | ✓ | ✓ | ✓ | Je site | gebouwd (#19); verder in #60 |
| Nieuws (`news`) | ✓ | ✓ | ✓ |  | ✓ | Verzamelingen | gebouwd (MADE-243, het scherm MADE-245, Nieuw bericht MADE-246, het scherm van één bericht MADE-247, de kaart Publiceren MADE-248, dupliceren en verwijderen MADE-253): de tekst van een bericht schrijf je in de bewerkschil, de instellingen staan op het scherm van het bericht |
| Media (`media`) | ✓ | ✓ | ✓ |  |  | Verzamelingen | gebouwd (#55, mappen #56, bestandsacties #57) |
| Formulieren (`forms`) | ✓ | ✓ |  |  |  | Formulieren | gebouwd (MADE-293, Nieuw formulier MADE-294): alle formulieren met hun stand en de mails die wachten, en een nieuw formulier als concept; bewerken volgt (MADE-296) |
| Berichten (`messages`) | ✓ | ✓ | ✓ |  | ✓ | Formulieren | MADE-285 |
| Meta-overzicht (`meta-tags`) | ✓ |  |  | ✓ |  | Vindbaarheid | gebouwd (#88); het kopniveau in de bewerkschil: gebouwd (#126) |
| Alt-teksten (`alt-texts`) | ✓ |  |  | ✓ |  | Vindbaarheid | #87 (#95) |
| Links (`links`) | ✓ | ✓ |  | ✓ |  | Vindbaarheid | gebouwd (MADE-212); Vervang volgt |
| Redirects (`redirects`) | ✓ | ✓ |  | ✓ |  | Vindbaarheid | gebouwd (#93) |
| Sitemap (`sitemap`) | ✓ |  |  | ✓ |  | Vindbaarheid | gebouwd (#90, robots-regels #97) |
| Zoekwoorden (`keywords`) | ✓ |  |  | ✓ |  | Vindbaarheid | nog geen epic ("Google en statistieken") |
| Gebruikers en rollen (`editors`) | ✓ | ✓ |  |  |  | Beheer | #101 (#104) |
| Back-ups (`backups`) | ✓ | ✓ |  |  |  | Beheer | nog geen epic |
| Logboek (`log`) | ✓ | ✓ |  |  |  | Beheer | nog geen epic |
| Domein en certificaat (`domain`) | ✓ | ✓ |  |  |  | Beheer | nog geen epic |
<!-- matrix:end -->

Pagina's, Nieuws, Media, het Meta-overzicht, Alt-teksten, Links, Redirects, Sitemap en Formulieren zijn gebouwd. Elk ander scherm heeft al een route (`made-cms/<scherm>`) met de juiste toegang, maar toont nog "komt eraan" (`UpcomingScreenController`); Nieuws doet dat ook zolang de site geen verzameling heeft.

## Altijd open

- **De startpagina** (`made-cms/start`): voor elke ingelogde redacteur (`EnsureEditor`). Een blok of knop naar een scherm dat de redacteur niet opent, valt weg.
- **Wat is er nieuw** (`made-cms/whats-new`): voor elke ingelogde redacteur (`EnsureEditor`), zonder `Screen`-case. Het staat onderaan het menu, met "Nieuw" zolang er iets te melden is. Alleen de versie die draait staat open; een eerdere klap je open (MADE-256). Een item van een versie linkt alleen naar een scherm dat de redacteur opent. Zie #207, #211.
- **De launcher en het inloggen:** voor iedereen; het zichtbaar zijn van de launcher is geen autorisatie.
- **Het accountmenu en je account** (`made-cms/account`): voor elke ingelogde redacteur (`EnsureEditor`), zonder `Screen`-case. Je eigen naam, thema, wachtwoord, tweestapsverificatie, passkeys en e-mailadres; je rollen zie je er alleen. Gevoelige handelingen vragen eerst om bevestiging. Zie #105, #106.
  - Het accountmenu zelf is gebouwd (#209), in de schil, de bewerkschil en de bewerkbalk op de site: je naam, rollen en e-mailadres (alleen te lezen), het thema (#210: Systeem, Licht of Donker, voor je eigen account), Je account, Wat is er nieuw en Uitloggen.
  - De pagina "Je account" is gebouwd (MADE-197): je naam wijzigen, je e-mailadres, hoe je inlogt, het thema en Uitloggen. Vanuit de bewerkschil en de bewerkbalk opent hij in een nieuw tabblad. Je wachtwoord instellen, wijzigen en verwijderen is gebouwd (MADE-201), en tweestapsverificatie aanzetten, beheren en uitzetten (MADE-204), steeds na het bevestigen dat jij het bent als je login ouder is dan 15 minuten. Tweestapsverificatie stel je alleen hier in, nooit in de launcher op de site. Je e-mailadres wijzigen is gebouwd (MADE-207): met een code op het nieuwe adres, en het oude adres kan het 24 uur terugzetten met "Dit was ik niet". Passkeys toevoegen, een naam geven en verwijderen is gebouwd (MADE-211): toevoegen en verwijderen na het bevestigen dat jij het bent, alleen hier en nooit in de launcher. Inloggen met een passkey kan in de launcher en op de loginpagina.

## Toegang die bij een ander scherm hoort

Sommige handelingen hebben geen eigen scherm. Ze vallen onder het scherm waar ze gebeuren.

| Handeling | Valt onder | Waarom | Bron |
|---|---|---|---|
| Een bestand uploaden en de alt-tekst van een bestand opslaan (`POST made-cms/media`, `PUT made-cms/media/{media}/alt`) | `Screen::Pages`, `Screen::News` of `Screen::Media` | Het uploadveld staat in de bewerkschil en in de bibliotheek. Uploaden hoort bij een pagina bewerken, dus ook Eigenaar en SEO-specialist kunnen een foto uploaden en beschrijven; de alt-tekst hoort bij het bestand en geldt overal. Eén route per handeling: `EnsureScreenAccess::using(Screen::Pages, Screen::News, Screen::Media)` laat door wie een van beide opent. | #49 (besluit 8), #51 |
| Media kiezen vanuit de bewerkschil: de kiezer met de bestanden en mappen van de bibliotheek, en de laatst gekozen map onthouden (`GET made-cms/media/files`, `GET made-cms/media/folders`, `PUT made-cms/media/chosen-folder`) | `Screen::Pages`, `Screen::News` of `Screen::Media` | Hoort bij een pagina bewerken, dus ook Eigenaar en SEO-specialist kiezen een foto. De bibliotheek leest dezelfde lijst, dus één route per handeling met `EnsureScreenAccess::using(Screen::Pages, Screen::News, Screen::Media)`. Het scherm Media zelf en het beheer (mappen, vervangen, verplaatsen, verwijderen) vallen onder `Screen::Media`. | #49 (besluit 8), #53 |
| Een foto bijsnijden, met brandpunt en verkleinen, en de bijsnijd-stap met het origineel tonen (`GET made-cms/media/{media}/crop`, `GET made-cms/media/{media}/original`, `POST made-cms/media/{media}/crop`) | `Screen::Pages`, `Screen::News` of `Screen::Media` | "Bijsnijden" staat in het media-element van de bewerkschil en de stap opent na een upload in de kiezer, dus ook Eigenaar en SEO-specialist snijden een foto bij. Net als de alt-tekst hoort de uitsnede bij het bestand en verandert hij de foto meteen op elke pagina; de stap zegt op hoeveel pagina's. Het origineel komt alleen via deze route, rechtop, verkleind en zonder metadata. | #54 (besluit 3 en 4) |
| Een bestand een andere naam geven (`PUT made-cms/media/{media}/name`) | `Screen::Pages`, `Screen::News` of `Screen::Media` | Staat in de bijsnijd-stap naast de alt-tekst. De bestandsnaam leest Google mee, dus juist de SEO-specialist geeft hem. | #54 (besluit 3) |
| Een bestand naar een map verplaatsen (`PUT made-cms/media/{media}/move`) | `Screen::Media` | Beheer van de bibliotheek (besluit 8 van #49). De keuzelijst Map staat in de bijsnijd-stap alleen voor wie Media opent; na een upload in de kiezer staat het bestand al in de map die de redacteur opende. | #49 (besluit 8), #54 (besluit 3), #56 |
| Meerdere bestanden tegelijk naar een map verplaatsen, en mappen aanmaken, hernoemen en verwijderen (`PUT made-cms/media/move`, `POST made-cms/media/folders`, `PUT`/`DELETE made-cms/media/folders/{folder}`) | `Screen::Media` | Beheer van de bibliotheek (besluit 8 van #49). De kiezer toont de mappen alleen. | #56 |
| Een bestand vervangen, de vorige versie terugzetten, een bestand downloaden en bestanden verwijderen (`POST made-cms/media/{media}/replace`, `POST made-cms/media/{media}/restore`, `GET made-cms/media/{media}/download`, `POST made-cms/media/delete`) | `Screen::Media` | Beheer van de bibliotheek (besluit 8 van #49). Vervangen en terugzetten veranderen het bestand meteen op elke pagina, ook gepubliceerd. Downloaden geeft van een foto het privé origineel, alleen via de app. Verwijderen kan alleen voor een bestand dat nergens staat, ook niet in een concept of op een pagina in de prullenbak. | #49 (besluit 7 en 8), #57 |
| De vaste link van een bestand openen (`GET made-cms/file/{ulid}/{naam}`) | iedereen | De link die "Link kopiëren" geeft, staat in nieuwsbrieven en mails. Hij stuurt alleen door naar het adres dat het bestand nu heeft, dat al publiek is; de sleutel staat al in dat adres, dus er wordt niets opsombaar. Zonder sessie of cookie. | #57 |
| Een link kiezen in het zijpaneel | `Screen::Pages` | Hoort bij een pagina bewerken. | #75 |
| Een bericht bewerken: de bewerkschil met haar zijpaneel en balk (`made-cms/pages/{page}/edit`, de stroken, het concept en publiceren), de bewerkmodus op de site en "Bewerken" in de bewerkbalk | het scherm van de pagina: `Screen::Pages` voor een pagina, `Screen::News` voor een bericht | Een bericht hoort bij Nieuws, niet bij Pagina's. `Http\Cms\PageScreen::of()` geeft het scherm en `EnsurePageScreenAccess` bewaakt de routes. De SEO-specialist opent Pagina's maar geen Nieuws, en ziet een bericht dus zoals een bezoeker. De andere routes van Pagina's geven 404 voor een bericht, behalve die het scherm van een bericht deelt (de kaarten, dupliceren, verwijderen en terugzetten). | MADE-243 |
| Het scherm van één bericht met De basis en In de lijst (`made-cms/news/{page}`, `PUT made-cms/news/{page}`, `PUT made-cms/news/{page}/listing`) | `Screen::News` | Een bericht hoort bij Nieuws. `EnsurePageOfScreen::using(Screen::News)` geeft 404 voor een pagina van de boom. De schrijver kies je uit wie Nieuws opent (`ListScreenEditors`, uit `Role::screens()`); de schrijver die het bericht al heeft, blijft erin. | MADE-247 |
| Een bericht publiceren, inplannen, de planning weghalen, van de site halen en de datum wijzigen vanaf de kaart Publiceren (`POST made-cms/news/{page}/publish`, `PUT` en `DELETE made-cms/news/{page}/schedule`, `POST made-cms/news/{page}/offline`, `PUT made-cms/news/{page}/date`) | `Screen::News` | Wie een bericht schrijft, zet het ook op de site, zoals bij een pagina: er is geen aparte rol om te publiceren. `EnsurePageOfScreen::using(Screen::News)` geeft 404 voor een pagina van de boom. | MADE-248 |
| De kaarten Google, Delen en de versies op het scherm van een pagina of een bericht (`pages/{page}/meta`, `pages/{page}/share-image`, `pages/{page}/versions/{n}/restore`) | het scherm van de pagina: `Screen::Pages` voor een pagina, `Screen::News` voor een bericht | Beide schermen delen deze kaarten, dus `EnsurePageScreenAccess` bewaakt de routes, zoals bij de bewerkschil. De SEO-specialist krijgt bij een bericht 403. | MADE-247 |
| Een bericht dupliceren, verwijderen en terugzetten ("Dupliceren" in de kop van het bericht, de kaart Verwijderen, "Terugzetten" in de melding en onder Verwijderde berichten op Nieuws: `POST made-cms/pages/{page}/duplicate`, `DELETE made-cms/pages/{page}`, `POST made-cms/pages/{page}/restore`) | het scherm van de pagina: `Screen::Pages` voor een pagina, `Screen::News` voor een bericht | Dezelfde routes als bij een pagina, dus `EnsurePageScreenAccess` bewaakt ze. Een verwijderd bericht wacht op Nieuws, niet in de prullenbak van Pagina's. De SEO-specialist krijgt bij een bericht 403. | MADE-253 |
| De standaard van een linkbestemming wijzigen, één adres of alle adressen opnieuw controleren (`PUT made-cms/links/{link}`, `POST made-cms/links/{link}/check`, `POST made-cms/links/check`), en Vervang | `Screen::Links` | Raakt alle plekken van een bestemming, ook op berichten. Een plek zelf wijzig je in de bewerkschil, dus "Bewerken" staat er alleen voor wie het scherm van die pagina opent (`PageScreen`). | #75, MADE-212 |
| Het niveau van een kop kiezen in het zijpaneel (h1–h6 of "Geen kop"), en de weergave "Koppen" naast de Opbouw | `Screen::MetaTags` | De SEO-specialist bepaalt welke structuur Google leest, met de pagina in beeld. De weergave Koppen toont daarvoor alle koppen van de pagina met de signalen; ze is alleen UI. De anderen met Pagina's zien het niveau als label en bewerken de tekst. De server bewaakt het: `UpdateStrip` en `RestoreStrip` houden voor hen het opgeslagen niveau vast (`Visitor::choosesHeadingLevels`). | #124 (besluit 2 en 3), #126, #127 |
| De opmaak van een kop kiezen in het zijpaneel ("Opmaak H1" tot "Opmaak H6", bij een kopveld met `styles()`) | `Screen::Pages` | De opmaak bepaalt alleen hoe de kop eruitziet, niet wat Google leest, dus hij hoort bij de tekst schrijven. Het niveau blijft van wie Meta-overzicht opent: de server houdt voor de anderen alleen het element vast en laat de opmaak door (`StripType::keepLevels()`). Koppen zegt "H2 als H3" en telt alleen het element. | MADE-232 (#170) |
| Een tussenkop maken in opgemaakte tekst ("Tussenkop", "Kleine tussenkop") | `Screen::Pages` | Hoort bij de tekst schrijven, niet bij de structuur die de SEO-specialist kiest: de developer bepaalt per veld welke niveaus de tekst neemt (`RichText::headings()`), nooit een h1. Een kop in HTML heeft geen eigen veld, dus er is geen niveau om vast te houden. Koppen toont ze en opent de tekst bij de kop. | MADE-234 (#165) |
| Titel en omschrijving in Google, "Staat in de sitemap" en "Mag Google hem tonen" van één pagina (`PUT made-cms/pages/{page}/meta`) | `Screen::Pages` | De kaart "Hoe Google hem ziet" op de paginadetail; de Vindbaarheid-schermen tonen dezelfde gegevens voor alle pagina's tegelijk. De link naar het Meta-overzicht staat er alleen voor wie dat scherm opent. | #65 (gebouwd), #87 (besluit 7) |
| Titel en omschrijving van een pagina opslaan vanuit het Meta-overzicht (`PUT made-cms/meta-tags/{page}`) | `Screen::MetaTags` | Het afwerken, één voor één, gebeurt op het scherm zelf. Het slaat alleen de titel en de omschrijving op; "Staat in de sitemap" en "Mag Google hem tonen" blijven zoals ze zijn, die staan op de kaart van de pagina. Het geldt meteen, zoals op die kaart. | #88 |
| Titel en omschrijving van een bericht opslaan vanuit het Meta-overzicht, en een bericht in of uit de sitemap zetten vanuit het scherm Sitemap (`PUT made-cms/meta-tags/{page}`, `PUT made-cms/sitemap/{page}`) | `Screen::MetaTags`, `Screen::Sitemap` | Die twee schermen zijn er juist om de vindbaarheid van de hele site af te werken, dus de SEO-specialist doet dat ook voor de berichten, zonder Nieuws te openen. Nieuws, het scherm van een bericht en zijn kaarten blijven voor die rol dicht. | MADE-252 (besluit 3) |
| De alt-tekst van een afbeelding opslaan of hem decoratief maken vanuit Alt-teksten (`PUT made-cms/alt-texts/{media}`) | `Screen::AltTexts` | Het afwerken, één voor één, gebeurt op het scherm zelf; het geldt meteen op elke pagina waar de afbeelding staat. Decoratief zet je alleen hier; Media, het zijpaneel en de paginadetail volgen het. | #95 |
| De aandachtspunten van één pagina zien (de kaart "Hoe hij ervoor staat" en de regel in "In het kort" op de paginadetail) | `Screen::Pages` | Ze staan op het scherm van de pagina. Content geeft alleen de reden; `Http\Cms\AttentionActions` bepaalt waar de actie heen gaat en welk scherm daarvoor nodig is. Zonder dat scherm verschijnt geen link. De Google-punten (geen omschrijving, een te lange titel of omschrijving, een titel die een andere pagina ook heeft) wijzen naar de kaart eronder, "Nog leeg" en een oud concept naar de bewerkschil, "Foto zonder alt-tekst" naar Alt-teksten (met `Screen::AltTexts`), anders naar Media (met `Screen::Media`), anders nergens heen (`Http\Cms\MissingAltLinks`), "Meer dan één H1" naar de weergave Koppen van de bewerkschil (alleen met `Screen::MetaTags`, want alleen wie dat scherm opent kiest het niveau van een kop). | #60 (besluit 5), #66, #71, #88, #128 |
| Een pagina verbergen voor bezoekers of weer tonen (de schakelaar "Zichtbaar voor bezoekers" in De basis, en `PUT made-cms/pages/{page}/visibility` voor "Verbergen" en "Weer tonen" in de kaart Weghalen) | `Screen::Pages` | Hoort bij de basis van een pagina, zoals "Staat in het menu", en is het zachtere alternatief voor verwijderen. Het geldt meteen, buiten het concept. De homepagina blijft zichtbaar. | #60 (besluit 4), #62 |
| Een pagina dupliceren ("Dupliceren" in de kop van de paginadetail, `POST made-cms/pages/{page}/duplicate`) | `Screen::Pages` | Een nieuwe pagina maken op basis van een bestaande, zoals een nieuwe pagina aanmaken. De kopie is een concept dat nooit gepubliceerd is, dus bezoekers zien niets tot iemand hem publiceert. | #60, #68 |
| Een versie terugzetten ("Terugzetten" in de kaart "Wat er eerder gebeurde", `POST made-cms/pages/{page}/versions/{number}/restore`) | `Screen::Pages` | De stroken van een oudere versie worden het concept, zoals elke wijziging van de stroken in de bewerkschil. Bezoekers zien niets tot iemand het concept publiceert. | #60, #69 |
| De bestanden van één pagina zien (de kaart "Bestanden op deze pagina" en "Bestanden" in "In het kort") | `Screen::Pages` | Ze staan op het scherm van de pagina: de foto’s, documenten en video’s in de stroken van de werkkopie. Een bestand opent in Media en "Open in Media" zoekt daar op de naam van de pagina, alleen voor wie `Screen::Media` opent. De alt-tekst hoort bij het bestand en wordt ingevuld in Alt-teksten (wie dat opent) of in Media. | #71, #95 |
| Een publicatie plannen of toch nu publiceren (de schakelaar "Publiceren op een moment" in De basis, `POST made-cms/pages/{page}/publish-now` voor "Toch nu publiceren", en "Gepland · …" in de balk van de bewerkschil) | `Screen::Pages` | Publiceren op een moment is publiceren zoals met de knop in de bewerkschil, alleen later. Het concept gaat dan live in naam van wie het plande. | #60, #70 |
| Een redirect bij het weghalen van een pagina | `Screen::Pages`, `Screen::News` voor een bericht | Hoort bij verwijderen. | #94, MADE-253 |
| Een pagina tags geven (het venster in haar rij, `PUT made-cms/pages/{page}/tags`, en de lijst in De basis) en de tags beheren: hernoemen, samenvoegen en weghalen (`GET made-cms/pages/tags`, `PUT` en `DELETE made-cms/pages/tags/{tag}`) | `Screen::Pages` | Tags zijn er alleen in het CMS, om pagina's terug te vinden. Ze horen bij het overzicht van de pagina's, dus wie Pagina's opent, geeft tags en beheert ze. Tags beheren is een scherm onder Pagina's, zonder eigen `Screen`-case. | MADE-260 |
| De categorieën van het nieuws beheren: toevoegen, hernoemen, samenvoegen, verplaatsen en weghalen (`GET` en `POST made-cms/news/categories`, `PUT` en `DELETE made-cms/news/categories/{category}`, `PUT made-cms/news/categories/{category}/position`) | `Screen::News` | Categorieën delen berichten in, en bezoekers filteren erop. Ze horen bij Nieuws, dus wie Nieuws opent, beheert ze. Het is een scherm onder Nieuws, zonder eigen `Screen`-case, net als Tags onder Pagina's. | MADE-251 (besluit 10) |
| Automatisch doorsturen bij verhuizen | geen | Een Content-Action doet dit; Content kijkt nooit naar rollen. | #94 |
| Robots-regels toevoegen en weghalen (`POST made-cms/sitemap/robots`, `DELETE made-cms/sitemap/robots/{rule}`) | `Screen::Sitemap` | Staan in het scherm Sitemap. Het CMS weigert een regel voor alle zoekmachines of Googlebot die de hele site, een pagina of de sitemap blokkeert; een andere bot mag je overal weren. | #97 (gebouwd) |
| De scan | Admin, alleen bij `APP_ENV=local` (`EnsureScanAccess`, `CheckScanAccess`) | Schrijft code en inhoud in de site. | #28, #31 |
| Rollen toekennen | `Screen::Editors` | Alleen een admin geeft of neemt `Admin`; de laatste admin houdt die rol; iedereen houdt minstens één rol. | `AssignRoles` |
| Uitnodigen, toegang intrekken en terugzetten, en het adres van een openstaande uitnodiging aanpassen | `Screen::Editors` | Dezelfde regels als bij rollen: alleen een admin nodigt uit met `Admin`, past een admin-uitnodiging aan of trekt een admin in; de laatste admin blijft; je trekt jezelf niet in. | #101 (besluiten 1, 2 en 8), #102, #103 |
| Een link naar een ander scherm ("Bekijk in Links", "Vul in bij Media") | het andere scherm | De link verschijnt alleen als de redacteur dat scherm opent. | CLAUDE.md |

## Regels

- **Admin opent elk scherm**, ook schermen die later worden toegevoegd.
- **Rollen koppelen aan schermen gebeurt alleen in `Role::screens()`.** Een nieuw scherm is een `Screen`-case, wordt daar toegekend en krijgt zijn groep in `Screen::group()`.
- **Toegang geldt per scherm.** Binnen een scherm zijn er geen aparte rechten. Wie het scherm opent, mag alles wat het scherm doet (#82).
- **De middleware van de route (`EnsureScreenAccess`) is de autorisatie.** Een menu-item verbergen is alleen UI. Een handeling die onder een ander scherm valt dan haar route (het kopniveau), bewaakt de server in die route zelf.
- **Content kijkt nooit naar rollen.** De toegang wordt in Http bewaakt.

## Waar het design afwijkt

- **7.3 Beheerder / webmaster:**
  - Het menu toont geen Vindbaarheid. De chips, "Snel naar" en de aandachtspunten noemen wel Redirects en gebroken links ("Herstellen").
  - Besloten: de Beheerder krijgt Links en Redirects. Het menu volgt `Role::screens()`, dus de groep Vindbaarheid verschijnt met die schermen. Beide zijn gebouwd (#93, MADE-212).
- **7.1 Contentbeheerder** ("Menu aanpassen", "Menu's"): menu's beheer je op Pagina's, met een blok per menu (MADE-259). Er komt geen eigen scherm voor.
- **7.4 Eigenaar** ("Openingstijden aanpassen", "Vraag MADE om hulp"): daar is nog geen scherm voor. Dit hoort bij globale inhoud, en daar is nog geen epic voor.

## Besluiten

| Datum | Besluit | Bron |
|---|---|---|
| 2026-10-27 | Vijf vaste rollen, met hun schermen in `Role::screens()`; Admin opent alles. | 9a881df |
| 2026-11-03 | Media kiezen en uploaden vanuit de bewerkschil valt onder Pagina's; de bibliotheek valt onder Media (voorstel). | #49 |
| 2026-11-06 | De Beheerder krijgt Redirects. | #87 (besluit 7), #93 |
| 2026-11-06 | De Beheerder krijgt Links. | #82, #75 |
| 2026-11-06 | Robots-regels vallen onder Sitemap. Meta en sitemap per pagina, en de redirect bij weghalen, vallen onder Pagina's. | #87, #94, #97 |
| 2026-11-06 | Uitnodigen, intrekken en terugzetten vallen onder Gebruikers en rollen, met de admin-regels van rollen toekennen. Een account wordt nooit verwijderd, alleen ingetrokken. | #101 (besluiten 1, 2 en 8) |
| 2026-11-06 | Het accountmenu en je account zijn altijd open voor elke ingelogde redacteur, zonder `Screen`-case. | #101 (besluit 4), #105 |
| 2026-11-07 | Het niveau van een kop kiezen in de bewerkschil valt onder Meta-overzicht; de anderen zien het niveau als label. | #124 (besluit 2), #126 |
| 2026-11-07 | De weergave Koppen naast de Opbouw valt ook onder Meta-overzicht; de anderen zien alleen de Opbouw. | #124 (besluit 3), #127 |
| 2026-11-10 | Uploaden en de alt-tekst van een bestand opslaan staan open voor wie Pagina's of Media opent: één route per handeling, voor de bewerkschil en de bibliotheek. | #51 |
| 2026-11-13 | Bijsnijden, het brandpunt en de bestandsnaam staan open voor wie Pagina's of Media opent; een bestand naar een map verplaatsen is beheer en valt onder Media, ook in de bijsnijd-stap. | #54 (besluit 3) |
| 2026-11-27 | Het Meta-overzicht telt alleen de pagina's die Google toont (gepubliceerd, indexeerbaar, niet verborgen), net als de aandachtspunten. Een concept, een verborgen of een noindex-pagina staat alleen onder "Alle". | #88 |
| 2026-11-27 | Een te lange omschrijving is een aandachtspunt, zodat het Meta-overzicht, de paginadetail en "Vraagt aandacht" dezelfde pagina's tellen. | #88 |
| 2026-11-27 | "Overslaan" in het Meta-overzicht geldt alleen voor de ronde (in het adres); opslaan zet de titel en de omschrijving meteen live. | #88 |
| 2026-11-28 | Het scherm Sitemap zet "in sitemap" per pagina aan of uit (een formulier per rij, dat bij een vinkje meteen opslaat) en maakt de sitemap met de hand opnieuw; de andere redenen (concept, verborgen, noindex) verander je bij de pagina. | #90 |
| 2026-11-28 | Of `public/sitemap.xml` of `public/robots.txt` vóór het CMS gaan, controleert het scherm Sitemap bij het openen; een geplande controle komt pas met de startpagina. | #90 |
| 2026-11-28 | In het CMS alleen Disallow-regels; de vangrails gelden voor regels die Googlebot volgt (alle zoekmachines en Googlebot), zodat een AI-crawler als GPTBot helemaal geweerd kan worden. | #97 |
| 2026-11-29 | "Vul in" bij een foto zonder alt-tekst gaat naar Alt-teksten voor wie dat opent, anders naar Media; zo krijgt de SEO-specialist ook een link. Decoratief maken kan alleen in Alt-teksten. | #95 |
| 2026-12-02 | Wat is er nieuw is altijd open voor elke ingelogde redacteur, zonder `Screen`-case; een item linkt alleen naar een scherm dat de redacteur opent. | #207, #211 |
| 2026-12-05 | Menu's beheer je op Pagina's: een blok per menu, toevoegen, uit het menu halen en de volgorde. Er komt geen eigen scherm Menu's. | MADE-259 |
| 2026-12-05 | Tags geven en beheren valt onder Pagina's. Tags beheren is een scherm onder Pagina's, zonder eigen `Screen`-case. | MADE-260 (besluit C) |
| 2026-12-07 | Een bericht bewerk je met het scherm Nieuws: de bewerkschil, de bewerkmodus en "Bewerken" volgen het scherm van de pagina. Uploaden, kiezen en bijsnijden vanuit de schil staan daarom ook open voor wie Nieuws opent. | MADE-243 |
| 2026-12-09 | Een bericht heeft een eigen scherm onder Nieuws. De kaarten die het met een pagina deelt (Google, Delen, versies) volgen het scherm van de pagina. Als schrijver kies je iemand die Nieuws opent. | MADE-247 |
| 2026-12-09 | Publiceren, inplannen, van de site halen en de datum van een bericht staan open voor wie Nieuws opent, net als De basis: er is geen aparte rol om te publiceren. | MADE-248 |
| 2026-12-09 | Dupliceren, verwijderen en terugzetten volgen het scherm van de pagina, zoals de gedeelde kaarten. Verwijderde berichten staan onderaan Nieuws, zodat wie Pagina's opent maar geen Nieuws ze niet ziet. | MADE-253 |
| 2026-12-10 | Categorieën beheren valt onder Nieuws, voor wie Nieuws opent. Het is een scherm onder Nieuws, zonder eigen `Screen`-case. | MADE-251 (besluit 10) |
| 2026-12-11 | Wie het Meta-overzicht of Sitemap opent, wijzigt daar ook de titel, de omschrijving en "In de sitemap" van een bericht. Nieuws en het scherm van een bericht blijven dicht voor wie Nieuws niet opent. | MADE-252 (besluit 3) |

## Bijwerken

**Bij een nieuw besluit:**

- zet een ○ in de tabel, met het issue in de kolom Stand;
- voeg een regel toe aan Besluiten.

**Bij het bouwen**, in één wijziging:

- pas `Role::screens()` en `tests/Unit/Access/Enums/RoleTest.php` aan;
- maak van de ○ een ✓;
- werk de omschrijving van de rol bij in `lang/nl/roles.php` en `lang/en/roles.php`;
- voeg een regel toe aan `CHANGELOG.md`.
