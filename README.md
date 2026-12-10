# Front Page & Themes for YOURLS

[![Listed in Awesome YOURLS!](https://img.shields.io/badge/Awesome-YOURLS-C5A3BE)](https://github.com/YOURLS/awesome-yourls/)

🇸🇪 [Svensk version längre ner](#svenska)

A public landing page for the YOURLS root, and themes shared by that page and the login screen. Short links and QR codes are unchanged: a keyword still goes through `yourls-go.php`.

The public themes are **Neutral** and **Neutral dark**. Both pass 7:1 for text, buttons, and links. A theme that does not is refused. This package has no personal or city brand. Another plugin can add themes with the `fpt_themes` filter.

License: MIT.

## Install

Clone this repository into `user/plugins/yourls-front-themes` and activate **Front Page & Themes**. Open **Front page** in the admin menu.

The site root then shows the landing page instead of a 403. Choose **Redirect** if the root should send people to an `https` address instead.

In redirect mode the site root never runs PHP, so a request such as `/?something=…` is sent away. Other plugins in this set call `yourls-loader.php` for that reason. `?lang=sv` and `?lang=en` apply only while the root is a page. They do not apply when the root is a redirect.

## Front page

The page has a title, a short introduction, an optional list of `https` links, and a link to sign in. The shorten form is off. You can show it only to a signed-in user. Visitors cannot create links on the public page.

Swedish and English texts are editable. `?lang=sv` or `?lang=en` switches language. The page also reads `Accept-Language`.

## Themes

A theme is a small manifest:

- `colors`: `background`, `surface`, `text`, `muted`, `accent`, `accent_text`, `border`, `focus`
- `font`: a font stack, not a remote file
- optional `logo` SVG
- optional `css`

Text on the background, text on the surface, muted text, the button label, and links must each be at least **7:1**. The admin shows the ratios. Saving or activating a theme below 7:1 is refused.

You can paste a theme in the admin or send `manifest_json` through the API. A zip may contain only `theme.json`, `extra.css`, and `logo.svg`. Scripts, remote `url()`, and `@import` are removed. Nothing in a theme is requested from the network when a page is shown.

The active theme is also injected into the YOURLS login page. The password form itself is unchanged. Later sign-in methods can register on `fpt_auth_modules`; this version ships none.

If Affiliate Switch is also active and still on its neutral theme, its disclosure pages use these colours.

## With AI Connector

`list_themes`, `get_theme`, and `get_front_page` are read-only. `install_theme` creates a theme and is refused below 7:1. `activate_theme` and `set_front_page` change settings and are not destructive. `delete_theme` deletes a custom theme and is marked destructive. Built-in themes cannot be deleted.

Requires YOURLS 1.10.5 or newer and PHP 8.1 or newer. To upgrade, replace this folder. Settings stay in the database. Deactivating does not delete them.

## Upgrade and uninstall

Replace this directory, or pull the latest commit, to upgrade. When this plugin needs a library, `vendor/` is already included. Settings stay in the YOURLS database. Deactivating or deleting the plugin does not delete those settings. If password sign-in was turned off, put `define('YOURLS_PASSKEY_PASSWORD_LOGIN', true);` in `user/config.php` before removing [Passkeys](https://github.com/joakimus74/yourls-passkeys), or deactivate that plugin and the password form returns.

## Security

A root redirect accepts only an `https` URL with a normal host. Theme CSS cannot contain `url(` or `@import`. SVG logos keep a small set of drawing elements. In redirect mode the site root never runs PHP; other plugins must use `yourls-loader.php`.

Report a vulnerability privately to the maintainer of the install. Do not open a public issue that includes a working exploit, a live token, or a recovery code. See [SECURITY.md](SECURITY.md).

## Accessibility

Pages this plugin renders aim at WCAG 2.2 AAA for contrast, target size, and keyboard use, and at least AA elsewhere. Text, buttons, and links it colours are at least 7:1. Focus is a 3px outline. Action controls are at least 44px on the short side. Errors are exposed as alerts. This is not a certificate for unmodified YOURLS admin screens.

## Other plugins

- [AI Connector](https://github.com/joakimus74/yourls-ai-connector)
- [QR Styles](https://github.com/joakimus74/yourls-qr-styles)
- [Affiliate Switch](https://github.com/joakimus74/yourls-affiliate-switch)
- [Passkeys](https://github.com/joakimus74/yourls-passkeys)
- [External sign-in](https://github.com/joakimus74/yourls-oidc-login)
- [Link check](https://github.com/joakimus74/yourls-link-checker)
- [Hide Version](https://github.com/joakimus74/yourls-hide-version)

## How AI was used

This plugin was built with heavy AI assistance, using Cursor cloud agents between November and December 2026. The exact model version for each change was not recorded. I (Joakim Uppsäll-Sjögren) decided what it should do, wrote the requirements, including the accessibility goals, and tested it on my own live YOURLS install. Most of the code, tests and documentation were written by the AI agents, which is why the commits are by `Cursor Agent`. Every change was checked against the automated tests before it was published.

If you find a bug or a security issue, please open an issue.

---

<a id="svenska"></a>

## Svenska

Front Page & Themes ger en publik startsida på YOURLS-roten och teman för den sidan och inloggningen. Korta länkar och QR-koder fungerar som förut. Ett nyckelord går fortfarande via `yourls-go.php`.

Publika teman är **Neutral** och **Neutral mörk**. Båda klarar 7:1 för text, knappar och länkar. Ett tema som inte gör det nekas. Det här paketet har inget personligt eller kommunalt varumärke. Ett annat tillägg kan lägga till teman med filtret `fpt_themes`.

Licens: MIT.

### Installera

Klona det här förrådet till `user/plugins/yourls-front-themes` och aktivera **Front Page & Themes**. Öppna **Front page** i adminmenyn.

Roten visar då startsidan i stället för en 403. Välj **Redirect** om roten i stället ska skicka besökare till en `https`-adress.

I omdirigeringsläge kör PHP aldrig på roten, så `/?något=…` skickas bort. Andra tillägg i det här paketet anropar därför `yourls-loader.php`. `?lang=sv` och `?lang=en` gäller bara när roten är en sida, inte när den är en omdirigering.

### Startsida

Sidan har en rubrik, en kort introduktion, en valfri lista med `https`-länkar och en länk för att logga in. Formuläret för att skapa korta länkar är av. Det kan visas bara för en inloggad användare. Besökare kan inte skapa länkar på den publika sidan.

Svenska och engelska texter kan ändras. `?lang=sv` eller `?lang=en` byter språk. Sidan läser också `Accept-Language`.

### Teman

Ett tema är ett litet manifest:

- `colors`: `background`, `surface`, `text`, `muted`, `accent`, `accent_text`, `border`, `focus`
- `font`: en följd av typsnitt, inte en fil från nätet
- valfri `logo` som SVG
- valfri `css`

Text på bakgrunden, text på ytan, dämpad text, texten på knappen och länkar måste var och en ha minst **7:1**. Admin visar förhållandena. Ett tema under 7:1 går inte att spara eller aktivera.

Du kan klistra in ett tema i admin eller skicka `manifest_json` via API:et. En zip får bara innehålla `theme.json`, `extra.css` och `logo.svg`. Skript, `url()` till en annan adress och `@import` tas bort. Ingen adress hämtas när sidan visas.

Det aktiva temat läggs också in på YOURLS inloggningssida. Inloggningsformuläret är detsamma. Temat ändrar bara utseendet. Fler inloggningssätt kan läggas till senare via filtret `fpt_auth_modules`. Inga sådana finns i den här versionen.

Om Affiliate Switch också är aktivt och fortfarande har sitt neutrala tema, använder dess redovisningssidor de här färgerna.

### Med AI Connector

`list_themes`, `get_theme` och `get_front_page` kan bara läsas. `install_theme` skapar ett tema och nekas under 7:1. `activate_theme` och `set_front_page` ändrar inställningar och förstör inget. `delete_theme` tar bort ett eget tema och är markerat som förstörande. Inbyggda teman kan inte tas bort.

Kräver YOURLS 1.10.5 eller nyare och PHP 8.1 eller nyare. För att uppgradera, byt ut den här mappen. Inställningarna ligger kvar i databasen. Att inaktivera tar inte bort dem.

### Uppgradering och avinstallation

Byt ut den här mappen, eller hämta den senaste commiten, för att uppgradera. När tillägget behöver ett bibliotek finns `vendor/` redan med. Inställningarna ligger kvar i YOURLS-databasen. Att inaktivera eller ta bort tillägget tar inte bort de inställningarna. Om lösenordsinloggning var avstängd, lägg `define('YOURLS_PASSKEY_PASSWORD_LOGIN', true);` i `user/config.php` innan du tar bort [Passkeys](https://github.com/joakimus74/yourls-passkeys). Du kan i stället inaktivera det tillägget, så kommer lösenordsformuläret tillbaka.

### Säkerhet

En omdirigering från roten tar bara emot en `https`-adress med ett vanligt värdnamn. Temats CSS får inte innehålla `url(` eller `@import`. SVG-logotyper behåller en liten grupp element som ritar. I omdirigeringsläge kör PHP aldrig på roten. Andra tillägg måste använda `yourls-loader.php`.

Rapportera en sårbarhet privat till den som sköter installationen. Öppna inte en publik issue som innehåller ett fungerande exploit, en aktiv token eller en återställningskod. Se [SECURITY.md](SECURITY.md).

### Tillgänglighet

Sidor som det här tillägget visar siktar på WCAG 2.2 AAA för kontrast, klickytor och tangentbord. I övrigt är målet minst AA. Text, knappar och länkar som det färgar har minst 7:1. Fokus är en kontur på 3px. Kontroller för åtgärder är minst 44px på den korta sidan. Fel visas som alerts. Det här är inte ett certifikat för YOURLS adminsidor som inte har ändrats.

### Andra tillägg

- [AI Connector](https://github.com/joakimus74/yourls-ai-connector)
- [QR Styles](https://github.com/joakimus74/yourls-qr-styles)
- [Affiliate Switch](https://github.com/joakimus74/yourls-affiliate-switch)
- [Passkeys](https://github.com/joakimus74/yourls-passkeys)
- [External sign-in](https://github.com/joakimus74/yourls-oidc-login)
- [Link check](https://github.com/joakimus74/yourls-link-checker)
- [Hide Version](https://github.com/joakimus74/yourls-hide-version)

### Så användes AI

Det här tillägget byggdes med mycket hjälp av AI, med Cursors molnagenter mellan november och december 2026. Exakt vilken modellversion som användes för varje ändring sparades inte. Jag (Joakim Uppsäll-Sjögren) bestämde vad det skulle göra, skrev kraven, bland annat målen för tillgänglighet, och testade det på min egen YOURLS-installation som är i drift. Det mesta av koden, testerna och dokumentationen skrevs av AI-agenterna. Därför står commitarna på `Cursor Agent`. Varje ändring kontrollerades mot de automatiska testerna innan den publicerades.

Om du hittar ett fel eller ett säkerhetsproblem, öppna gärna en issue.
