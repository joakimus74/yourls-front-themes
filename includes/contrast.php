<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('FPT_TESTING')) {
    http_response_code(403);
    exit;
}

function fpt_contrast_ratio(string $foreground, string $background): float
{
    $lighter = max(fpt_relative_luminance($foreground), fpt_relative_luminance($background));
    $darker = min(fpt_relative_luminance($foreground), fpt_relative_luminance($background));

    return ($lighter + 0.05) / ($darker + 0.05);
}

function fpt_relative_luminance(string $hex): float
{
    $channels = [];
    foreach (fpt_hex_to_rgb($hex) as $channel) {
        $s = $channel / 255;
        $channels[] = $s <= 0.04045 ? $s / 12.92 : (($s + 0.055) / 1.055) ** 2.4;
    }

    return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
}

/**
 * @return array{0: int, 1: int, 2: int}
 */
function fpt_hex_to_rgb(string $hex): array
{
    $hex = ltrim(trim($hex), '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
        return [0, 0, 0];
    }

    return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
}

function fpt_normalize_hex(string $value): ?string
{
    $value = strtolower(trim($value));
    if (preg_match('/^#([0-9a-f]{3})$/', $value, $short)) {
        $chars = $short[1];

        return '#' . $chars[0] . $chars[0] . $chars[1] . $chars[1] . $chars[2] . $chars[2];
    }
    if (preg_match('/^#([0-9a-f]{6})$/', $value, $full)) {
        return '#' . $full[1];
    }

    return null;
}

/**
 * Text, muted text, and button label must each clear 7:1.
 *
 * @param array<string, string> $colors
 * @return array{ok: bool, ratios: array<string, float>}
 */
function fpt_color_report(array $colors): array
{
    $pairs = [
        'text' => ['text', 'background'],
        'text_on_surface' => ['text', 'surface'],
        'muted' => ['muted', 'background'],
        'button' => ['accent_text', 'accent'],
        'link' => ['accent', 'background'],
    ];
    $ratios = [];
    $ok = true;
    foreach ($pairs as $name => [$fore, $back]) {
        $foreground = (string) ($colors[$fore] ?? '');
        $background = (string) ($colors[$back] ?? '');
        if (fpt_normalize_hex($foreground) === null || fpt_normalize_hex($background) === null) {
            $ratios[$name] = 0.0;
            $ok = false;
            continue;
        }
        $ratio = fpt_contrast_ratio($foreground, $background);
        $ratios[$name] = round($ratio, 2);
        if ($ratio + 0.001 < 7) {
            $ok = false;
        }
    }

    return ['ok' => $ok, 'ratios' => $ratios];
}
