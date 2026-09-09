<?php
/**
 * Plugin Name: Asset Manager
 * Plugin URI: https://github.com/SurefireStudios/AssetManager
 * Description: A simple asset management plugin for displaying logos, comic book covers, and graphics with multiple download formats. Perfect for press kits and media assets.
 * Version: 1.1.0
 * Requires at least: 5.0
 * Requires PHP: 7.0
 * Author: SureFire Studios
 * Author URI: https://www.surefirestudios.io
 * License: GPLv3 or later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: asset-manager
 * Domain Path: /languages
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('ASSET_MANAGER_VERSION', '1.1.0');
define('ASSET_MANAGER_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ASSET_MANAGER_PLUGIN_URL', plugin_dir_url(__FILE__));

class AssetManager {
    
    public function __construct() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_public_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        
        // Register shortcode
        add_shortcode('asset_gallery', array($this, 'display_asset_gallery'));
        
        // AJAX handlers
        add_action('wp_ajax_get_attachment_preview', array($this, 'get_attachment_preview'));
        add_action('wp_ajax_update_asset_order', array($this, 'update_asset_order'));
    }
    
    public function activate() {
        $this->create_database_table();
        flush_rewrite_rules();
    }
    
    public function deactivate() {
        flush_rewrite_rules();
    }
    
    public function init() {
        load_plugin_textdomain('asset-manager', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    public function create_database_table() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'asset_manager_assets';
        
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            title varchar(255) NOT NULL,
            description text,
            thumbnail_id bigint(20) UNSIGNED,
            low_res_id bigint(20) UNSIGNED,
            high_res_id bigint(20) UNSIGNED,
            print_ready_id bigint(20) UNSIGNED,
            low_res_label varchar(100) DEFAULT 'Web Low-Res',
            high_res_label varchar(100) DEFAULT 'Web High-Res', 
            print_ready_label varchar(100) DEFAULT 'Print Ready',
            is_active tinyint(1) DEFAULT 1,
            sort_order int(11) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    public function add_admin_menu() {
        add_menu_page(
            __('Asset Manager', 'asset-manager'),
            __('Asset Manager', 'asset-manager'),
            'manage_options',
            'asset-manager',
            array($this, 'admin_page'),
            'dashicons-images-alt2',
            30
        );
    }
    
    public function admin_page() {
        include_once ASSET_MANAGER_PLUGIN_DIR . 'admin/admin-page.php';
    }
    
    public function enqueue_public_scripts() {
        wp_enqueue_style('asset-manager-public', ASSET_MANAGER_PLUGIN_URL . 'assets/public-style.css', array(), ASSET_MANAGER_VERSION);
        wp_enqueue_script('asset-manager-public', ASSET_MANAGER_PLUGIN_URL . 'assets/public-script.js', array('jquery'), ASSET_MANAGER_VERSION, true);
    }
    
    public function enqueue_admin_scripts($hook) {
        if ('toplevel_page_asset-manager' !== $hook) {
            return;
        }
        
        wp_enqueue_media();
        wp_enqueue_script('jquery-ui-sortable');
        wp_enqueue_style('asset-manager-admin', ASSET_MANAGER_PLUGIN_URL . 'assets/admin-style.css', array(), ASSET_MANAGER_VERSION);
        wp_enqueue_script('asset-manager-admin', ASSET_MANAGER_PLUGIN_URL . 'assets/admin-script.js', array('jquery', 'jquery-ui-sortable'), ASSET_MANAGER_VERSION, true);
        
        wp_localize_script('asset-manager-admin', 'assetManager', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('asset_manager_nonce')
        ));
    }
    
    public function display_asset_gallery($atts) {
        $atts = shortcode_atts(array(
            'limit'  => -1,
            'search' => true,
            'layout' => '', // Override the saved layout setting: full-width | boxed
            'scheme' => ''  // Override the saved colour scheme: auto | light | dark
        ), $atts, 'asset_gallery');
        
        ob_start();
        include ASSET_MANAGER_PLUGIN_DIR . 'public/public-display.php';
        return ob_get_clean();
    }
    
    /**
     * Persist the drag-and-drop order set on the admin screen.
     *
     * Registered here rather than in admin/admin-page.php: that file is only loaded while
     * the Asset Manager screen renders, so a handler declared there would never exist
     * during an admin-ajax.php request.
     */
    public function update_asset_order() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Insufficient permissions', 'asset-manager'));
        }

        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'asset_manager_nonce')) {
            wp_die(esc_html__('Security check failed', 'asset-manager'));
        }

        $order = isset($_POST['order']) ? $_POST['order'] : null;
        if (!is_array($order)) {
            wp_die(esc_html__('Invalid order data', 'asset-manager'));
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'asset_manager_assets';

        foreach ($order as $index => $id) {
            $id = intval($id);
            $index = intval($index);
            if ($id > 0) { // Only update valid IDs
                $wpdb->update(
                    $table_name,
                    array('sort_order' => $index + 1),
                    array('id' => $id)
                );
            }
        }

        wp_die('success');
    }

    public function get_attachment_preview() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Insufficient permissions', 'asset-manager'));
        }
        
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'asset_manager_nonce')) {
            wp_die(esc_html__('Security check failed', 'asset-manager'));
        }

        $attachment_id = isset($_POST['attachment_id']) ? intval($_POST['attachment_id']) : 0;
        $attachment = get_post($attachment_id);
        
        if (!$attachment) {
            wp_send_json_error(esc_html__('Attachment not found', 'asset-manager'));
        }
        
        $attachment_meta = wp_get_attachment_metadata($attachment_id);
        $file_path = get_attached_file($attachment_id);
        $file_size = $file_path ? filesize($file_path) : 0;
        
        if (wp_attachment_is_image($attachment_id)) {
            $image = wp_get_attachment_image($attachment_id, array(150, 150), false, array(
                'style' => 'max-width: 150px; height: auto; border: 1px solid #ddd; border-radius: 4px;'
            ));
            wp_send_json_success(array('html' => $image));
        } else {
            $html = '<div style="padding: 10px; background: #f7f7f7; border: 1px solid #ddd; border-radius: 4px; display: inline-block;">' .
                    '<strong>' . basename($attachment->post_title) . '</strong><br>' .
                    'Type: ' . strtoupper(pathinfo($attachment->post_title, PATHINFO_EXTENSION)) . '<br>' .
                    'Size: ' . $this->format_file_size($file_size) .
                    '</div>';
            wp_send_json_success(array('html' => $html));
        }
    }
    
    private function format_file_size($bytes) {
        if ($bytes == 0) return '0 Bytes';
        $k = 1024;
        $sizes = array('Bytes', 'KB', 'MB', 'GB', 'TB');
        $i = floor(log($bytes) / log($k));
        return round(($bytes / pow($k, $i)), 2) . ' ' . $sizes[$i];
    }
}

// Initialize the plugin
new AssetManager(); 