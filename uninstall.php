<?php
/**
 * Removes the plugin data from the database when the plugin is deleted.
 * The published page folder is left on the server on purpose, so links shared
 * on social profiles keep working until you delete it yourself.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('tbe_links_content');
delete_option('tbe_links_settings');
delete_option('tbe_links_history');
