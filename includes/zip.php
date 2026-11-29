<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('FPT_TESTING')) {
    http_response_code(403);
    exit;
}

/**
 * Read a theme zip from memory. Only theme.json, extra.css, and logo.svg are kept.
 * Nothing is written next to the plugin.
 *
 * @return array{ok: bool, error: string, theme: array<string, mixed>}
 */
function fpt_theme_from_zip(string $bytes): array
{
    $empty = ['ok' => false, 'error' => 'The theme archive could not be read.', 'theme' => []];
    if ($bytes === '' || strlen($bytes) > 500000 || !class_exists('ZipArchive')) {
        return $empty;
    }
    $tmp = tempnam(sys_get_temp_dir(), 'fpt');
    if ($tmp === false) {
        return $empty;
    }
    file_put_contents($tmp, $bytes);
    $zip = new ZipArchive();
    if ($zip->open($tmp) !== true) {
        unlink($tmp);

        return $empty;
    }
    $json = '';
    $css = '';
    $logo = '';
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = (string) $zip->getNameIndex($i);
        if ($name === '' || str_contains($name, '..') || str_starts_with($name, '/') || str_contains($name, '\\')) {
            $zip->close();
            unlink($tmp);

            return ['ok' => false, 'error' => 'The archive has an unsafe path.', 'theme' => []];
        }
        $base = basename($name);
        if (str_ends_with($name, '/')) {
            continue;
        }
        if (!in_array($base, ['theme.json', 'extra.css', 'logo.svg'], true)) {
            $zip->close();
            unlink($tmp);

            return ['ok' => false, 'error' => 'A theme archive may only contain theme.json, extra.css, and logo.svg.', 'theme' => []];
        }
        $contents = $zip->getFromIndex($i);
        if (!is_string($contents)) {
            continue;
        }
        if ($base === 'theme.json') {
            $json = $contents;
        } elseif ($base === 'extra.css') {
            $css = $contents;
        } else {
            $logo = $contents;
        }
    }
    $zip->close();
    unlink($tmp);
    $decoded = json_decode($json, true);
    if (!is_array($decoded)) {
        return ['ok' => false, 'error' => 'theme.json is missing or not valid.', 'theme' => []];
    }
    $decoded['css'] = $css;
    $decoded['logo'] = $logo;
    $id = strtolower((string) ($decoded['id'] ?? ''));

    return ['ok' => true, 'error' => '', 'theme' => array_merge($decoded, ['id' => $id])];
}
