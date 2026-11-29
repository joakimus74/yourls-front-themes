<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('FPT_TESTING')) {
    http_response_code(403);
    exit;
}

function fpt_register_admin_page(): void
{
    yourls_register_plugin_page('front_themes', 'Front page', 'fpt_admin_page');
}

function fpt_admin_page(): void
{
    $result = ['errors' => [], 'status' => ''];
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (function_exists('yourls_verify_nonce')) {
            yourls_verify_nonce('front_themes', $_POST['nonce'] ?? false);
        }
        $result = fpt_admin_handle($_POST);
    }
    $lang = (string) fpt_option('fpt_admin_lang', 'en') === 'sv' ? 'sv' : 'en';
    echo fpt_render_admin([
        'lang' => $lang,
        'errors' => $result['errors'],
        'status' => $result['status'],
        'themes' => fpt_themes(),
        'active' => (string) (fpt_active_theme()['id'] ?? 'neutral'),
        'page' => fpt_page_settings(),
        'nonce' => function_exists('yourls_create_nonce') ? yourls_create_nonce('front_themes') : '',
        'action' => 'plugins.php?page=front_themes',
        'preview' => (defined('YOURLS_SITE') ? rtrim((string) YOURLS_SITE, '/') . '/' : '/') . '?lang=' . $lang,
    ]);
}

/**
 * @param array<string, mixed> $post
 * @return array{errors: list<array{field: string, message: string}>, status: string}
 */
function fpt_admin_handle(array $post): array
{
    $form = (string) ($post['fpt_form'] ?? '');
    if ($form === 'lang') {
        fpt_set_option('fpt_admin_lang', (string) ($post['fpt_lang'] ?? 'en') === 'sv' ? 'sv' : 'en');

        return ['errors' => [], 'status' => ''];
    }
    if ($form === 'activate') {
        if (!fpt_activate_theme(strtolower((string) ($post['id'] ?? '')))) {
            return ['errors' => [['field' => 'fpt-themes', 'message' => fpt_t('bad_theme')]], 'status' => ''];
        }

        return ['errors' => [], 'status' => fpt_t('saved')];
    }
    if ($form === 'delete') {
        if (!fpt_delete_theme(strtolower((string) ($post['id'] ?? '')))) {
            return ['errors' => [['field' => 'fpt-themes', 'message' => fpt_t('bad_delete')]], 'status' => ''];
        }

        return ['errors' => [], 'status' => fpt_t('saved')];
    }
    if ($form === 'theme') {
        $colors = [];
        foreach (['background', 'surface', 'text', 'muted', 'accent', 'accent_text', 'border', 'focus'] as $key) {
            $colors[$key] = (string) ($post[$key] ?? '');
        }
        $saved = fpt_install_theme([
            'id' => (string) ($post['id'] ?? ''),
            'name' => (string) ($post['name'] ?? ''),
            'colors' => $colors,
            'font' => (string) ($post['font'] ?? ''),
            'css' => (string) ($post['css'] ?? ''),
            'logo' => (string) ($post['logo_svg'] ?? ''),
        ]);
        if (!$saved['ok']) {
            return ['errors' => [['field' => 'fpt-theme-id', 'message' => $saved['error']]], 'status' => ''];
        }

        return ['errors' => [], 'status' => fpt_t('saved')];
    }
    if ($form === 'page') {
        $links = [];
        foreach (preg_split('/\r\n|\r|\n/', (string) ($post['links'] ?? '')) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || !str_contains($line, '|')) {
                continue;
            }
            [$label, $href] = array_map('trim', explode('|', $line, 2));
            $links[] = ['label' => $label, 'href' => $href];
        }
        $saved = fpt_save_page([
            'mode' => (string) ($post['mode'] ?? 'page'),
            'redirect_url' => (string) ($post['redirect_url'] ?? ''),
            'shorten' => (string) ($post['shorten'] ?? 'off'),
            'texts' => [
                'sv' => [
                    'title' => (string) ($post['sv_title'] ?? ''),
                    'intro' => (string) ($post['sv_intro'] ?? ''),
                    'sign_in' => (string) ($post['sv_sign_in'] ?? ''),
                ],
                'en' => [
                    'title' => (string) ($post['en_title'] ?? ''),
                    'intro' => (string) ($post['en_intro'] ?? ''),
                    'sign_in' => (string) ($post['en_sign_in'] ?? ''),
                ],
            ],
            'links' => $links,
        ]);
        if (!$saved['ok']) {
            return ['errors' => [['field' => 'fpt-redirect', 'message' => $saved['error']]], 'status' => ''];
        }

        return ['errors' => [], 'status' => fpt_t('saved')];
    }

    return ['errors' => [], 'status' => ''];
}

