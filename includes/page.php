<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('FPT_TESTING')) {
    http_response_code(403);
    exit;
}

/**
 * @param array<string, mixed>|null $theme
 */
function fpt_render_front(string $lang, ?array $theme = null, bool $loggedIn = false): string
{
    $theme ??= fpt_active_theme();
    if ($theme === null) {
        return '';
    }
    $settings = fpt_page_settings();
    $texts = $settings['texts'][$lang] ?? $settings['texts']['en'];
    $h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $other = $lang === 'sv' ? 'en' : 'sv';
    $links = '';
    foreach ($settings['links'] as $link) {
        $links .= '<li><a href="' . $h((string) $link['href']) . '">' . $h((string) $link['label']) . '</a></li>';
    }
    $linkBlock = $links !== '' ? '<nav aria-label="' . $h($lang === 'sv' ? 'Länkar' : 'Links') . '"><ul>' . $links . '</ul></nav>' : '';
    $logo = (string) ($theme['logo'] ?? '');
    $logoHtml = $logo !== '' ? '<div class="fpt-logo" aria-hidden="true">' . $logo . '</div>' : '';
    $shorten = '';
    if (fpt_show_shorten($loggedIn, (string) $settings['shorten'])) {
        $shorten = '<form method="post" action="' . $h(fpt_root_url($lang)) . '">'
            . '<input type="hidden" name="fpt_form" value="shorten">'
            . '<p><label for="fpt-url">' . $h($lang === 'sv' ? 'Lång adress' : 'Long address') . '</label></p>'
            . '<input id="fpt-url" name="url" type="url" required inputmode="url" autocomplete="url">'
            . '<button type="submit">' . $h($lang === 'sv' ? 'Skapa kort länk' : 'Create a short link') . '</button></form>';
    }
    $signIn = $loggedIn ? '' : '<p><a href="' . $h(fpt_login_url()) . '">' . $h((string) $texts['sign_in']) . '</a></p>';

    return '<!DOCTYPE html><html lang="' . $h($lang) . '"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . $h((string) $texts['title']) . '</title><style>' . fpt_css($theme) . '</style></head><body data-theme="' . $h((string) $theme['id']) . '">'
        . '<a class="fpt-skip" href="#fpt-main">' . $h($lang === 'sv' ? 'Hoppa till innehållet' : 'Skip to content') . '</a>'
        . '<main id="fpt-main">' . $logoHtml
        . '<h1>' . $h((string) $texts['title']) . '</h1>'
        . '<p>' . $h((string) $texts['intro']) . '</p>'
        . $linkBlock . $shorten . $signIn
        . '<nav aria-label="' . $h($lang === 'sv' ? 'Språk' : 'Language') . '"><a href="' . $h(fpt_root_url($other)) . '" hreflang="' . $h($other) . '" lang="' . $h($other) . '">'
        . $h($other === 'sv' ? 'Svenska' : 'English') . '</a></nav></main></body></html>';
}

/**
 * A stand-in for the YOURLS login markup, using the same ids the injected CSS targets.
 *
 * @param array<string, mixed>|null $theme
 */
function fpt_render_login(string $lang, ?array $theme = null): string
{
    $theme ??= fpt_active_theme();
    if ($theme === null) {
        return '';
    }
    $h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $user = $lang === 'sv' ? 'Användarnamn' : 'Username';
    $pass = $lang === 'sv' ? 'Lösenord' : 'Password';
    $button = $lang === 'sv' ? 'Logga in' : 'Log in';
    $other = $lang === 'sv' ? 'en' : 'sv';

    return '<!DOCTYPE html><html lang="' . $h($lang) . '"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . $h($button) . '</title><style>' . fpt_css($theme) . fpt_login_css($theme) . '</style></head>'
        . '<body class="login" data-theme="' . $h((string) $theme['id']) . '">'
        . '<a class="fpt-skip" href="#username">' . $h($lang === 'sv' ? 'Hoppa till formuläret' : 'Skip to the form') . '</a>'
        . '<main role="main"><div id="login"><h1>' . $h($button) . '</h1><form method="post" action="">'
        . '<p><label for="username">' . $h($user) . '</label><br><input type="text" id="username" name="username" class="text" autocomplete="username"></p>'
        . '<p><label for="password">' . $h($pass) . '</label><br><input type="password" id="password" name="password" class="text" autocomplete="current-password"></p>'
        . '<div id="fpt-auth-modules"></div>'
        . '<p><input type="submit" id="submit" name="submit" value="' . $h($button) . '" class="button"></p>'
        . '</form>'
        . '<nav aria-label="' . $h($lang === 'sv' ? 'Språk' : 'Language') . '"><a href="?lang=' . $h($other) . '" hreflang="' . $h($other) . '" lang="' . $h($other) . '">'
        . $h($other === 'sv' ? 'Svenska' : 'English') . '</a></nav>'
        . '</div></main></body></html>';
}

