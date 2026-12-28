(function($) {
    function dpessrInitTabs() {
        $('.dpessr-tabs .dpessr-tab').on('click', function(e) {
            e.preventDefault();

            if( $(this).hasClass('active') ) { return; }

            var target = $(this).attr('href');

            if( !$(target).length ) { return;}

            // Activate the clicked tab
            $('.dpessr-tabs .dpessr-tab').removeClass('active');
            $(this).addClass('active');

            // Show the corresponding tab content
            $('.dpessr-tab-panel').removeClass('active').hide();
            $(target).show().addClass('active');
        });
    }

    function dpessrInitReviewNotice() {
        // Clicking "rate it" opens WordPress.org in a new tab (native <a target="_blank">)
        // and silently marks the notice as dismissed on our end in the background.
        $(document).on('click', '.dpessr-rate-link', function() {
            var markUrl = $(this).data('mark-url');
            if (markUrl) {
                $.get(markUrl);
            }
        });
    }

    function dpessrInitSortableNetworks() {
        var $list = $('.dpessr-sortable-networks');
        if ( ! $list.length || ! $.fn.sortable ) {
            return;
        }

        $list.sortable({
            items: '> .dpessr-sortable-item',
            handle: '.dpessr-drag-handle',
            axis: 'y',
            placeholder: 'dpessr-sort-placeholder',
            tolerance: 'pointer',
            forcePlaceholderSize: true
        });

        $list.on('keydown', '.dpessr-drag-handle', function(e) {
            if ( e.key !== 'ArrowUp' && e.key !== 'ArrowDown' ) {
                return;
            }

            e.preventDefault();
            var $handle = $(this);
            var $item   = $handle.closest('.dpessr-sortable-item');

            if ( e.key === 'ArrowUp' ) {
                var $prev = $item.prev('.dpessr-sortable-item');
                if ( $prev.length ) {
                    $item.insertBefore($prev);
                    $handle.trigger('focus');
                }
            } else {
                var $next = $item.next('.dpessr-sortable-item');
                if ( $next.length ) {
                    $item.insertAfter($next);
                    $handle.trigger('focus');
                }
            }
        });
    }

    $(document).ready(function() {
        dpessrInitTabs();
        dpessrInitReviewNotice();
        dpessrInitSortableNetworks();
    });
})(jQuery);