/**
 * @param array<string, mixed> $model
 */
function fpt_render_admin(array $model): string
{
    $lang = (string) ($model['lang'] ?? 'en');
    $h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $page = is_array($model['page'] ?? null) ? $model['page'] : fpt_page_settings();
    $texts = is_array($page['texts'] ?? null) ? $page['texts'] : [];
    $errors = is_array($model['errors'] ?? null) ? $model['errors'] : [];
    $alert = '';
    if ($errors !== []) {
        $items = '';
        foreach ($errors as $error) {
            if (is_array($error)) {
                $items .= '<li><a href="#' . $h((string) ($error['field'] ?? '')) . '">' . $h((string) ($error['message'] ?? '')) . '</a></li>';
            }
        }
        $alert = '<div class="fpt-alert" id="fpt-errors" role="alert" tabindex="-1"><h3>' . $h(fpt_t('problem', $lang)) . '</h3><ul>' . $items . '</ul></div>';
    }
    $status = (string) ($model['status'] ?? '');
    $statusHtml = $status !== '' ? '<div class="fpt-status" role="status">' . $h($status) . '</div>' : '';
    $nonce = (string) ($model['nonce'] ?? '');
    $action = (string) ($model['action'] ?? '');
    $rows = '';
    foreach ((array) ($model['themes'] ?? []) as $id => $theme) {
        if (!is_array($theme)) {
            continue;
        }
        $ratios = is_array($theme['contrast'] ?? null) ? $theme['contrast'] : [];
        $ratioText = '';
        foreach ($ratios as $name => $ratio) {
            $ratioText .= $h((string) $name) . ' ' . $h((string) $ratio) . ':1. ';
        }
        $active = (string) $id === (string) ($model['active'] ?? '');
        $rows .= '<tr><th scope="row">' . $h((string) $theme['name']) . '</th><td><code>' . $h((string) $id) . '</code></td><td>'
            . $ratioText . '</td><td>' . ($active ? $h(fpt_t('active', $lang)) : '') . '</td><td>'
            . fpt_mini_form($action, $nonce, 'activate', (string) $id, fpt_t('activate', $lang) . ' ' . (string) $theme['name'])
            . (empty($theme['builtin']) ? fpt_mini_form($action, $nonce, 'delete', (string) $id, fpt_t('delete', $lang) . ' ' . (string) $theme['name']) : '')
            . '</td></tr>';
    }
    $linkLines = '';
    foreach ((array) ($page['links'] ?? []) as $link) {
        if (is_array($link)) {
            $linkLines .= (string) $link['label'] . ' | ' . (string) $link['href'] . "\n";
        }
    }
    $mode = (string) ($page['mode'] ?? 'page');
    $shorten = (string) ($page['shorten'] ?? 'off');

    return '<section class="fpt" lang="' . $h($lang) . '" aria-labelledby="fpt-title"><style>' . fpt_admin_css() . '</style>'
        . '<h2 id="fpt-title">' . $h(fpt_t('title', $lang)) . '</h2><p>' . $h(fpt_t('intro', $lang)) . '</p>'
        . '<p><a href="' . $h((string) ($model['preview'] ?? '/')) . '">' . $h(fpt_t('preview', $lang)) . '</a></p>'
        . $alert . $statusHtml
        . fpt_form_open($action, $nonce, 'lang')
        . '<fieldset><legend>' . $h(fpt_t('language', $lang)) . '</legend>'
        . fpt_radio('fpt-lang-en', 'fpt_lang', 'en', 'English', $lang === 'en')
        . fpt_radio('fpt-lang-sv', 'fpt_lang', 'sv', 'Svenska', $lang === 'sv')
        . '<button type="submit">' . $h(fpt_t('save', $lang)) . '</button></fieldset></form>'
        . '<section aria-labelledby="fpt-themes"><h3 id="fpt-themes">' . $h(fpt_t('themes', $lang)) . '</h3>'
        . '<div class="fpt-scroll" tabindex="0" role="region" aria-label="' . $h(fpt_t('themes', $lang)) . '"><table><caption>' . $h(fpt_t('themes', $lang)) . '</caption><thead><tr>'
        . '<th scope="col">' . $h(fpt_t('name', $lang)) . '</th><th scope="col">' . $h(fpt_t('id', $lang)) . '</th><th scope="col">' . $h(fpt_t('contrast', $lang)) . '</th><th scope="col">' . $h(fpt_t('active', $lang)) . '</th><th scope="col">' . $h(fpt_t('actions', $lang)) . '</th>'
        . '</tr></thead><tbody>' . $rows . '</tbody></table></div></section>'
        . '<section aria-labelledby="fpt-new"><h3 id="fpt-new">' . $h(fpt_t('new_theme', $lang)) . '</h3>'
        . fpt_form_open($action, $nonce, 'theme')
        . fpt_field('fpt-theme-id', 'id', fpt_t('id', $lang), '')
        . fpt_field('fpt-theme-name', 'name', fpt_t('name', $lang), '')
        . fpt_field('fpt-background', 'background', 'background', '#ffffff')
        . fpt_field('fpt-surface', 'surface', 'surface', '#f3f1ea')
        . fpt_field('fpt-text', 'text', 'text', '#1a1a1a')
        . fpt_field('fpt-muted', 'muted', 'muted', '#1a1a1a')
        . fpt_field('fpt-accent', 'accent', 'accent', '#0a2f66')
        . fpt_field('fpt-accent-text', 'accent_text', 'accent_text', '#ffffff')
        . fpt_field('fpt-border', 'border', 'border', '#1a1a1a')
        . fpt_field('fpt-focus', 'focus', 'focus', '#0a2f66')
        . fpt_field('fpt-font', 'font', fpt_t('font', $lang), 'Georgia, serif')
        . '<p><label for="fpt-css">' . $h(fpt_t('css', $lang)) . '</label></p><textarea id="fpt-css" name="css" rows="4"></textarea>'
        . '<p><label for="fpt-logo">' . $h(fpt_t('logo', $lang)) . '</label></p><textarea id="fpt-logo" name="logo_svg" rows="4"></textarea>'
        . '<button type="submit">' . $h(fpt_t('save', $lang)) . '</button></form></section>'
        . '<section aria-labelledby="fpt-page"><h3 id="fpt-page">' . $h(fpt_t('page', $lang)) . '</h3>'
        . fpt_form_open($action, $nonce, 'page')
        . '<fieldset><legend>' . $h(fpt_t('root', $lang)) . '</legend>'
        . fpt_radio('fpt-mode-page', 'mode', 'page', fpt_t('show_page', $lang), $mode === 'page')
        . fpt_radio('fpt-mode-redirect', 'mode', 'redirect', fpt_t('redirect', $lang), $mode === 'redirect')
        . '</fieldset>'
        . fpt_field('fpt-redirect', 'redirect_url', fpt_t('redirect_url', $lang), (string) ($page['redirect_url'] ?? ''))
        . '<fieldset><legend>' . $h(fpt_t('shorten', $lang)) . '</legend>'
        . fpt_radio('fpt-shorten-off', 'shorten', 'off', fpt_t('shorten_off', $lang), $shorten === 'off')
        . fpt_radio('fpt-shorten-users', 'shorten', 'users', fpt_t('shorten_users', $lang), $shorten === 'users')
        . '</fieldset>'
        . fpt_field('fpt-sv-title', 'sv_title', 'sv title', (string) ($texts['sv']['title'] ?? ''))
        . '<p><label for="fpt-sv-intro">sv intro</label></p><textarea id="fpt-sv-intro" name="sv_intro" rows="3">' . $h((string) ($texts['sv']['intro'] ?? '')) . '</textarea>'
        . fpt_field('fpt-en-title', 'en_title', 'en title', (string) ($texts['en']['title'] ?? ''))
        . '<p><label for="fpt-en-intro">en intro</label></p><textarea id="fpt-en-intro" name="en_intro" rows="3">' . $h((string) ($texts['en']['intro'] ?? '')) . '</textarea>'
        . '<p><label for="fpt-links">' . $h(fpt_t('links', $lang)) . '</label></p><p id="fpt-links-hint">' . $h(fpt_t('links_hint', $lang)) . '</p>'
        . '<textarea id="fpt-links" name="links" rows="4" aria-describedby="fpt-links-hint">' . $h($linkLines) . '</textarea>'
        . '<button type="submit">' . $h(fpt_t('save', $lang)) . '</button></form></section></section>';
}

