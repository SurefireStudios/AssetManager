jQuery(document).ready(function($) {
    // Media Library Integration
    var mediaFrame;
    var currentInput = '';
    var currentPreview = '';
    
    // Generic media uploader function
    function setupMediaUploader(buttonId, inputId, previewId, removeId) {
        $('#' + buttonId).on('click', function(e) {
            e.preventDefault();
            
            currentInput = inputId;
            currentPreview = previewId;
            
            // If the media frame already exists, reopen it
            if (mediaFrame) {
                mediaFrame.open();
                return;
            }
            
            // Create a new media frame
            mediaFrame = wp.media({
                title: 'Select File',
                button: {
                    text: 'Use this file'
                },
                multiple: false
            });
            
            // When a file is selected, run a callback
            mediaFrame.on('select', function() {
                var attachment = mediaFrame.state().get('selection').first().toJSON();
                
                // Set the attachment ID in the hidden input
                $('#' + currentInput).val(attachment.id);
                
                // Create preview HTML
                var previewHtml = '';
                if (attachment.type === 'image') {
                    previewHtml = '<img src="' + attachment.sizes.thumbnail.url + '" style="max-width: 150px; height: auto; border: 1px solid #ddd; border-radius: 4px;">';
                } else {
                    previewHtml = '<div style="padding: 10px; background: #f7f7f7; border: 1px solid #ddd; border-radius: 4px; display: inline-block;">' +
                                  '<strong>' + attachment.filename + '</strong><br>' +
                                  'Type: ' + attachment.subtype.toUpperCase() + '<br>' +
                                  'Size: ' + formatFileSize(attachment.filesizeInBytes) +
                                  '</div>';
                }
                
                // Show preview and remove button
                $('#' + currentPreview).html(previewHtml);
                $('#' + removeId).show();
            });
            
            // Open the media frame
            mediaFrame.open();
        });
        
        // Remove file functionality
        $('#' + removeId).on('click', function(e) {
            e.preventDefault();
            $('#' + inputId).val('');
            $('#' + previewId).html('');
            $(this).hide();
        });
    }
    
    // Setup media uploaders for each field
    setupMediaUploader('thumbnail_button', 'thumbnail_id', 'thumbnail_preview', 'thumbnail_remove');
    setupMediaUploader('low_res_button', 'low_res_id', 'low_res_preview', 'low_res_remove');
    setupMediaUploader('high_res_button', 'high_res_id', 'high_res_preview', 'high_res_remove');
    setupMediaUploader('print_ready_button', 'print_ready_id', 'print_ready_preview', 'print_ready_remove');
    
    // Show existing files on page load
    function loadExistingPreviews() {
        var fields = ['thumbnail', 'low_res', 'high_res', 'print_ready'];
        
        fields.forEach(function(field) {
            var attachmentId = $('#' + field + '_id').val();
            if (attachmentId) {
                loadAttachmentPreview(attachmentId, field + '_preview', field + '_remove');
            }
        });
    }
    
    // Load attachment preview via AJAX
    function loadAttachmentPreview(attachmentId, previewId, removeId) {
        $.post(assetManager.ajaxurl, {
            action: 'get_attachment_preview',
            attachment_id: attachmentId,
            nonce: assetManager.nonce
        }, function(response) {
            if (response.success) {
                $('#' + previewId).html(response.data.html);
                $('#' + removeId).show();
            }
        });
    }
    
    // Drag and Drop Sorting with Manual Save
    if ($('#asset-list').length) {
        // Show initial status
        $('#save-status').html('<span style="color: #666; font-style: italic;">• Ready to save current order</span>');
        
        $('#asset-list').sortable({
            handle: '.asset-handle',
            cursor: 'move',
            placeholder: 'asset-placeholder',
            update: function(event, ui) {
                // Show that changes are ready to save
                $('#save-status').html('<span style="color: #d63638; font-style: italic;">• Ready to save changes</span>');
            }
        });
        
        // Save Order Button Click Handler - Always Available
        $('#save-asset-order').on('click', function() {
            var $button = $(this);
            var $status = $('#save-status');
            
            // Get current order
            var order = [];
            $('#asset-list .asset-item').each(function() {
                order.push($(this).data('id'));
            });
            
            // Disable button and show saving status
            $button.prop('disabled', true).html('<span class="dashicons dashicons-update-alt" style="animation: spin 1s linear infinite; margin-right: 5px;"></span>Saving...');
            $status.html('<span style="color: #0073aa; font-style: italic;">• Saving changes...</span>');
            
            // Save via AJAX
            $.post(assetManager.ajaxurl, {
                action: 'update_asset_order',
                order: order,
                nonce: assetManager.nonce
            }, function(response) {
                if (response === 'success') {
                    $button.prop('disabled', false).html('<span class="dashicons dashicons-saved" style="margin-right: 5px;"></span>Save Order');
                    $status.html('<span style="color: #00a32a; font-style: italic;">• Changes saved successfully!</span>');
                    
                    // Clear success message after 3 seconds
                    setTimeout(function() {
                        $status.html('');
                    }, 3000);
                } else {
                    $button.prop('disabled', false).html('<span class="dashicons dashicons-saved" style="margin-right: 5px;"></span>Save Order');
                    $status.html('<span style="color: #d63638; font-style: italic;">• Error saving changes. Please try again.</span>');
                }
            }).fail(function() {
                $button.prop('disabled', false).html('<span class="dashicons dashicons-saved" style="margin-right: 5px;"></span>Save Order');
                $status.html('<span style="color: #d63638; font-style: italic;">• Error saving changes. Please try again.</span>');
            });
        });
    }
    
    // File size formatter
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        var k = 1024;
        var sizes = ['Bytes', 'KB', 'MB', 'GB'];
        var i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
    
    // Load existing previews on page load
    loadExistingPreviews();
});

// AJAX handler for getting attachment previews
jQuery(document).ready(function($) {
    // This needs to be available globally for WordPress AJAX
    window.assetManagerGetPreview = function(attachmentId, previewId, removeId) {
        $.post(assetManager.ajaxurl, {
            action: 'get_attachment_preview',
            attachment_id: attachmentId,
            nonce: assetManager.nonce
        }, function(response) {
            if (response.success) {
                $('#' + previewId).html(response.data.html);
                $('#' + removeId).show();
            }
        });
    };
}); 