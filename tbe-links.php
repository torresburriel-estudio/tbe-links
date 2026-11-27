<?php
/**
 * Plugin Name:       TBE Links
 * Plugin URI:        https://torresburriel.com/promo/plugin-enlaces/en/
 * Description:       A self-hosted link-in-bio page managed from the WordPress dashboard. It publishes a fast static page in a folder of your site, accessible and free of tracking.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Torresburriel Estudio
 * Author URI:        https://torresburriel.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tbe-links
 * Domain Path:       /languages
 *
 * TBE Links is free software: you can redistribute it and/or modify it under the
 * terms of the GNU General Public License as published by the Free Software
 * Foundation, either version 2 of the License, or (at your option) any later version.
 *
 * TBE Links is distributed in the hope that it will be useful, but WITHOUT ANY
 * WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A
 * PARTICULAR PURPOSE. See the GNU General Public License for more details.
 */

if (!defined('ABSPATH')) {
    exit;
}

define('TBE_LINKS_VERSION', '1.0.0');
define('TBE_LINKS_FILE', __FILE__);
define('TBE_LINKS_DIR', plugin_dir_path(__FILE__));
define('TBE_LINKS_URL', plugin_dir_url(__FILE__));

require_once TBE_LINKS_DIR . 'includes/colors.php';
require_once TBE_LINKS_DIR . 'includes/class-tbe-links-store.php';
require_once TBE_LINKS_DIR . 'includes/class-tbe-links-publisher.php';
require_once TBE_LINKS_DIR . 'includes/class-tbe-links-admin.php';

add_action('init', static function () {
    load_plugin_textdomain('tbe-links', false, dirname(plugin_basename(TBE_LINKS_FILE)) . '/languages');
});

TBE_Links_Admin::init();