function fpt_form_open(string $action, string $nonce, string $form): string
{
    $h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return '<form method="post" action="' . $h($action) . '"><input type="hidden" name="nonce" value="' . $h($nonce) . '">'
        . '<input type="hidden" name="fpt_form" value="' . $h($form) . '">';
}

function fpt_mini_form(string $action, string $nonce, string $form, string $id, string $label): string
{
    $h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return fpt_form_open($action, $nonce, $form) . '<input type="hidden" name="id" value="' . $h($id) . '"><button type="submit">' . $h($label) . '</button></form>';
}

function fpt_field(string $id, string $name, string $label, string $value): string
{
    $h = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return '<p><label for="' . $h($id) . '">' . $h($label) . '</label></p><input id="' . $h($id) . '" name="' . $h($name) . '" type="text" value="' . $h($value) . '">';
}

function fpt_radio(string $id, string $name, string $value, string $label, bool $checked): string
{
    $h = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return '<label class="fpt-choice" for="' . $h($id) . '"><input id="' . $h($id) . '" name="' . $h($name) . '" type="radio" value="' . $h($value) . '"'
        . ($checked ? ' checked' : '') . '><span>' . $h($label) . '</span></label>';
}

function fpt_t(string $key, ?string $lang = null): string
{
    $lang ??= 'en';
    $strings = [
        'en' => [
            'title' => 'Front page',
            'intro' => 'The public root shows this page. Short links are unchanged. A theme below 7:1 cannot be saved or activated.',
            'preview' => 'Open the front page',
            'language' => 'Language',
            'save' => 'Save',
            'saved' => 'Saved.',
            'problem' => 'There is a problem with the form',
            'themes' => 'Themes',
            'name' => 'Name',
            'id' => 'Id',
            'contrast' => 'Contrast',
            'active' => 'Active',
            'actions' => 'Actions',
            'activate' => 'Activate',
            'delete' => 'Delete',
            'bad_theme' => 'That theme cannot be activated.',
            'bad_delete' => 'Built-in themes stay installed.',
            'new_theme' => 'New theme',
            'font' => 'Font',
            'css' => 'Extra CSS',
            'logo' => 'Logo SVG',
            'page' => 'Front page',
            'root' => 'What the root does',
            'show_page' => 'Show the landing page',
            'redirect' => 'Redirect to an https address',
            'redirect_url' => 'Redirect address',
            'shorten' => 'Shorten form',
            'shorten_off' => 'Off. Visitors cannot create links here.',
            'shorten_users' => 'Show it only to a signed-in user.',
            'links' => 'Links',
            'links_hint' => 'One link per line: Label | https://example.com',
        ],
        'sv' => [
            'title' => 'Startsida',
            'intro' => 'Roten visar den här sidan. Korta länkar ändras inte. Ett tema under 7:1 kan inte sparas eller aktiveras.',
            'preview' => 'Öppna startsidan',
            'language' => 'Språk',
            'save' => 'Spara',
            'saved' => 'Sparat.',
            'problem' => 'Det är ett problem med formuläret',
            'themes' => 'Teman',
            'name' => 'Namn',
            'id' => 'Id',
            'contrast' => 'Kontrast',
            'active' => 'Aktivt',
            'actions' => 'Åtgärder',
            'activate' => 'Aktivera',
            'delete' => 'Ta bort',
            'bad_theme' => 'Det temat kan inte aktiveras.',
            'bad_delete' => 'Inbyggda teman finns kvar.',
            'new_theme' => 'Nytt tema',
            'font' => 'Typsnitt',
            'css' => 'Extra CSS',
            'logo' => 'Logotyp, SVG',
            'page' => 'Startsida',
            'root' => 'Vad roten gör',
            'show_page' => 'Visa landningssidan',
            'redirect' => 'Skicka vidare till en https-adress',
            'redirect_url' => 'Adress att skicka till',
            'shorten' => 'Formulär för korta länkar',
            'shorten_off' => 'Av. Besökare kan inte skapa länkar här.',
            'shorten_users' => 'Visa det bara för en inloggad användare.',
            'links' => 'Länkar',
            'links_hint' => 'En länk per rad: Etikett | https://example.com',
        ],
    ];

    return $strings[$lang][$key] ?? $strings['en'][$key] ?? $key;
}

