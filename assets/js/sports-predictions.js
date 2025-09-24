/**
 * Sports Predictions JavaScript
 */

(function($) {
    'use strict';
    
    // Store refresh timers for each container
    const refreshTimers = {};
    
    $(document).ready(function() {
        // Initialize all prediction containers
        $('.sports-predictions-container').each(function() {
            initializePredictionContainer($(this));
        });
        
        // Date picker form submission
        $(document).on('submit', '.sp-date-form', function(e) {
            e.preventDefault();
            
            const $container = $(this).closest('.sports-predictions-container');
            const date = $(this).find('input[name="sp-date"]').val();
            const sport = $container.data('sport');
            
            // Clear existing refresh timer for this container
            const containerId = $container.attr('id');
            if (refreshTimers[containerId]) {
                clearInterval(refreshTimers[containerId]);
                delete refreshTimers[containerId];
                
                // Update the indicator
                $container.find('.sp-auto-refresh-indicator').text('Auto-refresh paused - manual date selected');
            }
            
            updatePredictions($container, date, sport);
        });
    });
    
    /**
     * Initialize a prediction container
     */
    function initializePredictionContainer($container) {
        const containerId = $container.attr('id');
        const autoRefresh = $container.data('auto-refresh') === true;
        const refreshInterval = parseInt($container.data('refresh-interval')) || 300;
        const sport = $container.data('sport');
        
        // Set up auto-refresh if enabled
        if (autoRefresh) {
            setupAutoRefresh($container, containerId, refreshInterval);
            
            // Immediate first refresh
            const date = new Date().toISOString().split('T')[0]; // Current date in YYYY-MM-DD format
            updatePredictions($container, date, sport);
        }
    }
    
    /**
     * Set up auto-refresh for a container
     */
    function setupAutoRefresh($container, containerId, intervalSeconds) {
        // Clear any existing timer for this container
        if (refreshTimers[containerId]) {
            clearInterval(refreshTimers[containerId]);
        }
        
        // Set up new timer
        const intervalMs = intervalSeconds * 1000;
        refreshTimers[containerId] = setInterval(function() {
            const sport = $container.data('sport');
            const date = new Date().toISOString().split('T')[0]; // Current date in YYYY-MM-DD format
            
            // Update the date input if it exists
            const $dateInput = $container.find('input[name="sp-date"]');
            if ($dateInput.length) {
                $dateInput.val(date);
            }
            
            updatePredictions($container, date, sport);
        }, intervalMs);
    }
    
    /**
     * Update predictions via AJAX
     */
    function updatePredictions($container, date, sport) {
        const $content = $container.find('.sp-predictions-content');
        
        // Show loading state
        const $loadingIndicator = $('<div class="sp-loading-indicator">Updating predictions...</div>');
        $content.prepend($loadingIndicator);
        $content.addClass('sp-loading');
        
        // Make AJAX request
        $.ajax({
            url: sp_data.ajax_url,
            type: 'POST',
            data: {
                action: 'sp_update_date',
                nonce: sp_data.nonce,
                date: date,
                sport: sport
            },
            success: function(response) {
                $content.removeClass('sp-loading');
                if (response.success) {
                    $content.html(response.data.html);
                    
                    // Update last refresh time
                    const now = new Date();
                    const hours = String(now.getHours()).padStart(2, '0');
                    const minutes = String(now.getMinutes()).padStart(2, '0');
                    const seconds = String(now.getSeconds()).padStart(2, '0');
                    const timeString = `${hours}:${minutes}:${seconds}`;
                    
                    // Find or create the last updated indicator
                    let $lastUpdated = $container.find('.sp-last-updated');
                    if (!$lastUpdated.length) {
                        $lastUpdated = $('<div class="sp-last-updated"></div>');
                        $container.find('.sp-date-picker').append($lastUpdated);
                    }
                    
                    $lastUpdated.text('Last updated: ' + timeString);
                } else {
                    $content.html('<div class="sp-error">Failed to load predictions. Please try again.</div>');
                }
            },
            error: function() {
                $content.removeClass('sp-loading');
                $content.html('<div class="sp-error">Error connecting to server. Please try again.</div>');
            }
        });
    }
    
})(jQuery);