<?php
// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get assets from database
global $wpdb;
$table_name = $wpdb->prefix . 'asset_manager_assets';

$where_clause = 'WHERE is_active = 1';
$limit_clause = '';

if ($atts['limit'] > 0) {
    $limit_clause = 'LIMIT ' . intval($atts['limit']);
}

$sql = "SELECT * FROM $table_name $where_clause ORDER BY sort_order ASC, id DESC $limit_clause";
$assets = $wpdb->get_results($sql);

if (empty($assets)) {
    // This file is included inside an output buffer, so the message has to be echoed.
    // Returning it here would discard it and render an empty gallery.
    echo '<p class="asset-gallery-empty">' . esc_html__('No assets available at this time.', 'asset-manager') . '</p>';
    return;
}

// Generate unique ID for this gallery instance
$gallery_id = 'asset-gallery-' . uniqid();

// Get layout setting - shortcode parameter overrides global setting
$layout_type = !empty($atts['layout']) && in_array($atts['layout'], ['full-width', 'boxed'])
    ? $atts['layout']
    : get_option('asset_manager_layout_type', 'full-width');

// Get colour scheme - shortcode parameter overrides global setting.
// 'auto' adds no class, leaving the stylesheet to follow prefers-color-scheme.
$color_scheme = !empty($atts['scheme']) && in_array($atts['scheme'], ['auto', 'light', 'dark'])
    ? $atts['scheme']
    : get_option('asset_manager_color_scheme', 'auto');

$gallery_classes = 'asset-manager-gallery layout-' . $layout_type;
if ($color_scheme === 'light' || $color_scheme === 'dark') {
    $gallery_classes .= ' scheme-' . $color_scheme;
}
?>

