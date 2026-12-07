<?php

declare(strict_types=1);

define('FPT_TESTING', true);

$fptRoot = dirname(__DIR__);
foreach (['contrast.php', 'sanitize.php', 'themes.php', 'store.php', 'zip.php', 'page.php', 'api.php', 'admin.php', 'plugin.php'] as $file) {
    $path = $file === 'plugin.php' ? $fptRoot . '/plugin.php' : $fptRoot . '/includes/' . $file;
    if ($file !== 'plugin.php') {
        require $path;
    }
    $lint = shell_exec('php -l ' . escapeshellarg($path) . ' 2>&1');
    check(is_string($lint) && str_contains($lint, 'No syntax errors'), 'front syntax ' . $file);
}

foreach (fpt_builtin_themes() as $id => $theme) {
    $report = fpt_color_report($theme['colors']);
    check($report['ok'], $id . ' theme passes 7:1');
}
check(fpt_is_root_request('') && fpt_is_root_request('/') && !fpt_is_root_request('demo'), 'only the site root is the front page');
check(fpt_show_shorten(false, 'users') === false && fpt_show_shorten(true, 'off') === false && fpt_show_shorten(true, 'users') === true, 'the shorten form stays off unless a signed-in user is allowed');

$pale = fpt_install_theme([
    'id' => 'pale',
    'name' => 'Pale',
    'colors' => [
        'background' => '#ffffff',
        'surface' => '#ffffff',
        'text' => '#0072ce',
        'muted' => '#0072ce',
        'accent' => '#0072ce',
        'accent_text' => '#ffffff',
        'border' => '#0072ce',
        'focus' => '#0072ce',
    ],
]);
check($pale['ok'] === false, 'a theme below 7:1 is refused');
check(fpt_sanitize_css('@import url(https://evil.example/a.css); body{color:red}') === '', 'theme CSS cannot import a remote file');
check(fpt_sanitize_css('body{color:#1a1a1a}') === 'body{color:#1a1a1a}', 'plain theme CSS is kept');
$logo = fpt_sanitize_svg('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><script>alert(1)</script><rect width="10" height="10" fill="#0a2f66"/></svg>');
check($logo !== '' && !str_contains(strtolower($logo), 'script'), 'a theme logo loses scripts');

$installed = fpt_install_theme([
    'id' => 'ink',
    'name' => 'Ink',
    'colors' => fpt_builtin_themes()['neutral']['colors'],
    'css' => 'main{max-width:36rem}',
]);
check($installed['ok'] === true && isset(fpt_themes()['ink']), 'a 7:1 theme can be saved');
check(fpt_activate_theme('ink') && (fpt_active_theme()['id'] ?? '') === 'ink', 'a saved theme can be activated');
check(fpt_activate_theme('missing') === false, 'a missing theme cannot be activated');
check(fpt_delete_theme('neutral') === false && fpt_delete_theme('ink') === true, 'built-in themes stay and a custom theme can be deleted');

$_GET = ['lang' => 'sv'];
$front = fpt_render_front('sv', fpt_builtin_themes()['neutral'], false);
check(str_contains($front, 'lang="sv"') && str_contains($front, '<h1>') && str_contains($front, 'Hoppa till innehållet'), 'the Swedish front page has a heading and a skip link');
check(!str_contains($front, '<form'), 'the public front page has no shorten form');
check(str_contains($front, 'prefers-reduced-motion'), 'motion can be reduced');
$withForm = fpt_render_front('sv', fpt_builtin_themes()['neutral'], true);
fpt_save_page(['mode' => 'page', 'shorten' => 'users', 'redirect_url' => '', 'texts' => [], 'links' => []]);
$withForm = fpt_render_front('sv', fpt_builtin_themes()['neutral'], true);
check(str_contains($withForm, 'for="fpt-url"') && fpt_show_shorten(true, fpt_page_settings()['shorten']), 'a signed-in user can see the shorten form when it is enabled');
$public = fpt_render_front('sv', fpt_builtin_themes()['neutral'], false);
check(!str_contains($public, 'for="fpt-url"'), 'a visitor still does not see the shorten form');
$savedRedirect = fpt_save_page(['mode' => 'redirect', 'redirect_url' => 'https://example.com/start', 'shorten' => 'off', 'texts' => [], 'links' => []]);
check($savedRedirect['ok'] && fpt_page_settings()['redirect_url'] === 'https://example.com/start', 'the root can redirect to an https address');
check(fpt_save_page(['mode' => 'redirect', 'redirect_url' => 'javascript:alert(1)', 'texts' => [], 'links' => []])['ok'] === false, 'a script redirect is refused');

$login = fpt_render_login('sv', fpt_builtin_themes()['neutral']);
check(str_contains($login, 'lang="sv"') && str_contains($login, 'for="username"') && str_contains($login, 'id="submit"') && str_contains($login, '<h1>') && str_contains($login, 'id="fpt-auth-modules"'), 'the Swedish login page is labelled and has a slot for later sign-in methods');
check(str_contains($login, 'prefers-reduced-motion') && str_contains($login, '#submit'), 'login styles include the button and reduced motion');
$dark = fpt_render_front('en', fpt_builtin_themes()['neutral-dark'], false);
check(str_contains($dark, 'lang="en"') && str_contains($dark, '#121212'), 'the dark theme can render the front page');

$zip = new ZipArchive();
$zipPath = sys_get_temp_dir() . '/fpt-theme.zip';
$zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$zip->addFromString('theme.json', json_encode([
    'id' => 'archive',
    'name' => 'Archive',
    'colors' => fpt_builtin_themes()['neutral']['colors'],
]));
$zip->addFromString('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 8 8"><rect width="8" height="8" fill="#0a2f66"/></svg>');
$zip->close();
$imported = fpt_theme_from_zip((string) file_get_contents($zipPath));
check($imported['ok'] === true && ($imported['theme']['id'] ?? '') === 'archive', 'a theme zip is read');
unlink($zipPath);
$bad = new ZipArchive();
$badPath = sys_get_temp_dir() . '/fpt-bad.zip';
$bad->open($badPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$bad->addFromString('../theme.php', '<?php echo 1;');
$bad->close();
$rejected = fpt_theme_from_zip((string) file_get_contents($badPath));
check($rejected['ok'] === false, 'a theme zip cannot climb out of its folder');
unlink($badPath);

$admin = fpt_render_admin([
    'lang' => 'en',
    'errors' => [['field' => 'fpt-theme-id', 'message' => 'Contrast is too low.']],
    'status' => '',
    'themes' => fpt_builtin_themes(),
    'active' => 'neutral',
    'page' => fpt_page_settings(),
    'nonce' => 'nonce',
    'action' => 'plugins.php?page=front_themes',
    'preview' => '/?lang=en',
]);
check(str_contains($admin, 'role="alert"') && str_contains($admin, '<fieldset>') && !str_contains($admin, 'tabindex="1"'), 'the theme admin announces errors and groups choices');
preg_match_all('/<input\b(?![^>]*type="hidden")[^>]*>/', $admin, $inputs);
foreach ($inputs[0] as $tag) {
    if (!preg_match('/\bid="([^"]+)"/', $tag, $id)) {
        check(false, 'input has an id: ' . $tag);
        continue;
    }
    check(str_contains($admin, 'for="' . $id[1] . '"'), 'label for ' . $id[1]);
}
check(fpt_t('title', 'sv') === 'Startsida', 'Swedish admin strings exist');
check(fpt_auth_modules() === [], 'no sign-in modules are built in yet');
