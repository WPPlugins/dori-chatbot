jQuery(document).ready(function($) {
    'use strict';
    
    let statusUpdateInterval;
    let isUpdatingStatus = false;
    
    // Initialize the crawler page
    initializeCrawlerPage();
    
    function initializeCrawlerPage() {
        // Load initial data
        loadWooCommerceProductCount();
        loadCrawlStatus();
        
        // Bind event handlers
        $('#start-crawl-btn').on('click', startCrawling);
        $('#refresh-status-btn').on('click', refreshStatus);
        
        // Start periodic status updates
        startStatusUpdates();
    }
    
    function loadWooCommerceProductCount() {
        $.ajax({
            url: doriCrawler.ajax_url,
            type: 'POST',
            data: {
                action: 'get_wc_product_count',
                nonce: doriCrawler.nonce
            },
            success: function(response) {
                if (response.success) {
                    $('#wc-product-count').text(response.data.count);
                } else {
                    $('#wc-product-count').text('Error loading count');
                    console.error('WooCommerce count error:', response.data);
                }
            },
            error: function(xhr, status, error) {
                $('#wc-product-count').text('Error loading count');
                console.error('WooCommerce count AJAX error:', error);
            }
        });
    }
    
    function loadCrawlStatus() {
        if (isUpdatingStatus) return;
        
        isUpdatingStatus = true;
        $('#status-loading').show();
        $('#status-content').hide();
        
        $.ajax({
            url: doriCrawler.ajax_url,
            type: 'POST',
            data: {
                action: 'get_crawl_status',
                nonce: doriCrawler.nonce
            },
            success: function(response) {
                if (response.success) {
                    updateStatusDisplay(response.data);
                } else {
                    showMessage('Error loading status: ' + response.data, 'error');
                    console.error('Status error:', response.data);
                }
            },
            error: function(xhr, status, error) {
                showMessage('Failed to load crawl status. Please check your connection.', 'error');
                console.error('Status AJAX error:', error);
            },
            complete: function() {
                isUpdatingStatus = false;
                $('#status-loading').hide();
                $('#status-content').show();
            }
        });
    }
    
    function updateStatusDisplay(statusData) {
        // Update basic status info
        const status = statusData.status || 'unknown';
        const statusText = formatStatusText(status);
        const statusClass = 'status-' + status.replace('_', '-');
        
        $('#crawl-status')
            .text(statusText)
            .removeClass('status-queued status-in-progress status-completed status-error')
            .addClass(statusClass);
        
        // Update timestamps
        $('#last-crawl-time').text(formatDate(statusData.last_crawl_time));
        $('#total-crawled').text(statusData.last_total_crawled || 0);
        
        // Handle different status states
        handleStatusState(status, statusData);
    }
    
    function handleStatusState(status, statusData) {
        // Hide all conditional sections first
        $('#queue-notice').hide();
        $('#progress-section').hide();
        
        switch (status) {
            case 'queued':
                $('#queue-notice').show();
                $('#start-crawl-btn').prop('disabled', true).text('Crawling Requested');
                break;
                
            case 'in_progress':
                $('#progress-section').show();
                updateProgressBar(statusData);
                $('#start-crawl-btn').prop('disabled', true).text('Crawling in Progress');
                break;
                
            case 'completed':
                $('#start-crawl-btn').prop('disabled', false).text('Start Product Crawling');
                break;
                
            default:
                $('#start-crawl-btn').prop('disabled', false).text('Start Product Crawling');
                break;
        }
    }
    
    function updateProgressBar(statusData) {
        const currentCrawled = statusData.total_in_progress_crawled || 0;
        const totalProducts = parseInt($('#wc-product-count').text()) || 1;
        const percentage = Math.min(Math.round((currentCrawled / totalProducts) * 100), 100);
        
        // Update progress bar
        $('#progress-fill').css('width', percentage + '%');
        
        // Update progress text
        $('#progress-current').text(currentCrawled);
        $('#progress-total').text(totalProducts);
        $('#progress-percentage').text(percentage);
        
        // If progress is 100%, the crawling might be finishing
        if (percentage >= 100) {
            $('#progress-fill').css('background', 'linear-gradient(90deg, #4CAF50 0%, #45a049 100%)');
        } else {
            $('#progress-fill').css('background', 'linear-gradient(90deg, #00a0d2 0%, #0073aa 100%)');
        }
    }
    
    function startCrawling() {
        const $button = $('#start-crawl-btn');
        const originalText = $button.text();
        
        $button.prop('disabled', true).text('Starting...');
        clearMessages();
        
        $.ajax({
            url: doriCrawler.ajax_url,
            type: 'POST',
            data: {
                action: 'start_product_crawl',
                nonce: doriCrawler.nonce
            },
            success: function(response) {
                if (response.success) {
                    showMessage('Crawling started successfully! Please wait for it to begin processing.', 'success');
                    // Refresh status immediately
                    setTimeout(loadCrawlStatus, 1000);
                } else {
                    showMessage('Error: ' + response.data, 'error');
                    $button.prop('disabled', false).text(originalText);
                }
            },
            error: function(xhr, status, error) {
                showMessage('Failed to start crawling. Please try again.', 'error');
                $button.prop('disabled', false).text(originalText);
                console.error('Start crawl AJAX error:', error);
            }
        });
    }
    
    function refreshStatus() {
        const $button = $('#refresh-status-btn');
        const originalText = $button.text();
        
        $button.prop('disabled', true).text('Refreshing...');
        
        loadCrawlStatus();
        
        setTimeout(function() {
            $button.prop('disabled', false).text(originalText);
        }, 1000);
    }
    
    function startStatusUpdates() {
        // Update status every 10 seconds when crawling is active
        statusUpdateInterval = setInterval(function() {
            // Only auto-update if crawling is in progress or queued
            const currentStatus = $('#crawl-status').text().toLowerCase();
            if (currentStatus.includes('progress') || currentStatus.includes('queued')) {
                loadCrawlStatus();
            }
        }, 10000);
    }
    
    function stopStatusUpdates() {
        if (statusUpdateInterval) {
            clearInterval(statusUpdateInterval);
            statusUpdateInterval = null;
        }
    }
    
    function showMessage(message, type) {
        const typeClass = 'notice-' + type;
        const messageHtml = '<div class="notice ' + typeClass + ' is-dismissible"><p>' + 
                          escapeHtml(message) + '</p></div>';
        
        $('#crawler-messages').append(messageHtml);
        
        // Auto-remove success messages after 5 seconds
        if (type === 'success') {
            setTimeout(function() {
                $('#crawler-messages .notice-success').last().fadeOut(function() {
                    $(this).remove();
                });
            }, 5000);
        }
    }
    
    function clearMessages() {
        $('#crawler-messages').empty();
    }
    
    function formatStatusText(status) {
        switch (status) {
            case 'queued':
                return 'Queued';
            case 'in_progress':
                return 'In Progress';
            case 'completed':
                return 'Completed';
            case 'failed':
            case 'error':
                return 'Error';
            default:
                return 'Unknown';
        }
    }
    
    function formatDate(dateString) {
        if (!dateString) return 'Never';
        
        try {
            const date = new Date(dateString);
            return date.toLocaleString();
        } catch (e) {
            return 'Invalid date';
        }
    }
    
    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }
    
    // Handle page visibility changes to pause/resume updates
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            stopStatusUpdates();
        } else {
            startStatusUpdates();
            // Refresh status when page becomes visible again
            loadCrawlStatus();
        }
    });
    
    // Clean up on page unload
    $(window).on('beforeunload', function() {
        stopStatusUpdates();
    });
}); 