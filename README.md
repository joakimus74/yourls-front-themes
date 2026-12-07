# Front Page & Themes for YOURLS

A public landing page for the YOURLS root, and themes shared by that page and the login screen. Short links and QR codes are unchanged: a keyword still goes through `yourls-go.php`.

The public themes are **Neutral** and **Neutral dark**. Both pass 7:1 for text, buttons, and links. A theme that does not is refused. This package has no personal or city brand. Another plugin can add themes with the `fpt_themes` filter.

License: MIT.

## Install

Copy `plugin/front-themes` to `user/plugins/front-themes` and activate **Front Page & Themes**. Open **Front page** in the admin menu.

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

Requires YOURLS 1.10.5 or newer and PHP 8.1 or newer. To upgrade, replace this folder. Settings stay in the database. Deactivating does not delete them. See [Upgrade and uninstall](../../README.md#upgrade-and-uninstall).

## Svenska

Front Page & Themes ger en publik startsida på YOURLS-roten och teman för den sidan och inloggningen. Korta länkar och QR-koder fungerar som förut.

Publika teman är **Neutral** och **Neutral mörk**. Text, knappar och länkar måste ha minst 7:1. Ett tema under det går inte att spara eller aktivera. Det här paketet har inget personligt eller kommunalt varumärke.

Formuläret för att skapa korta länkar är av. Det kan visas bara för en inloggad användare. Besökare kan inte skapa länkar på den publika sidan.

Roten kan i stället skicka vidare till en https-adress. I omdirigeringsläge kör PHP aldrig på roten, så `/?något=…` skickas bort. Andra tillägg i det här paketet anropar därför `yourls-loader.php`. `?lang=sv` och `?lang=en` gäller bara när roten är en sida, inte när den är en omdirigering. Texterna kan ändras.

Ett tema är färger, ett typsnitt, valfri SVG-logotyp och valfri CSS. Skript, `url()` och `@import` tas bort. Ingen adress hämtas när sidan visas.

Inloggningsformuläret är detsamma. Temat ändrar bara utseendet. Fler inloggningssätt kan läggas till senare via filtret `fpt_auth_modules`. Inga sådana finns i den här versionen.
