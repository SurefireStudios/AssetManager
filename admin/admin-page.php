<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Handle form submissions
if (isset($_POST['action'])) {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Insufficient permissions', 'asset-manager'));
    }
    
    if (!wp_verify_nonce($_POST['asset_manager_nonce'], 'asset_manager_admin')) {
        wp_die(esc_html__('Security check failed', 'asset-manager'));
    }
    
    global $wpdb;
    $table_name = $wpdb->prefix . 'asset_manager_assets';
    
    switch ($_POST['action']) {
        case 'save_settings':
            $layout_type = sanitize_text_field($_POST['layout_type']);
            if (in_array($layout_type, ['full-width', 'boxed'])) {
                update_option('asset_manager_layout_type', $layout_type);
            }

            $color_scheme = isset($_POST['color_scheme']) ? sanitize_text_field($_POST['color_scheme']) : '';
            if (in_array($color_scheme, ['auto', 'light', 'dark'])) {
                update_option('asset_manager_color_scheme', $color_scheme);
            }

            echo '<div class="notice notice-success"><p>' . esc_html__('Settings saved successfully!', 'asset-manager') . '</p></div>';
            break;
        case 'add_asset':
        case 'edit_asset':
            $title = sanitize_text_field($_POST['title']);
            $description = sanitize_textarea_field($_POST['description']);
            $thumbnail_id = intval($_POST['thumbnail_id']);
            $low_res_id = intval($_POST['low_res_id']);
            $high_res_id = intval($_POST['high_res_id']);
            $print_ready_id = intval($_POST['print_ready_id']);
            $low_res_label = sanitize_text_field($_POST['low_res_label']);
            $high_res_label = sanitize_text_field($_POST['high_res_label']);
            $print_ready_label = sanitize_text_field($_POST['print_ready_label']);
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            if ($_POST['action'] == 'add_asset') {
                $wpdb->insert(
                    $table_name,
                    array(
                        'title' => $title,
                        'description' => $description,
                        'thumbnail_id' => $thumbnail_id,
                        'low_res_id' => $low_res_id,
                        'high_res_id' => $high_res_id,
                        'print_ready_id' => $print_ready_id,
                        'low_res_label' => $low_res_label,
                        'high_res_label' => $high_res_label,
                        'print_ready_label' => $print_ready_label,
                        'is_active' => $is_active,
                        'sort_order' => $wpdb->get_var("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM $table_name")
                    )
                );
                echo '<div class="notice notice-success"><p>' . esc_html__('Asset added successfully!', 'asset-manager') . '</p></div>';
            } else {
                $asset_id = intval($_POST['asset_id']);
                $wpdb->update(
                    $table_name,
                    array(
                        'title' => $title,
                        'description' => $description,
                        'thumbnail_id' => $thumbnail_id,
                        'low_res_id' => $low_res_id,
                        'high_res_id' => $high_res_id,
                        'print_ready_id' => $print_ready_id,
                        'low_res_label' => $low_res_label,
                        'high_res_label' => $high_res_label,  
                        'print_ready_label' => $print_ready_label,
                        'is_active' => $is_active
                    ),
                    array('id' => $asset_id)
                );
                echo '<div class="notice notice-success"><p>' . esc_html__('Asset updated successfully!', 'asset-manager') . '</p></div>';
            }
            break;
            
        case 'delete_asset':
            $asset_id = intval($_POST['asset_id']);
            $wpdb->delete($table_name, array('id' => $asset_id));
            echo '<div class="notice notice-success"><p>' . esc_html__('Asset deleted successfully!', 'asset-manager') . '</p></div>';
            break;
    }
}

// Note: the wp_ajax_update_asset_order handler lives in asset-manager.php. It has to be
// registered on every admin request, and this file is only loaded while the Asset Manager
// screen is being rendered - never during an admin-ajax.php request.

// Get current asset for editing
$edit_asset = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'asset_manager_assets';
    $edit_asset = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $_GET['edit']));
}

