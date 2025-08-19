jQuery(document).ready(function($) {
    // Enhanced search functionality with debouncing
    $('.asset-search').each(function() {
        var $search = $(this);
        var $gallery = $search.closest('.asset-manager-gallery');
        var $rows = $gallery.find('.asset-row');
        var searchTimeout;
        
        $search.on('input', function() {
            clearTimeout(searchTimeout);
            
            searchTimeout = setTimeout(function() {
                var searchTerm = $search.val().toLowerCase().trim();
                var visibleCount = 0;
                
                $rows.each(function() {
                    var $row = $(this);
                    var title = $row.data('title') || '';
                    var description = $row.data('description') || '';
                    var text = $row.text().toLowerCase();
                    
                    var isVisible = searchTerm === '' || 
                                  title.indexOf(searchTerm) !== -1 || 
                                  description.indexOf(searchTerm) !== -1 ||
                                  text.indexOf(searchTerm) !== -1;
                    
                    if (isVisible) {
                        $row.show();
                        visibleCount++;
                    } else {
                        $row.hide();
                    }
                });
                
                // Handle no results message
                $gallery.find('.no-results').remove();
                if (visibleCount === 0 && searchTerm.length > 0) {
                    var $tbody = $gallery.find('tbody');
                    var colspan = $tbody.find('tr:first td').length || 4;
                    $tbody.append('<tr class="no-results"><td colspan="' + colspan + '" style="text-align: center; padding: 40px 20px; color: #888; font-style: italic;">No assets found matching "' + $search.val() + '"</td></tr>');
                }
                
                // Update search results count (optional enhancement)
                updateSearchCount($gallery, visibleCount, $rows.length, searchTerm);
                
            }, 300); // 300ms debounce
        });
        
        // Clear search functionality
        $search.on('keydown', function(e) {
            if (e.key === 'Escape') {
                $(this).val('').trigger('input');
            }
        });
    });
    
    // Optional: Add search results counter
    function updateSearchCount($gallery, visible, total, term) {
        $gallery.find('.search-results-count').remove();
        
        if (term && term.length > 0) {
            var countText = visible + ' of ' + total + ' assets found';
            if (visible === 0) {
                countText = 'No assets found';
            } else if (visible === total) {
                countText = 'Showing all ' + total + ' assets';
            }
            
            $gallery.find('.asset-search-wrapper').append(
                '<div class="search-results-count" style="margin-top: 8px; font-size: 14px; color: #888;">' + countText + '</div>'
            );
        }
    }
    
    // Smooth scrolling for large galleries (optional enhancement)
    function smoothScrollToResults() {
        var $firstVisible = $('.asset-row:visible:first');
        if ($firstVisible.length) {
            $('html, body').animate({
                scrollTop: $firstVisible.offset().top - 100
            }, 500);
        }
    }
    
    // Add loading states for images
    $('.product-image-cell img').on('load', function() {
        $(this).addClass('loaded');
    });
    
    // Accessibility enhancements
    $('.asset-search').attr({
        'role': 'searchbox',
        'aria-label': 'Search assets'
    });
    
    // Add keyboard shortcuts
    $(document).on('keydown', function(e) {
        // Ctrl/Cmd + K to focus search
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            $('.asset-search:first').focus();
        }
    });
    
    // Touch-friendly enhancements for mobile
    if ('ontouchstart' in window) {
        $('.doclink').on('touchstart', function() {
            $(this).addClass('touch-active');
        }).on('touchend touchcancel', function() {
            var $this = $(this);
            setTimeout(function() {
                $this.removeClass('touch-active');
            }, 150);
        });
    }
    
    // Performance: Lazy loading for images (if supported)
    if ('IntersectionObserver' in window) {
        var imageObserver = new IntersectionObserver(function(entries, observer) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    var img = entry.target;
                    if (img.dataset.src) {
                        img.src = img.dataset.src;
                        img.removeAttribute('data-src');
                        observer.unobserve(img);
                    }
                }
            });
        });
        
        $('.product-image-cell img[data-src]').each(function() {
            imageObserver.observe(this);
        });
    }
}); 