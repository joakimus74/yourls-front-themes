<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('FPT_TESTING')) {
    http_response_code(403);
    exit;
}

function fpt_option(string $name, mixed $default = null): mixed
{
    if (!function_exists('yourls_get_option')) {
        return $default;
    }
    $value = yourls_get_option($name);

    return $value === false || $value === null ? $default : $value;
}

function fpt_set_option(string $name, mixed $value): void
{
    if (!function_exists('yourls_get_option')) {
        return;
    }
    if (yourls_get_option($name) === false) {
        yourls_add_option($name, $value);
        return;
    }
    yourls_update_option($name, $value);
}

/**
 * @return array<string, array<string, mixed>>
 */
function fpt_custom_themes(): array
{
    $stored = fpt_option('fpt_custom_themes', []);
    if (!is_array($stored)) {
        return [];
    }
    $themes = [];
    foreach ($stored as $id => $theme) {
        if (!is_string($id) || !is_array($theme) || isset(fpt_builtin_themes()[$id])) {
            continue;
        }
        $clean = fpt_normalize_theme($id, $theme, false);
        if ($clean !== null) {
            $themes[$id] = $clean;
        }
    }

    return $themes;
}

/**
 * @param array<string, mixed> $input
 * @return array{ok: bool, error: string, id: string}
 */
function fpt_install_theme(array $input): array
{
    $id = strtolower(trim((string) ($input['id'] ?? '')));
    if (isset(fpt_builtin_themes()[$id])) {
        return ['ok' => false, 'error' => 'That theme is built in.', 'id' => $id];
    }
    $theme = fpt_normalize_theme($id, $input, false);
    if ($theme === null) {
        return ['ok' => false, 'error' => 'The theme was refused. Text, buttons, and links must each be at least 7:1, and CSS cannot load anything.', 'id' => $id];
    }
    $stored = fpt_option('fpt_custom_themes', []);
    if (!is_array($stored)) {
        $stored = [];
    }
    $stored[$id] = $input;
    $stored[$id]['id'] = $id;
    $stored[$id]['logo'] = $theme['logo'];
    $stored[$id]['css'] = $theme['css'];
    fpt_set_option('fpt_custom_themes', $stored);

    return ['ok' => true, 'error' => '', 'id' => $id];
}

function fpt_delete_theme(string $id): bool
{
    $id = strtolower($id);
    if (isset(fpt_builtin_themes()[$id]) || !isset(fpt_custom_themes()[$id])) {
        return false;
    }
    $stored = fpt_option('fpt_custom_themes', []);
    if (!is_array($stored)) {
        return false;
    }
    unset($stored[$id]);
    fpt_set_option('fpt_custom_themes', $stored);
    if ((string) fpt_option('fpt_active', 'neutral') === $id) {
        fpt_set_option('fpt_active', 'neutral');
    }

    return true;
}

/**
 * @return array<string, mixed>
 */
function fpt_page_settings(): array
{
    $stored = fpt_option('fpt_page', []);
    if (!is_array($stored)) {
        $stored = [];
    }
    $mode = (string) ($stored['mode'] ?? 'page');
    if (!in_array($mode, ['page', 'redirect'], true)) {
        $mode = 'page';
    }
    $shorten = (string) ($stored['shorten'] ?? 'off');
    if (!in_array($shorten, ['off', 'users'], true)) {
        $shorten = 'off';
    }
    $redirect = fpt_safe_https_url((string) ($stored['redirect_url'] ?? ''));
    $texts = fpt_page_texts(is_array($stored['texts'] ?? null) ? $stored['texts'] : []);

    return [
        'mode' => $mode,
        'redirect_url' => $redirect,
        'shorten' => $shorten,
        'texts' => $texts,
        'links' => fpt_clean_links(is_array($stored['links'] ?? null) ? $stored['links'] : []),
    ];
}

/**
 * @param array<string, mixed> $input
 * @return array{ok: bool, error: string}
 */
function fpt_save_page(array $input): array
{
    $mode = (string) ($input['mode'] ?? 'page');
    if (!in_array($mode, ['page', 'redirect'], true)) {
        return ['ok' => false, 'error' => 'Choose a page or a redirect.'];
    }
    $redirect = fpt_safe_https_url((string) ($input['redirect_url'] ?? ''));
    if ($mode === 'redirect' && $redirect === '') {
        return ['ok' => false, 'error' => 'A redirect needs an https address.'];
    }
    $shorten = (string) ($input['shorten'] ?? 'off');
    if (!in_array($shorten, ['off', 'users'], true)) {
        $shorten = 'off';
    }
    fpt_set_option('fpt_page', [
        'mode' => $mode,
        'redirect_url' => $redirect,
        'shorten' => $shorten,
        'texts' => fpt_page_texts(is_array($input['texts'] ?? null) ? $input['texts'] : []),
        'links' => fpt_clean_links(is_array($input['links'] ?? null) ? $input['links'] : []),
    ]);

    return ['ok' => true, 'error' => ''];
}

/**
 * @param array<string, mixed> $stored
 * @return array<string, array<string, string>>
 */
function fpt_page_texts(array $stored): array
{
    $defaults = [
        'sv' => [
            'title' => 'Korta länkar',
            'intro' => 'En kort adress för en lång länk. Logga in om du ska skapa en ny.',
            'sign_in' => 'Logga in',
        ],
        'en' => [
            'title' => 'Short links',
            'intro' => 'A short address for a long link. Sign in if you need to create one.',
            'sign_in' => 'Sign in',
        ],
    ];
    foreach (['sv', 'en'] as $lang) {
        $incoming = is_array($stored[$lang] ?? null) ? $stored[$lang] : [];
        foreach ($defaults[$lang] as $key => $default) {
            $value = trim(strip_tags((string) ($incoming[$key] ?? '')));
            $value = preg_replace('/[\x00-\x1F\x7F]/', '', $value) ?? '';
            if ($value !== '') {
                $defaults[$lang][$key] = substr($value, 0, $key === 'intro' ? 400 : 80);
            }
        }
    }

    return $defaults;
}

/**
 * @param list<mixed> $links
 * @return list<array{label: string, href: string}>
 */
function fpt_clean_links(array $links): array
{
    $clean = [];
    foreach ($links as $link) {
        if (!is_array($link) || count($clean) >= 8) {
            continue;
        }
        $label = trim(preg_replace('/[\x00-\x1F\x7F]/', '', strip_tags((string) ($link['label'] ?? ''))) ?? '');
        $href = fpt_safe_https_url((string) ($link['href'] ?? ''));
        if ($label === '' || $href === '') {
            continue;
        }
        $clean[] = ['label' => substr($label, 0, 80), 'href' => $href];
    }

    return $clean;
}

function fpt_safe_https_url(string $url): string
{
    $url = trim($url);
    if ($url === '' || strlen($url) > 300 || preg_match('/[\s\x00-\x1F\\\\]/', $url)) {
        return '';
    }
    $parts = parse_url($url);
    if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || !isset($parts['host']) || isset($parts['user'])) {
        return '';
    }
    $host = strtolower((string) $parts['host']);
    if (!preg_match('/^[a-z0-9.-]+\.[a-z]{2,24}$/', $host) || str_contains($host, '..')) {
        return '';
    }

    return $url;
}

function fpt_request_lang(): string
{
    $query = strtolower((string) ($_GET['lang'] ?? ''));
    if (in_array($query, ['sv', 'en'], true)) {
        return $query;
    }
    $header = strtolower((string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''));
    if (preg_match('/^\s*sv\b/', $header) || str_contains($header, 'sv-')) {
        return 'sv';
    }

    return 'en';
}