// Get all assets
global $wpdb;
$table_name = $wpdb->prefix . 'asset_manager_assets';
$assets = $wpdb->get_results("SELECT * FROM $table_name ORDER BY sort_order ASC, id DESC");
?>

<div class="wrap">
    <h1><?php esc_html_e('Asset Manager', 'asset-manager'); ?></h1>
    
    <!-- Two-Column Layout Container -->
    <div class="admin-columns-container">
        
        <!-- Left Column: Add Asset, How to Use, and Gallery Settings -->
        <div class="admin-column-left">

    <!-- Add/Edit Asset Form -->
    <div class="card">
        <h2>
            <?php echo $edit_asset ? esc_html__('Edit Asset', 'asset-manager') : esc_html__('Add New Asset', 'asset-manager'); ?>
            <?php if ($edit_asset): ?>
                <a href="?page=asset-manager" class="page-title-action"><?php esc_html_e('Add New Asset', 'asset-manager'); ?></a>
            <?php endif; ?>
        </h2>
        <form method="post" action="">
            <?php wp_nonce_field('asset_manager_admin', 'asset_manager_nonce'); ?>
            <input type="hidden" name="action" value="<?php echo $edit_asset ? 'edit_asset' : 'add_asset'; ?>">
            <?php if ($edit_asset): ?>
                <input type="hidden" name="asset_id" value="<?php echo $edit_asset->id; ?>">
            <?php endif; ?>
            
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e('Asset Title', 'asset-manager'); ?></th>
                    <td>
                        <input type="text" name="title" value="<?php echo $edit_asset ? esc_attr($edit_asset->title) : ''; ?>" class="regular-text" required>
                        <p class="description"><?php esc_html_e('The name/title of this asset (e.g., "Zoom Suit Logo" or "Issue 1 Cover A")', 'asset-manager'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Description', 'asset-manager'); ?></th>
                    <td>
                        <textarea name="description" rows="3" class="large-text"><?php echo $edit_asset ? esc_textarea($edit_asset->description) : ''; ?></textarea>
                        <p class="description"><?php esc_html_e('Optional description or artist credit', 'asset-manager'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Preview Thumbnail', 'asset-manager'); ?></th>
                    <td>
                        <input type="hidden" name="thumbnail_id" id="thumbnail_id" value="<?php echo $edit_asset ? $edit_asset->thumbnail_id : ''; ?>">
                        <button type="button" class="button" id="thumbnail_button"><?php esc_html_e('Select Thumbnail', 'asset-manager'); ?></button>
                        <button type="button" class="button" id="thumbnail_remove" style="display:none;"><?php esc_html_e('Remove', 'asset-manager'); ?></button>
                        <div id="thumbnail_preview" style="margin-top: 10px;"></div>
                        <p class="description"><?php esc_html_e('Choose the image that will be displayed as a preview', 'asset-manager'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Low-Res File', 'asset-manager'); ?></th>
                    <td>
                        <input type="hidden" name="low_res_id" id="low_res_id" value="<?php echo $edit_asset ? $edit_asset->low_res_id : ''; ?>">
                        <button type="button" class="button" id="low_res_button"><?php esc_html_e('Select Low-Res File', 'asset-manager'); ?></button>
                        <button type="button" class="button" id="low_res_remove" style="display:none;"><?php esc_html_e('Remove', 'asset-manager'); ?></button>
                        <div id="low_res_preview" style="margin-top: 10px;"></div>
                        <br><br>
                        <label><?php esc_html_e('Button Label:', 'asset-manager'); ?> <input type="text" name="low_res_label" value="<?php echo $edit_asset ? esc_attr($edit_asset->low_res_label) : 'Web Low-Res'; ?>" class="regular-text"></label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('High-Res File', 'asset-manager'); ?></th>
                    <td>
                        <input type="hidden" name="high_res_id" id="high_res_id" value="<?php echo $edit_asset ? $edit_asset->high_res_id : ''; ?>">
                        <button type="button" class="button" id="high_res_button"><?php esc_html_e('Select High-Res File', 'asset-manager'); ?></button>
                        <button type="button" class="button" id="high_res_remove" style="display:none;"><?php esc_html_e('Remove', 'asset-manager'); ?></button>
                        <div id="high_res_preview" style="margin-top: 10px;"></div>
                        <br><br>
                        <label><?php esc_html_e('Button Label:', 'asset-manager'); ?> <input type="text" name="high_res_label" value="<?php echo $edit_asset ? esc_attr($edit_asset->high_res_label) : 'Web High-Res'; ?>" class="regular-text"></label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Print Ready File', 'asset-manager'); ?></th>
                    <td>
                        <input type="hidden" name="print_ready_id" id="print_ready_id" value="<?php echo $edit_asset ? $edit_asset->print_ready_id : ''; ?>">
                        <button type="button" class="button" id="print_ready_button"><?php esc_html_e('Select Print Ready File', 'asset-manager'); ?></button>
                        <button type="button" class="button" id="print_ready_remove" style="display:none;"><?php esc_html_e('Remove', 'asset-manager'); ?></button>
                        <div id="print_ready_preview" style="margin-top: 10px;"></div>
                        <br><br>
                        <label><?php esc_html_e('Button Label:', 'asset-manager'); ?> <input type="text" name="print_ready_label" value="<?php echo $edit_asset ? esc_attr($edit_asset->print_ready_label) : 'Print Ready'; ?>" class="regular-text"></label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Status', 'asset-manager'); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="is_active" value="1" <?php echo (!$edit_asset || $edit_asset->is_active) ? 'checked' : ''; ?>>
                            <?php esc_html_e('Active (visible on frontend)', 'asset-manager'); ?>
                        </label>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <input type="submit" name="submit" class="button-primary" value="<?php echo $edit_asset ? esc_attr__('Update Asset', 'asset-manager') : esc_attr__('Add Asset', 'asset-manager'); ?>">
                <?php if ($edit_asset): ?>
                    <a href="?page=asset-manager" class="button"><?php esc_html_e('Cancel', 'asset-manager'); ?></a>
                <?php endif; ?>
            </p>
        </form>
    </div>

    <!-- Documentation Section -->
    <div class="card">
        <h2><?php esc_html_e('How to Use', 'asset-manager'); ?></h2>
        <p><strong><?php esc_html_e('Shortcode Usage:', 'asset-manager'); ?></strong></p>
        <ul>
            <li><code>[asset_gallery]</code> - <?php esc_html_e('Display all active assets with your chosen layout', 'asset-manager'); ?></li>
            <li><code>[asset_gallery limit="10"]</code> - <?php esc_html_e('Display only 10 assets', 'asset-manager'); ?></li>
            <li><code>[asset_gallery search="false"]</code> - <?php esc_html_e('Hide search functionality', 'asset-manager'); ?></li>
            <li><code>[asset_gallery layout="boxed"]</code> - <?php esc_html_e('Force boxed layout for this gallery', 'asset-manager'); ?></li>
            <li><code>[asset_gallery layout="full-width"]</code> - <?php esc_html_e('Force full-width layout for this gallery', 'asset-manager'); ?></li>
            <li><code>[asset_gallery scheme="light"]</code> - <?php esc_html_e('Force the light palette for this gallery', 'asset-manager'); ?></li>
            <li><code>[asset_gallery scheme="dark"]</code> - <?php esc_html_e('Force the dark palette for this gallery', 'asset-manager'); ?></li>
        </ul>
        <p><strong><?php esc_html_e('Instructions:', 'asset-manager'); ?></strong></p>
        <ol>
            <li><?php esc_html_e('Choose your preferred layout type in the "Gallery Settings" section below', 'asset-manager'); ?></li>
            <li><?php esc_html_e('Upload your files using the "Select File" buttons', 'asset-manager'); ?></li>
            <li><?php esc_html_e('Choose a thumbnail image for preview (this can be different from your download files)', 'asset-manager'); ?></li>
            <li><?php esc_html_e('Add download files for Low-Res, High-Res, and Print Ready versions', 'asset-manager'); ?></li>
            <li><?php esc_html_e('Customize the download button labels if needed', 'asset-manager'); ?></li>
            <li><?php esc_html_e('Drag and drop assets in the list on the right to reorder them, then click "Save Order"', 'asset-manager'); ?></li>
            <li><?php esc_html_e('Use the shortcode', 'asset-manager'); ?> <code>[asset_gallery]</code> <?php esc_html_e('on any page or post', 'asset-manager'); ?></li>
        </ol>
    </div>

    <!-- Settings Section -->
    <div class="card">
        <h2><?php esc_html_e('Gallery Settings', 'asset-manager'); ?></h2>
        <form method="post" action="">
            <?php wp_nonce_field('asset_manager_admin', 'asset_manager_nonce'); ?>
            <input type="hidden" name="action" value="save_settings">
            
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e('Layout Type', 'asset-manager'); ?></th>
                    <td>
                        <?php $current_layout = get_option('asset_manager_layout_type', 'full-width'); ?>
                        <fieldset>
                            <legend class="screen-reader-text"><?php esc_html_e('Choose Layout Type', 'asset-manager'); ?></legend>
                            <label>
                                <input type="radio" name="layout_type" value="full-width" <?php checked($current_layout, 'full-width'); ?>>
                                <strong><?php esc_html_e('Full Width', 'asset-manager'); ?></strong> - <?php esc_html_e('Gallery spans the full width of the container', 'asset-manager'); ?>
                            </label><br><br>
                            <label>
                                <input type="radio" name="layout_type" value="boxed" <?php checked($current_layout, 'boxed'); ?>>
                                <strong><?php esc_html_e('Boxed Layout', 'asset-manager'); ?></strong> - <?php esc_html_e('Gallery is centered and constrained to ~1000px width', 'asset-manager'); ?>
                            </label>
                        </fieldset>
                        <p class="description">
                            <?php esc_html_e('Choose how the asset gallery should be displayed on your website. The boxed layout provides a more focused, readable experience and is fully responsive - it will adapt to smaller screens with proper text wrapping.', 'asset-manager'); ?>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Color Scheme', 'asset-manager'); ?></th>
                    <td>
                        <?php $current_scheme = get_option('asset_manager_color_scheme', 'auto'); ?>
                        <fieldset>
                            <legend class="screen-reader-text"><?php esc_html_e('Choose Color Scheme', 'asset-manager'); ?></legend>
                            <label>
                                <input type="radio" name="color_scheme" value="auto" <?php checked($current_scheme, 'auto'); ?>>
                                <strong><?php esc_html_e('Auto', 'asset-manager'); ?></strong> - <?php esc_html_e("Follow each visitor's system light or dark preference", 'asset-manager'); ?>
                            </label><br><br>
                            <label>
                                <input type="radio" name="color_scheme" value="light" <?php checked($current_scheme, 'light'); ?>>
                                <strong><?php esc_html_e('Light', 'asset-manager'); ?></strong> - <?php esc_html_e('Always use the light palette', 'asset-manager'); ?>
                            </label><br><br>
                            <label>
                                <input type="radio" name="color_scheme" value="dark" <?php checked($current_scheme, 'dark'); ?>>
                                <strong><?php esc_html_e('Dark', 'asset-manager'); ?></strong> - <?php esc_html_e('Always use the dark palette', 'asset-manager'); ?>
                            </label>
                        </fieldset>
                        <p class="description">
                            <?php esc_html_e('Pick the option that matches your theme. If your site is always dark or always light, choose that explicitly - "Auto" follows the visitor\'s device setting, which will not match a site that only has one look.', 'asset-manager'); ?>
                        </p>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <input type="submit" name="submit" class="button-primary" value="<?php esc_attr_e('Save Settings', 'asset-manager'); ?>">
            </p>
        </form>
    </div>
    
        </div> <!-- End Left Column -->
        
        <!-- Right Column: Current Assets -->
        <div class="admin-column-right">
            
            <!-- Assets List -->
            <div class="card">
                <h2><?php esc_html_e('Current Assets', 'asset-manager'); ?></h2>
                <?php if (empty($assets)): ?>
                    <p><?php esc_html_e('No assets found. Add your first asset on the left!', 'asset-manager'); ?></p>
                <?php else: ?>
                    <p><em><?php esc_html_e('Drag and drop to reorder assets below:', 'asset-manager'); ?></em></p>
                    <div id="asset-list" class="asset-list">
                        <?php foreach ($assets as $asset): ?>
                            <div class="asset-item" data-id="<?php echo $asset->id; ?>">
                                <div class="asset-handle">⋮⋮</div>
                                <div class="asset-thumbnail">
                                    <?php if ($asset->thumbnail_id): ?>
                                        <?php 
                                        // Check if it's a GIF to preserve animation
                                        $attachment_url = wp_get_attachment_url($asset->thumbnail_id);
                                        $attachment_mime = get_post_mime_type($asset->thumbnail_id);
                                        
                                        if ($attachment_mime === 'image/gif') {
                                            // For GIFs, use original file to preserve animation
                                            echo '<img src="' . esc_url($attachment_url) . '" alt="' . esc_attr($asset->title) . '" style="max-width: 60px; max-height: 60px; width: auto; height: auto; object-fit: cover;">';
                                        } else {
                                            // For other images, use WordPress resized version
                                            echo wp_get_attachment_image($asset->thumbnail_id, array(60, 60));
                                        }
                                        ?>
                                    <?php else: ?>
                                        <div class="no-image"><?php esc_html_e('No Image', 'asset-manager'); ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="asset-info">
                                    <strong><?php echo esc_html($asset->title); ?></strong>
                                    <?php if ($asset->description): ?>
                                        <br><small><?php echo esc_html($asset->description); ?></small>
                                    <?php endif; ?>
                                    <br>
                                    <span class="asset-status <?php echo $asset->is_active ? 'active' : 'inactive'; ?>">
                                        <?php echo $asset->is_active ? esc_html__('Active', 'asset-manager') : esc_html__('Inactive', 'asset-manager'); ?>
                                    </span>
                                </div>
                                <div class="asset-actions">
                                    <a href="?page=asset-manager&edit=<?php echo $asset->id; ?>" class="button button-small"><?php esc_html_e('Edit', 'asset-manager'); ?></a>
                                    <form method="post" style="display: inline;" onsubmit="return confirm('<?php echo esc_js(__('Are you sure you want to delete this asset?', 'asset-manager')); ?>');">
                                        <?php wp_nonce_field('asset_manager_admin', 'asset_manager_nonce'); ?>
                                        <input type="hidden" name="action" value="delete_asset">
                                        <input type="hidden" name="asset_id" value="<?php echo $asset->id; ?>">
                                        <input type="submit" class="button button-small button-link-delete" value="<?php esc_attr_e('Delete', 'asset-manager'); ?>">
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Save Order Button -->
                    <div class="save-order-section" style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #ddd;">
                        <button type="button" id="save-asset-order" class="button button-primary">
                            <span class="dashicons dashicons-saved" style="margin-right: 5px;"></span>
                            <?php esc_html_e('Save Order', 'asset-manager'); ?>
                        </button>
                        <span id="save-status" class="save-status"></span>
                        <p class="description" style="margin-top: 8px;">
                            <em><?php esc_html_e('Drag and drop assets above to reorder them, then click "Save Order" to apply changes to the frontend. You can save at any time to update the current order.', 'asset-manager'); ?></em>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
            
        </div> <!-- End Right Column -->
        
    </div> <!-- End Two-Column Container -->
    
</div> 