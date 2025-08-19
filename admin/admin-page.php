<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Handle form submissions
if (isset($_POST['action'])) {
    if (!current_user_can('manage_options')) {
        wp_die('Insufficient permissions');
    }
    
    if (!wp_verify_nonce($_POST['asset_manager_nonce'], 'asset_manager_admin')) {
        wp_die('Security check failed');
    }
    
    global $wpdb;
    $table_name = $wpdb->prefix . 'asset_manager_assets';
    
    switch ($_POST['action']) {
        case 'save_settings':
            $layout_type = sanitize_text_field($_POST['layout_type']);
            if (in_array($layout_type, ['full-width', 'boxed'])) {
                update_option('asset_manager_layout_type', $layout_type);
                echo '<div class="notice notice-success"><p>Settings saved successfully!</p></div>';
            }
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
                echo '<div class="notice notice-success"><p>Asset added successfully!</p></div>';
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
                echo '<div class="notice notice-success"><p>Asset updated successfully!</p></div>';
            }
            break;
            
        case 'delete_asset':
            $asset_id = intval($_POST['asset_id']);
            $wpdb->delete($table_name, array('id' => $asset_id));
            echo '<div class="notice notice-success"><p>Asset deleted successfully!</p></div>';
            break;
    }
}

// Handle AJAX requests for sorting
add_action('wp_ajax_update_asset_order', 'handle_asset_order_update');
function handle_asset_order_update() {
    if (!current_user_can('manage_options')) {
        wp_die('Insufficient permissions');
    }
    
    if (!wp_verify_nonce($_POST['nonce'], 'asset_manager_nonce')) {
        wp_die('Security check failed');
    }
    
    global $wpdb;
    $table_name = $wpdb->prefix . 'asset_manager_assets';
    
    $order = $_POST['order'];
    if (!is_array($order)) {
        wp_die('Invalid order data');
    }
    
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
    <h1>Asset Manager</h1>
    
    <!-- Two-Column Layout Container -->
    <div class="admin-columns-container">
        
        <!-- Left Column: Add Asset, How to Use, and Gallery Settings -->
        <div class="admin-column-left">

    <!-- Add/Edit Asset Form -->
    <div class="card">
        <h2>
            <?php echo $edit_asset ? 'Edit Asset' : 'Add New Asset'; ?>
            <?php if ($edit_asset): ?>
                <a href="?page=asset-manager" class="page-title-action">Add New Asset</a>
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
                    <th scope="row">Asset Title</th>
                    <td>
                        <input type="text" name="title" value="<?php echo $edit_asset ? esc_attr($edit_asset->title) : ''; ?>" class="regular-text" required>
                        <p class="description">The name/title of this asset (e.g., "Zoom Suit Logo" or "Issue 1 Cover A")</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Description</th>
                    <td>
                        <textarea name="description" rows="3" class="large-text"><?php echo $edit_asset ? esc_textarea($edit_asset->description) : ''; ?></textarea>
                        <p class="description">Optional description or artist credit</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Preview Thumbnail</th>
                    <td>
                        <input type="hidden" name="thumbnail_id" id="thumbnail_id" value="<?php echo $edit_asset ? $edit_asset->thumbnail_id : ''; ?>">
                        <button type="button" class="button" id="thumbnail_button">Select Thumbnail</button>
                        <button type="button" class="button" id="thumbnail_remove" style="display:none;">Remove</button>
                        <div id="thumbnail_preview" style="margin-top: 10px;"></div>
                        <p class="description">Choose the image that will be displayed as a preview</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Low-Res File</th>
                    <td>
                        <input type="hidden" name="low_res_id" id="low_res_id" value="<?php echo $edit_asset ? $edit_asset->low_res_id : ''; ?>">
                        <button type="button" class="button" id="low_res_button">Select Low-Res File</button>
                        <button type="button" class="button" id="low_res_remove" style="display:none;">Remove</button>
                        <div id="low_res_preview" style="margin-top: 10px;"></div>
                        <br><br>
                        <label>Button Label: <input type="text" name="low_res_label" value="<?php echo $edit_asset ? esc_attr($edit_asset->low_res_label) : 'Web Low-Res'; ?>" class="regular-text"></label>
                    </td>
                </tr>
                <tr>
                    <th scope="row">High-Res File</th>
                    <td>
                        <input type="hidden" name="high_res_id" id="high_res_id" value="<?php echo $edit_asset ? $edit_asset->high_res_id : ''; ?>">
                        <button type="button" class="button" id="high_res_button">Select High-Res File</button>
                        <button type="button" class="button" id="high_res_remove" style="display:none;">Remove</button>
                        <div id="high_res_preview" style="margin-top: 10px;"></div>
                        <br><br>
                        <label>Button Label: <input type="text" name="high_res_label" value="<?php echo $edit_asset ? esc_attr($edit_asset->high_res_label) : 'Web High-Res'; ?>" class="regular-text"></label>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Print Ready File</th>
                    <td>
                        <input type="hidden" name="print_ready_id" id="print_ready_id" value="<?php echo $edit_asset ? $edit_asset->print_ready_id : ''; ?>">
                        <button type="button" class="button" id="print_ready_button">Select Print Ready File</button>
                        <button type="button" class="button" id="print_ready_remove" style="display:none;">Remove</button>
                        <div id="print_ready_preview" style="margin-top: 10px;"></div>
                        <br><br>
                        <label>Button Label: <input type="text" name="print_ready_label" value="<?php echo $edit_asset ? esc_attr($edit_asset->print_ready_label) : 'Print Ready'; ?>" class="regular-text"></label>
                    </td>
                </tr>
                <tr>
                    <th scope="row">Status</th>
                    <td>
                        <label>
                            <input type="checkbox" name="is_active" value="1" <?php echo (!$edit_asset || $edit_asset->is_active) ? 'checked' : ''; ?>>
                            Active (visible on frontend)
                        </label>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <input type="submit" name="submit" class="button-primary" value="<?php echo $edit_asset ? 'Update Asset' : 'Add Asset'; ?>">
                <?php if ($edit_asset): ?>
                    <a href="?page=asset-manager" class="button">Cancel</a>
                <?php endif; ?>
            </p>
        </form>
    </div>

    <!-- Documentation Section -->
    <div class="card">
        <h2>How to Use</h2>
        <p><strong>Shortcode Usage:</strong></p>
        <ul>
            <li><code>[asset_gallery]</code> - Display all active assets with your chosen layout</li>
            <li><code>[asset_gallery limit="10"]</code> - Display only 10 assets</li>
            <li><code>[asset_gallery search="false"]</code> - Hide search functionality</li>
            <li><code>[asset_gallery layout="boxed"]</code> - Force boxed layout for this gallery</li>
            <li><code>[asset_gallery layout="full-width"]</code> - Force full-width layout for this gallery</li>
        </ul>
        <p><strong>Instructions:</strong></p>
        <ol>
            <li>Choose your preferred layout type in the "Gallery Settings" section below</li>
            <li>Upload your files using the "Select File" buttons</li>
            <li>Choose a thumbnail image for preview (this can be different from your download files)</li>
            <li>Add download files for Low-Res, High-Res, and Print Ready versions</li>
            <li>Customize the download button labels if needed</li>
            <li>Drag and drop assets in the list on the right to reorder them, then click "Save Order"</li>
            <li>Use the shortcode <code>[asset_gallery]</code> on any page or post</li>
        </ol>
    </div>

    <!-- Settings Section -->
    <div class="card">
        <h2>Gallery Settings</h2>
        <form method="post" action="">
            <?php wp_nonce_field('asset_manager_admin', 'asset_manager_nonce'); ?>
            <input type="hidden" name="action" value="save_settings">
            
            <table class="form-table">
                <tr>
                    <th scope="row">Layout Type</th>
                    <td>
                        <?php $current_layout = get_option('asset_manager_layout_type', 'full-width'); ?>
                        <fieldset>
                            <legend class="screen-reader-text">Choose Layout Type</legend>
                            <label>
                                <input type="radio" name="layout_type" value="full-width" <?php checked($current_layout, 'full-width'); ?>>
                                <strong>Full Width</strong> - Gallery spans the full width of the container
                            </label><br><br>
                            <label>
                                <input type="radio" name="layout_type" value="boxed" <?php checked($current_layout, 'boxed'); ?>>
                                <strong>Boxed Layout</strong> - Gallery is centered and constrained to ~1000px width
                            </label>
                        </fieldset>
                        <p class="description">
                            Choose how the asset gallery should be displayed on your website. The boxed layout provides a more focused, readable experience and is fully responsive - it will adapt to smaller screens with proper text wrapping.
                        </p>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <input type="submit" name="submit" class="button-primary" value="Save Settings">
            </p>
        </form>
    </div>
    
        </div> <!-- End Left Column -->
        
        <!-- Right Column: Current Assets -->
        <div class="admin-column-right">
            
            <!-- Assets List -->
            <div class="card">
                <h2>Current Assets</h2>
                <?php if (empty($assets)): ?>
                    <p>No assets found. Add your first asset on the left!</p>
                <?php else: ?>
                    <p><em>Drag and drop to reorder assets below:</em></p>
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
                                        <div class="no-image">No Image</div>
                                    <?php endif; ?>
                                </div>
                                <div class="asset-info">
                                    <strong><?php echo esc_html($asset->title); ?></strong>
                                    <?php if ($asset->description): ?>
                                        <br><small><?php echo esc_html($asset->description); ?></small>
                                    <?php endif; ?>
                                    <br>
                                    <span class="asset-status <?php echo $asset->is_active ? 'active' : 'inactive'; ?>">
                                        <?php echo $asset->is_active ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </div>
                                <div class="asset-actions">
                                    <a href="?page=asset-manager&edit=<?php echo $asset->id; ?>" class="button button-small">Edit</a>
                                    <form method="post" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this asset?');">
                                        <?php wp_nonce_field('asset_manager_admin', 'asset_manager_nonce'); ?>
                                        <input type="hidden" name="action" value="delete_asset">
                                        <input type="hidden" name="asset_id" value="<?php echo $asset->id; ?>">
                                        <input type="submit" class="button button-small button-link-delete" value="Delete">
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Save Order Button -->
                    <div class="save-order-section" style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #ddd;">
                        <button type="button" id="save-asset-order" class="button button-primary">
                            <span class="dashicons dashicons-saved" style="margin-right: 5px;"></span>
                            Save Order
                        </button>
                        <span id="save-status" class="save-status"></span>
                        <p class="description" style="margin-top: 8px;">
                            <em>Drag and drop assets above to reorder them, then click "Save Order" to apply changes to the frontend. You can save at any time to update the current order.</em>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
            
        </div> <!-- End Right Column -->
        
    </div> <!-- End Two-Column Container -->
    
</div> 