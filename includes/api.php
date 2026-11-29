<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('FPT_TESTING')) {
    http_response_code(403);
    exit;
}

function fpt_api_list_themes($return)
{
    if (is_array($return)) {
        return $return;
    }
    $rows = [];
    $active = (string) (fpt_active_theme()['id'] ?? 'neutral');
    foreach (fpt_themes() as $id => $theme) {
        $rows[] = fpt_public_theme($theme, $id === $active);
    }

    return fpt_ok('Themes.', ['themes' => $rows, 'active' => $active]);
}

function fpt_api_get_theme($return)
{
    if (is_array($return)) {
        return $return;
    }
    $id = strtolower(fpt_request_text('id', 40));
    $theme = fpt_themes()[$id] ?? null;
    if ($theme === null) {
        return fpt_error(404, 'That theme was not found.');
    }

    return fpt_ok('Theme.', ['theme' => fpt_public_theme($theme, (fpt_active_theme()['id'] ?? '') === $id)]);
}

function fpt_api_install_theme($return)
{
    if (is_array($return)) {
        return $return;
    }
    $input = [
        'id' => fpt_request_text('id', 40),
        'name' => fpt_request_text('name', 80),
        'colors' => [],
        'font' => fpt_request_text('font', 80),
        'css' => fpt_request_text('css', 20000),
        'logo' => fpt_request_text('logo_svg', 100000),
    ];
    $json = fpt_request_text('manifest_json', 20000);
    if ($json !== '') {
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return fpt_error(400, 'manifest_json must be a JSON object.');
        }
        $input = array_merge($input, $decoded);
    }
    $saved = fpt_install_theme($input);
    if (!$saved['ok']) {
        return fpt_error(400, $saved['error']);
    }

    return fpt_ok('Theme saved.', ['id' => $saved['id'], 'theme' => fpt_public_theme(fpt_themes()[$saved['id']], false)]);
}

function fpt_api_activate_theme($return)
{
    if (is_array($return)) {
        return $return;
    }
    $id = strtolower(fpt_request_text('id', 40));
    if (!fpt_activate_theme($id)) {
        return fpt_error(400, 'That theme cannot be activated. It is missing or below 7:1.');
    }

    return fpt_ok('Theme activated.', ['active' => $id]);
}

function fpt_api_delete_theme($return)
{
    if (is_array($return)) {
        return $return;
    }
    $id = strtolower(fpt_request_text('id', 40));
    if (!fpt_delete_theme($id)) {
        return fpt_error(400, 'Built-in themes cannot be deleted, and that theme was not found.');
    }

    return fpt_ok('Theme deleted.', ['deleted' => $id]);
}

function fpt_api_get_page($return)
{
    if (is_array($return)) {
        return $return;
    }

    return fpt_ok('Front page.', ['page' => fpt_page_settings()]);
}

function fpt_api_set_page($return)
{
    if (is_array($return)) {
        return $return;
    }
    $current = fpt_page_settings();
    $texts = $current['texts'];
    $json = fpt_request_text('texts_json', 8000);
    if ($json !== '') {
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return fpt_error(400, 'texts_json must be a JSON object.');
        }
        $texts = $decoded;
    }
    $links = $current['links'];
    $linksJson = fpt_request_text('links_json', 4000);
    if ($linksJson !== '') {
        $decoded = json_decode($linksJson, true);
        if (!is_array($decoded)) {
            return fpt_error(400, 'links_json must be a JSON list.');
        }
        $links = $decoded;
    }
    $saved = fpt_save_page([
        'mode' => fpt_request_text('mode', 20) !== '' ? fpt_request_text('mode', 20) : $current['mode'],
        'redirect_url' => array_key_exists('redirect_url', $_REQUEST) ? fpt_request_text('redirect_url', 300) : $current['redirect_url'],
        'shorten' => fpt_request_text('shorten', 10) !== '' ? fpt_request_text('shorten', 10) : $current['shorten'],
        'texts' => $texts,
        'links' => $links,
    ]);
    if (!$saved['ok']) {
        return fpt_error(400, $saved['error']);
    }

    return fpt_ok('Front page saved.', ['page' => fpt_page_settings()]);
}

/**
 * @param array<string, mixed> $actions
 * @return array<string, mixed>
 */
function fpt_filter_actions($actions)
{
    if (!is_array($actions)) {
        $actions = [];
    }
    $catalog = [
        'list-themes' => ['List themes', 'List front-page themes and their contrast ratios.', false, false, true],
        'get-theme' => ['Get theme', 'Read one theme, including whether it passes 7:1.', false, false, true],
        'install-theme' => ['Install theme', 'Save a theme. Refused when text, button, or link contrast is below 7:1.', true, false, false],
        'activate-theme' => ['Activate theme', 'Use a theme for the front page and the login page. Refused below 7:1.', true, false, true],
        'delete-theme' => ['Delete theme', 'Delete a custom theme. Built-in themes cannot be deleted.', true, true, true],
        'get-front-page' => ['Get front page', 'Read the public front page settings.', false, false, true],
        'set-front-page' => ['Set front page', 'Change the front page text, links, shorten form, or redirect.', true, false, true],
    ];
    foreach ($catalog as $name => [$title, $description, $mutating, $destructive, $idempotent]) {
        $actions[$name] = [
            'title' => $title,
            'description' => $description,
            'mutating' => $mutating,
            'destructive' => $destructive,
            'idempotent' => $idempotent,
            'confirmation' => false,
            'source' => 'front-themes',
            'params' => [],
        ];
    }

    return $actions;
}

/**
 * @param array<string, mixed> $theme
 * @return array<string, mixed>
 */
function fpt_public_theme(array $theme, bool $active): array
{
    return [
        'id' => (string) $theme['id'],
        'name' => (string) $theme['name'],
        'builtin' => !empty($theme['builtin']),
        'active' => $active,
        'colors' => $theme['colors'],
        'contrast' => $theme['contrast'],
        'has_logo' => (string) ($theme['logo'] ?? '') !== '',
    ];
}

function fpt_request_text(string $key, int $limit): string
{
    $value = $_REQUEST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    $value = trim($value);

    return strlen($value) > $limit ? substr($value, 0, $limit) : $value;
}

/**
 * @param array<string, mixed> $extra
 * @return array<string, mixed>
 */
function fpt_ok(string $message, array $extra = []): array
{
    return array_merge(['statusCode' => 200, 'message' => 'success', 'simple' => $message], $extra);
}

/**
 * @return array<string, mixed>
 */
function fpt_error(int $code, string $message): array
{
    return ['statusCode' => $code, 'errorCode' => (string) $code, 'message' => $message, 'simple' => $message];
}
