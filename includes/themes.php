<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('FPT_TESTING')) {
    http_response_code(403);
    exit;
}

/**
 * @return array<string, array<string, mixed>>
 */
function fpt_builtin_themes(): array
{
    $themes = [];
    $root = (defined('FPT_PLUGIN_DIR') ? FPT_PLUGIN_DIR : dirname(__DIR__)) . '/themes';
    foreach (['neutral', 'neutral-dark'] as $id) {
        $file = $root . '/' . $id . '/theme.json';
        if (!is_file($file)) {
            continue;
        }
        $decoded = json_decode((string) file_get_contents($file), true);
        if (!is_array($decoded)) {
            continue;
        }
        $theme = fpt_normalize_theme($id, $decoded, true);
        if ($theme !== null) {
            $themes[$id] = $theme;
        }
    }

    return $themes;
}

/**
 * @return array<string, array<string, mixed>>
 */
function fpt_themes(): array
{
    $themes = fpt_builtin_themes();
    if (function_exists('yourls_apply_filter')) {
        $filtered = yourls_apply_filter('fpt_themes', $themes);
        if (is_array($filtered)) {
            foreach ($filtered as $id => $theme) {
                if (!is_string($id) || !is_array($theme) || isset($themes[$id])) {
                    continue;
                }
                $clean = fpt_normalize_theme($id, $theme, false);
                if ($clean !== null) {
                    $themes[$id] = $clean;
                }
            }
        }
    }
    foreach (fpt_custom_themes() as $id => $theme) {
        if (!isset($themes[$id])) {
            $themes[$id] = $theme;
        }
    }

    return $themes;
}

/**
 * @param array<string, mixed> $input
 * @return array<string, mixed>|null
 */
function fpt_normalize_theme(string $id, array $input, bool $builtin): ?array
{
    $id = strtolower($id);
    if (!preg_match('/^[a-z0-9][a-z0-9-]{0,40}$/', $id)) {
        return null;
    }
    $colors = [];
    $source = is_array($input['colors'] ?? null) ? $input['colors'] : [];
    foreach (['background', 'surface', 'text', 'muted', 'accent', 'accent_text', 'border', 'focus'] as $key) {
        $hex = fpt_normalize_hex((string) ($source[$key] ?? ''));
        if ($hex === null) {
            return null;
        }
        $colors[$key] = $hex;
    }
    $report = fpt_color_report($colors);
    if (!$report['ok']) {
        return null;
    }
    $name = trim(preg_replace('/[\x00-\x1F\x7F]/', '', (string) ($input['name'] ?? $input['label'] ?? $id)) ?? $id);
    $logo = '';
    if (isset($input['logo']) && is_string($input['logo']) && $input['logo'] !== '') {
        $logo = fpt_sanitize_svg($input['logo']);
    }
    $css = '';
    if (isset($input['css']) && is_string($input['css']) && $input['css'] !== '') {
        $css = fpt_sanitize_css($input['css']);
        if ($input['css'] !== '' && $css === '' && trim($input['css']) !== '') {
            return null;
        }
    }

    return [
        'id' => $id,
        'name' => $name !== '' ? substr($name, 0, 80) : $id,
        'builtin' => $builtin,
        'colors' => $colors,
        'font' => fpt_sanitize_font((string) ($input['font'] ?? '')),
        'logo' => $logo,
        'css' => $css,
        'contrast' => $report['ratios'],
    ];
}

/**
 * @return array<string, mixed>|null
 */
function fpt_active_theme(): ?array
{
    $themes = fpt_themes();
    $id = (string) fpt_option('fpt_active', 'neutral');
    if (!isset($themes[$id])) {
        $id = 'neutral';
    }

    return $themes[$id] ?? ($themes['neutral'] ?? null);
}

function fpt_activate_theme(string $id): bool
{
    $themes = fpt_themes();
    if (!isset($themes[$id]) || empty($themes[$id]['contrast'])) {
        return false;
    }
    $report = fpt_color_report($themes[$id]['colors']);
    if (!$report['ok']) {
        return false;
    }
    fpt_set_option('fpt_active', $id);

    return true;
}

/**
 * Colours Affiliate Switch can use when it is still on its neutral theme.
 *
 * @return array<string, string>|null
 */
function fpt_affiliate_palette(): ?array
{
    $theme = fpt_active_theme();
    if ($theme === null) {
        return null;
    }
    $colors = $theme['colors'];

    return [
        'id' => 'site',
        'label' => (string) $theme['name'],
        'background' => (string) $colors['background'],
        'text' => (string) $colors['text'],
        'accent' => (string) $colors['accent'],
        'accent_text' => (string) $colors['accent_text'],
        'border' => (string) $colors['border'],
        'focus' => (string) $colors['focus'],
        'logo' => (string) ($theme['logo'] ?? ''),
    ];
}

/**
 * Future sign-in methods register here. Step 1 ships none.
 *
 * @return list<array<string, mixed>>
 */
function fpt_auth_modules(): array
{
    $modules = [];
    if (function_exists('yourls_apply_filter')) {
        $filtered = yourls_apply_filter('fpt_auth_modules', $modules);
        if (is_array($filtered)) {
            $modules = [];
            foreach ($filtered as $module) {
                if (is_array($module) && isset($module['id'], $module['label']) && is_string($module['id'])) {
                    $modules[] = $module;
                }
            }
        }
    }

    return $modules;
}