/**
 * @param array<string, mixed> $theme
 */
function fpt_css(array $theme): string
{
    $colors = is_array($theme['colors'] ?? null) ? $theme['colors'] : [];
    $background = (string) ($colors['background'] ?? '#ffffff');
    $surface = (string) ($colors['surface'] ?? $background);
    $text = (string) ($colors['text'] ?? '#1a1a1a');
    $accent = (string) ($colors['accent'] ?? '#0a2f66');
    $accentText = (string) ($colors['accent_text'] ?? '#ffffff');
    $border = (string) ($colors['border'] ?? '#1a1a1a');
    $focus = (string) ($colors['focus'] ?? $accent);
    $font = (string) ($theme['font'] ?? 'Georgia, serif');
    $extra = (string) ($theme['css'] ?? '');

    return 'body{margin:0;background:' . $background . ';color:' . $text . ';font:1.125rem/1.5 ' . $font . '}'
        . 'main{max-width:40rem;margin:0 auto;padding:2rem 1.25rem}'
        . 'h1{font-size:2rem;line-height:1.3;margin:0 0 1rem;color:' . $text . '}'
        . 'a:any-link{color:' . $accent . '}'
        . 'a.fpt-button:any-link,button,input[type="submit"],#submit{display:inline-flex;align-items:center;justify-content:center;min-height:44px;min-width:44px;margin:.5rem 0;padding:.6rem 1.1rem;background:' . $accent . ';color:' . $accentText . ';border:3px solid ' . $border . ';border-radius:4px;font:inherit;text-decoration:none;cursor:pointer}'
        . 'input[type="text"],input[type="url"],input[type="password"],input.text{display:block;width:min(100%,28rem);min-height:44px;margin:.4rem 0 1rem;padding:.4rem .6rem;color:' . $text . ';background:' . $surface . ';border:2px solid ' . $border . ';border-radius:4px;font:inherit}'
        . 'label{color:' . $text . ';font-weight:700}'
        . '.fpt-skip{position:absolute;left:-999px;top:0;background:' . $surface . ';color:' . $text . ';padding:.5rem 1rem}'
        . '.fpt-skip:focus{left:1rem;top:1rem;z-index:1}'
        . ':focus{outline:none}:focus-visible{outline:3px solid ' . $focus . ';outline-offset:3px}'
        . '.fpt-logo svg{width:8rem;height:auto}'
        . '@media (prefers-reduced-motion: reduce){*{animation:none !important;transition:none !important}}'
        . '@media (forced-colors: active){:focus-visible{outline:3px solid CanvasText}}'
        . $extra;
}

/**
 * More specific than the stock login stylesheet, which loads first.
 *
 * @param array<string, mixed> $theme
 */
function fpt_login_css(array $theme): string
{
    $colors = is_array($theme['colors'] ?? null) ? $theme['colors'] : [];
    $background = (string) ($colors['background'] ?? '#ffffff');
    $surface = (string) ($colors['surface'] ?? $background);
    $text = (string) ($colors['text'] ?? '#1a1a1a');
    $accent = (string) ($colors['accent'] ?? '#0a2f66');
    $accentText = (string) ($colors['accent_text'] ?? '#ffffff');
    $border = (string) ($colors['border'] ?? '#1a1a1a');

    return 'body.login{background:' . $background . ';color:' . $text . '}'
        . 'body.login #login{max-width:28rem}body.login #login p{margin:0 0 .5rem}'
        . 'body.login label,body.login h1{color:' . $text . '}'
        . 'body.login input.text,body.login input[type="text"],body.login input[type="password"]{color:' . $text . ';background:' . $surface . ';border:2px solid ' . $border . '}'
        . 'body.login #submit,body.login input#submit{background:' . $accent . ';color:' . $accentText . ';border:3px solid ' . $border . '}'
        . 'body.login a:any-link{color:' . $accent . '}'
        . 'body.login #error-message,body.login .error{color:' . $text . ';font-weight:700}';
}

function fpt_show_shorten(bool $loggedIn, string $mode): bool
{
    return $loggedIn && $mode === 'users';
}

function fpt_root_url(string $lang): string
{
    $site = defined('YOURLS_SITE') ? rtrim((string) YOURLS_SITE, '/') . '/' : '/';

    return $site . '?lang=' . rawurlencode($lang);
}