<div id="<?php echo $gallery_id; ?>" class="<?php echo esc_attr($gallery_classes); ?>">
    <?php if ($atts['search'] === true || $atts['search'] === 'true'): ?>
        <div class="asset-search-wrapper">
            <input type="text" id="<?php echo $gallery_id; ?>-search" class="asset-search" placeholder="<?php esc_attr_e('Search assets...', 'asset-manager'); ?>">
        </div>
    <?php endif; ?>
    
    <div class="product-table-wrapper">
        <table id="product-table" class="asset-table">
            <thead>
                <tr>
                    <th><?php esc_html_e('Image', 'asset-manager'); ?></th>
                    <th><?php esc_html_e('Web Low-Res', 'asset-manager'); ?></th>
                    <th><?php esc_html_e('Web High-Res', 'asset-manager'); ?></th>
                    <th><?php esc_html_e('Print Ready', 'asset-manager'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($assets as $asset): ?>
                    <tr class="asset-row" data-title="<?php echo esc_attr(strtolower($asset->title)); ?>" data-description="<?php echo esc_attr(strtolower($asset->description)); ?>">
                        <td class="product-image-cell">
                            <div class="image-wrapper">
                                <?php if ($asset->thumbnail_id): ?>
                                    <?php 
                                    // Check if it's a GIF to preserve animation
                                    $attachment_url = wp_get_attachment_url($asset->thumbnail_id);
                                    $attachment_mime = get_post_mime_type($asset->thumbnail_id);
                                    
                                    if ($attachment_mime === 'image/gif') {
                                        // For GIFs, use original file to preserve animation
                                        echo '<img src="' . esc_url($attachment_url) . '" alt="' . esc_attr($asset->title) . '" loading="lazy" style="max-width: 160px; max-height: 160px; width: auto; height: auto; object-fit: contain;">';
                                    } else {
                                        // For other images, use WordPress resized version for optimization
                                        $thumbnail = wp_get_attachment_image($asset->thumbnail_id, 'medium', false, array(
                                            'alt' => esc_attr($asset->title),
                                            'loading' => 'lazy'
                                        )); 
                                        echo $thumbnail;
                                    }
                                    ?>
                                <?php else: ?>
                                    <div class="no-thumbnail"><?php esc_html_e('No Image', 'asset-manager'); ?></div>
                                <?php endif; ?>
                            </div>
                        </td>
                        
                        <!-- Low-Res Column -->
                        <td class="product-info-cell" data-label="<?php esc_attr_e('Web Low-Res', 'asset-manager'); ?>">
                            <?php if ($asset->low_res_id): ?>
                                <div class="product-details-card">
                                    <?php 
                                    $low_res_url = wp_get_attachment_url($asset->low_res_id);
                                    $low_res_meta = wp_get_attachment_metadata($asset->low_res_id);
                                    $low_res_path = get_attached_file($asset->low_res_id);
                                    $low_res_size = $low_res_path ? filesize($low_res_path) : 0;
                                    
                                    $dimensions = '';
                                    if (wp_attachment_is_image($asset->low_res_id) && isset($low_res_meta['width']) && isset($low_res_meta['height'])) {
                                        $dimensions = $low_res_meta['width'] . ' x ' . $low_res_meta['height'];
                                    }
                                    ?>
                                    
                                    <p class="product-detail-item"><?php echo esc_html($asset->title . ' - ' . $asset->low_res_label); ?></p>
                                    <?php if ($asset->description): ?>
                                        <p class="product-detail-item"><?php echo esc_html($asset->description); ?></p>
                                    <?php endif; ?>
                                    
                                    <p class="product-detail-item">
                                        
                                        <a class="doclink" href="<?php echo esc_url($low_res_url); ?>" download="<?php echo esc_attr(basename(get_attached_file($asset->low_res_id))); ?>" rel="noopener"><?php esc_html_e('Download', 'asset-manager'); ?></a>
                                    </p>
                                    
                                    <p class="product-detail-item">
                                        <strong><?php esc_html_e('Size:', 'asset-manager'); ?></strong> 
                                        <?php if ($dimensions): ?>
                                            <?php echo $dimensions; ?> (<?php echo asset_manager_format_file_size($low_res_size); ?>)
                                        <?php else: ?>
                                            <?php echo asset_manager_format_file_size($low_res_size); ?>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                        </td>
                        
                        <!-- High-Res Column -->
                        <td class="product-info-cell" data-label="<?php esc_attr_e('Web High-Res', 'asset-manager'); ?>">
                            <?php if ($asset->high_res_id): ?>
                                <div class="product-details-card">
                                    <?php 
                                    $high_res_url = wp_get_attachment_url($asset->high_res_id);
                                    $high_res_meta = wp_get_attachment_metadata($asset->high_res_id);
                                    $high_res_path = get_attached_file($asset->high_res_id);
                                    $high_res_size = $high_res_path ? filesize($high_res_path) : 0;
                                    
                                    $dimensions = '';
                                    if (wp_attachment_is_image($asset->high_res_id) && isset($high_res_meta['width']) && isset($high_res_meta['height'])) {
                                        $dimensions = $high_res_meta['width'] . ' x ' . $high_res_meta['height'];
                                    }
                                    ?>
                                    
                                    <p class="product-detail-item"><?php echo esc_html($asset->title . ' - ' . $asset->high_res_label); ?></p>
                                    <?php if ($asset->description): ?>
                                        <p class="product-detail-item"><?php echo esc_html($asset->description); ?></p>
                                    <?php endif; ?>
                                    
                                    <p class="product-detail-item">
                                       
                                        <a class="doclink" href="<?php echo esc_url($high_res_url); ?>" download="<?php echo esc_attr(basename(get_attached_file($asset->high_res_id))); ?>" rel="noopener"><?php esc_html_e('Download', 'asset-manager'); ?></a>
                                    </p>
                                    
                                    <p class="product-detail-item">
                                        <strong><?php esc_html_e('Size:', 'asset-manager'); ?></strong> 
                                        <?php if ($dimensions): ?>
                                            <?php echo $dimensions; ?> (<?php echo asset_manager_format_file_size($high_res_size); ?>)
                                        <?php else: ?>
                                            <?php echo asset_manager_format_file_size($high_res_size); ?>
                                        <?php endif; ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                        </td>
                        
                        <!-- Print Ready Column -->
                        <td class="product-info-cell" data-label="<?php esc_attr_e('Print Ready', 'asset-manager'); ?>">
                            <?php if ($asset->print_ready_id): ?>
                                <div class="product-details-card">
                                    <?php 
                                    $print_url = wp_get_attachment_url($asset->print_ready_id);
                                    $print_path = get_attached_file($asset->print_ready_id);
                                    $print_size = $print_path ? filesize($print_path) : 0;
                                    ?>
                                    
                                    <p class="product-detail-item"><?php echo esc_html($asset->title . ' - ' . $asset->print_ready_label); ?></p>
                                    <?php if ($asset->description): ?>
                                        <p class="product-detail-item"><?php echo esc_html($asset->description); ?></p>
                                    <?php endif; ?>
                                    
                                    <p class="product-detail-item">
                                        
                                        <a class="doclink" href="<?php echo esc_url($print_url); ?>" download="<?php echo esc_attr(basename(get_attached_file($asset->print_ready_id))); ?>" rel="noopener"><?php esc_html_e('Download', 'asset-manager'); ?></a>
                                    </p>
                                    
                                    <p class="product-detail-item">
                                        <strong><?php esc_html_e('Size:', 'asset-manager'); ?></strong> 
                                        <?php 
                                        $file_ext = strtoupper(pathinfo($print_url, PATHINFO_EXTENSION));
                                        if ($file_ext === 'PDF') {
                                            echo 'Print Quality PDF';
                                        } else {
                                            echo asset_manager_format_file_size($print_size);
                                        }
                                        ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
// Helper to format file size (this file is included outside the class, so $this is unavailable).
// Guarded because the file is included once per [asset_gallery] shortcode - a second gallery
// on the same page would otherwise fatal with "cannot redeclare".
if (!function_exists('asset_manager_format_file_size')) {
    function asset_manager_format_file_size($bytes) {
        if ($bytes == 0) return '0 Bytes';
        $k = 1024;
        $sizes = array('Bytes', 'KB', 'MB', 'GB', 'TB');
        $i = floor(log($bytes) / log($k));
        return round(($bytes / pow($k, $i)), 2) . ' ' . $sizes[$i];
    }
}
?> 