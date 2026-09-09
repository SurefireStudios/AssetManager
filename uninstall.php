<?php
/**
 * Uninstall Asset Manager.
 *
 * Runs only when the plugin is deleted from the WordPress admin - not on deactivation.
 * Removes the custom table and the single option the plugin creates, so deleting the
 * plugin leaves no data behind.
 *
 * @package AssetManager
 */

// Prevent direct access. WordPress defines this constant when it runs an uninstall.
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

/**
 * Remove the plugin's data for the current site.
 */
function asset_manager_uninstall_site() {
    global $wpdb;

    $table_name = $wpdb->prefix . 'asset_manager_assets';
    $wpdb->query("DROP TABLE IF EXISTS `{$table_name}`");

    delete_option('asset_manager_layout_type');
    delete_option('asset_manager_color_scheme');
}

if (is_multisite()) {
    $site_ids = get_sites(array('fields' => 'ids', 'number' => 0));

    foreach ($site_ids as $site_id) {
        switch_to_blog($site_id);
        asset_manager_uninstall_site();
        restore_current_blog();
    }
} else {
    asset_manager_uninstall_site();
}