function fpt_login_url(): string
{
    if (function_exists('yourls_admin_url')) {
        $url = yourls_admin_url('index.php');
        if (is_string($url) && $url !== '') {
            return $url;
        }
    }

    return '/admin/';
}

function fpt_login_headers(mixed $context = ''): void
{
    if (is_array($context)) {
        $context = (string) ($context[0] ?? '');
    }
    if ($context !== 'login' || headers_sent()) {
        return;
    }
    $GLOBALS['yourls_login_frame_deny'] = true;
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: frame-ancestors 'none'");
}

function fpt_login_style(mixed $context): void
{
    if (is_array($context)) {
        $context = (string) ($context[0] ?? '');
    }
    if ($context !== 'login') {
        return;
    }
    $theme = fpt_active_theme();
    if ($theme === null) {
        return;
    }
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<style id="fpt-login">' . fpt_css($theme) . fpt_login_css($theme) . '</style>';
}

function fpt_login_skip(): void
{
    $lang = fpt_request_lang();
    $label = $lang === 'sv' ? 'Hoppa till inloggningen' : 'Skip to sign-in';
    $heading = $lang === 'sv' ? 'Logga in' : 'Log in';
    $target = '#username';
    if (function_exists('pk_login_order')) {
        $first = pk_login_order()[0] ?? 'passkey';
        if ($first === 'passkey') {
            $target = '#pk-login';
        } elseif ($first === 'external') {
            $target = '#oidc-login-title';
        } else {
            $target = '#pk-password-summary';
        }
    }
    echo '<a class="fpt-skip" href="' . htmlspecialchars($target, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">' . htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</a>';
    echo '<h1 class="fpt-login-title">' . htmlspecialchars($heading, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</h1>';
    echo '<div id="fpt-auth-modules">';
    foreach (fpt_auth_modules() as $module) {
        $id = preg_replace('/[^a-z0-9-]/', '', (string) ($module['id'] ?? '')) ?? '';
        if ($id === '') {
            continue;
        }
        $html = isset($module['html']) && is_string($module['html']) ? $module['html'] : '';
        echo '<section id="fpt-auth-' . htmlspecialchars($id, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">' . $html . '</section>';
    }
    echo '</div>';
}

function fpt_serve_root(): void
{
    $settings = fpt_page_settings();
    if ($settings['mode'] === 'redirect' && $settings['redirect_url'] !== '') {
        if (!headers_sent()) {
            header('Location: ' . $settings['redirect_url'], true, 302);
            header('Cache-Control: no-store');
            header('Referrer-Policy: no-referrer');
            header('X-Frame-Options: DENY');
        }
        exit;
    }
    $preview = strtolower((string) ($_GET['fpt_preview'] ?? ''));
    $theme = null;
    if ($preview !== '' && function_exists('yourls_is_valid_user') && yourls_is_valid_user()) {
        $theme = fpt_themes()[$preview] ?? null;
    }
    $loggedIn = function_exists('yourls_is_valid_user') && yourls_is_valid_user();
    if (!headers_sent()) {
        header('Content-Type: text/html; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store');
        header('X-Frame-Options: DENY');
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src data:; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    }
    echo fpt_render_front(fpt_request_lang(), $theme, $loggedIn);
    exit;
}

function fpt_on_pre_load_template(mixed $request): void
{
    if (is_array($request)) {
        $request = $request[0] ?? '';
    }
    if (fpt_is_root_request($request)) {
        fpt_serve_root();
    }
}

function fpt_on_loader_failed(mixed $request): void
{
    if (is_array($request)) {
        $request = $request[0] ?? '';
    }
    if (fpt_is_root_request($request)) {
        fpt_serve_root();
    }
}

function fpt_shunt_frame_header(mixed $shunt): mixed
{
    return !empty($GLOBALS['yourls_login_frame_deny']) ? true : $shunt;
}

function fpt_ensure_directory_index(): void
{
    if (!defined('YOURLS_ABSPATH') || defined('FPT_TESTING')) {
        return;
    }
    $root = rtrim((string) YOURLS_ABSPATH, '/');
    $index = $root . '/index.php';
    if (is_file($index) || !is_dir($root) || !is_writable($root) || !is_file($root . '/yourls-loader.php')) {
        return;
    }
    file_put_contents($index, "<?php\nrequire __DIR__ . '/yourls-loader.php';\n");
}

function fpt_is_root_request(mixed $request): bool
{
    if (!is_string($request)) {
        return false;
    }
    $request = trim($request);

    return $request === '' || $request === '/';
}
