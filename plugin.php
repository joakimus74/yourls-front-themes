<?php
/*
Plugin Name: Front Page & Themes
Plugin URI: https://yourls.org/
Description: An accessible public front page and shared themes for the login page. No tracking and no external calls.
Version: 1.0.0
Author: YOURLS AI Connector contributors
Author URI: https://yourls.org/
License: MIT
*/

if (!defined('YOURLS_ABSPATH')) {
    http_response_code(403);
    exit;
}

define('FPT_VERSION', '1.0.0');
define('FPT_PLUGIN_DIR', __DIR__);

require_once __DIR__ . '/includes/contrast.php';
require_once __DIR__ . '/includes/sanitize.php';
require_once __DIR__ . '/includes/themes.php';
require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/zip.php';
require_once __DIR__ . '/includes/page.php';
require_once __DIR__ . '/includes/api.php';
require_once __DIR__ . '/includes/admin.php';

foreach ([
    'list-themes' => 'fpt_api_list_themes',
    'get-theme' => 'fpt_api_get_theme',
    'install-theme' => 'fpt_api_install_theme',
    'activate-theme' => 'fpt_api_activate_theme',
    'delete-theme' => 'fpt_api_delete_theme',
    'get-front-page' => 'fpt_api_get_page',
    'set-front-page' => 'fpt_api_set_page',
] as $fptAction => $fptCallback) {
    yourls_add_filter('api_action_' . $fptAction, $fptCallback);
}

yourls_add_filter('ai_connector_actions', 'fpt_filter_actions');
yourls_add_filter('aff_themes', 'fpt_bridge_affiliate_theme');
yourls_add_action('plugins_loaded', 'fpt_register_admin_page');
yourls_add_action('pre_load_template', 'fpt_on_pre_load_template', 1);
yourls_add_action('loader_failed', 'fpt_on_loader_failed');
yourls_add_action('pre_html_head', 'fpt_login_headers');
yourls_add_filter('shunt_no_frame_header', 'fpt_shunt_frame_header');
fpt_ensure_directory_index();
yourls_add_action('html_head', 'fpt_login_style');
yourls_add_action('login_form_top', 'fpt_login_skip');

/**
 * @param mixed $themes
 * @return array<string, mixed>
 */
function fpt_bridge_affiliate_theme($themes)
{
    if (!is_array($themes)) {
        $themes = [];
    }
    $palette = fpt_affiliate_palette();
    if (is_array($palette)) {
        $themes['site'] = $palette;
    }

    return $themes;
}