function fpt_admin_css(): string
{
    return <<<'CSS'
.fpt{color:#1a1a1a;background:#ffffff;font-size:1.125rem;line-height:1.5;max-width:72rem}
.fpt h2,.fpt h3{color:#1a1a1a;line-height:1.3}
.fpt h2{font-size:2rem}
.fpt a:any-link{color:#0a2f66}
.fpt :focus{outline:none}
.fpt :focus-visible{outline:3px solid #0a2f66;outline-offset:3px}
.fpt input,.fpt button,.fpt textarea{font:inherit;color:#1a1a1a;background:#ffffff}
.fpt input[type="text"],.fpt textarea{display:block;width:min(100%,40rem);min-height:44px;border:2px solid #1a1a1a;border-radius:4px;padding:.4rem .6rem;margin:.25rem 0 .75rem}
.fpt button{min-height:44px;min-width:44px;margin:.4rem .4rem .4rem 0;padding:.5rem 1rem;border:3px solid #0a2f66;border-radius:4px;background:#0a2f66;color:#ffffff;cursor:pointer}
.fpt .fpt-choice{display:flex;gap:.75rem;align-items:flex-start;min-height:44px;padding:.4rem 0}
.fpt input[type="radio"]{width:1.5rem;height:1.5rem}
.fpt section{background:#f3f1ea;border:2px solid #1a1a1a;padding:.25rem 1rem 1rem;margin:1rem 0}
.fpt table{border-collapse:collapse;width:100%;background:#ffffff}
.fpt caption{text-align:left;font-weight:700}
.fpt th,.fpt td{border:2px solid #1a1a1a;padding:.5rem;text-align:left;vertical-align:top}
.fpt .fpt-alert{background:#fdecee;color:#6f1222;border:3px solid #6f1222;padding:.75rem 1rem}
.fpt .fpt-alert h3,.fpt .fpt-alert a{color:#6f1222}
.fpt .fpt-status{background:#e7f4ea;color:#0e2a16;border:3px solid #0e2a16;padding:.75rem 1rem}
.fpt .fpt-scroll{overflow-x:auto}
@media (forced-colors: active){.fpt :focus-visible{outline:3px solid CanvasText}}
CSS;
}
