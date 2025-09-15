<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

/**
 * Product Crawler for Dori Chatbot
 * Handles product crawling functionality with progress tracking
 */

class Dori_Chatbot_Product_Crawler {
    
    /**
     * Initialize the Product Crawler
     */
    public static function init() {
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_crawler_scripts'));
        add_action('wp_ajax_start_product_crawl', array(__CLASS__, 'handle_start_crawl'));
        add_action('wp_ajax_get_crawl_status', array(__CLASS__, 'handle_get_crawl_status'));
        add_action('wp_ajax_get_wc_product_count', array(__CLASS__, 'handle_get_product_count'));
    }
    
    /**
     * Get user_id from server A using client credentials
     */
    private static function get_user_id() {
        $client_id = get_option('dori-chatbot-client-id');
        $client_secret = get_option('dori-chatbot-client-secret');
        
        if (empty($client_id) || empty($client_secret)) {
            throw new Exception('Client credentials not configured');
        }
        
        $api_url = "https://standardapi.dori.tech/woocommerce/lookup-user";
        $data = array(
            'client_id' => $client_id,
            'client_secret' => $client_secret
        );
        
        $response = wp_remote_post($api_url, array(
            'method' => 'POST',
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($data),
        ));
        
        if (is_wp_error($response)) {
            throw new Exception('Failed to lookup user: ' . esc_html($response->get_error_message()));
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            $response_body = wp_remote_retrieve_body($response);
            throw new Exception('Server error: ' . esc_html($response_body));
        }
        
        $response_body = wp_remote_retrieve_body($response);
        $response_data = json_decode($response_body, true);
        
        if (!$response_data['success']) {
            throw new Exception('User lookup failed: Invalid response');
        }
        
        return $response_data['user_id'];
    }
    
    /**
     * Add crawler menu to admin (keeping for backward compatibility)
     */
    public static function add_crawler_menu() {
        add_submenu_page(
            'dori-chatbot-settings',    // Parent slug
            'Crawler Status',           // Page title
            'Crawler Status',           // Menu title
            'manage_options',           // Capability
            'dori-product-crawler',     // Menu slug
            array(__CLASS__, 'render_crawler_page') // Function
        );
    }
    
    /**
     * Render crawler section for main settings page
     */
    public static function render_crawler_section() {
        $client_id = get_option('dori-chatbot-client-id');
        $client_secret = get_option('dori-chatbot-client-secret');
        
        if (empty($client_id) || empty($client_secret)) {
            ?>
            <div class="dv-step dv-step-disabled">
                <div class="dv-step-header">
                    <h2>Crawler Status</h2>
                </div>
                <div class="dv-step-content">
                    <div class="dv-notice dv-notice-error">
                        <div class="dv-notice-icon">🔑</div>
                        <div class="dv-notice-content">
                            <strong>API Key Required:</strong> Complete Step 1 to view crawler status.
                        </div>
                    </div>
                </div>
            </div>
            <?php
            return;
        }
        
        if (!class_exists('WooCommerce')) {
            ?>
            <div class="dv-step dv-step-disabled">
                <div class="dv-step-header">
                    <h2>Crawler Status</h2>
                </div>
                <div class="dv-step-content">
                    <div class="dv-notice dv-notice-error">
                        <div class="dv-notice-icon">⚠</div>
                        <div class="dv-notice-content">
                            <strong>WooCommerce Required:</strong> Install WooCommerce to use the product crawler.
                        </div>
                    </div>
                </div>
            </div>
            <?php
            return;
        }
        
        ?>
        <div class="dv-step">
            <div class="dv-step-header">
                <h2>Crawler Status</h2>
            </div>
            <div class="dv-step-content">
                <p class="dv-description">
                    Monitor your product crawling status. The crawler syncs your WooCommerce products 
                    with Mori service for better product recommendations.
                </p>
                
                <div id="dv-crawler-status">
                    <div class="dv-status-loading">Loading crawler status...</div>
                </div>
                
                <div id="dv-crawler-progress" style="display: none;">
                    <div class="progress-container">
                        <div class="progress-bar">
                            <div class="progress-fill" id="dv-progress-fill"></div>
                        </div>
                        <div class="progress-text">
                            <span id="dv-progress-current">0</span> / <span id="dv-progress-total">0</span> products crawled
                            (<span id="dv-progress-percentage">0%</span>)
                        </div>
                    </div>
                </div>
                
                <div class="dv-step-actions" id="dv-crawl-actions">
                    <button id="dv-start-crawl-btn" class="dv-btn dv-btn-primary" style="display: none;">
                        🚀 Start Product Sync
                    </button>
                </div>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            var crawlerStatusInterval;
            var shouldAutoStart = false;
            var totalProducts = 0;
            
            // Get total in-stock products count
            function getTotalProducts() {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'get_wc_product_count',
                        nonce: '<?php echo esc_attr(wp_create_nonce('dori_crawler_nonce')); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            totalProducts = response.data.count || 100;
                        }
                    }
                });
            }
            
            // Load crawler status
            function loadCrawlerStatus() {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'get_crawl_status',
                        nonce: '<?php echo esc_attr(wp_create_nonce('dori_crawler_nonce')); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            var status = response.data;
                            updateCrawlerDisplay(status);
                        } else {
                            $('#dv-crawler-status').html('<div class="dv-notice dv-notice-error"><div class="dv-notice-content">Unable to load crawler status</div></div>');
                        }
                    },
                    error: function() {
                        $('#dv-crawler-status').html('<div class="dv-notice dv-notice-error"><div class="dv-notice-content">Unable to load crawler status</div></div>');
                    }
                });
            }
            
            function updateCrawlerDisplay(status) {
                var statusHtml = '<div class="dv-crawler-info">';
                statusHtml += '<div class="dv-status-item"><strong>Status:</strong> <span class="dv-status-' + status.status + '">' + getStatusText(status.status) + '</span></div>';
                statusHtml += '<div class="dv-status-item"><strong>Last Crawl:</strong> ' + (status.last_crawl_time || 'Never') + '</div>';
                statusHtml += '<div class="dv-status-item"><strong>Products Synced:</strong> ' + (status.last_total_crawled || '0') + '</div>';
                statusHtml += '</div>';
                $('#dv-crawler-status').html(statusHtml);
                
                // Clear any existing interval first
                if (crawlerStatusInterval) {
                    clearInterval(crawlerStatusInterval);
                    crawlerStatusInterval = null;
                }
                
                // Handle different statuses
                if (status.status === 'not_in_queue') {
                    $('#dv-crawler-progress').hide();
                    if (shouldAutoStart && status.last_crawl_time === null) {
                        // Auto-start if this is first time setup
                        startCrawl();
                        $('#dv-start-crawl-btn').hide();
                    } else if (!shouldAutoStart) {
                        // Only show manual start button if not auto-starting
                        $('#dv-start-crawl-btn').show();
                    }
                } else if (status.status === 'queued') {
                    $('#dv-start-crawl-btn').hide();
                    $('#dv-crawler-progress').hide();
                    var queueNotice = '<div class="dv-notice dv-notice-info"><div class="dv-notice-content">Your product sync is queued. It will start processing soon.</div></div>';
                    $('#dv-crawler-status').append(queueNotice);
                    
                    // Auto-refresh for queued status
                    crawlerStatusInterval = setInterval(loadCrawlerStatus, 10000);
                } else if (status.status === 'in_progress') {
                    $('#dv-start-crawl-btn').hide();
                    $('#dv-crawler-progress').show();
                    updateProgress(status.total_in_progress_crawled, totalProducts || status.estimated_total || 100);
                    
                    // Auto-refresh for in-progress status
                    crawlerStatusInterval = setInterval(loadCrawlerStatus, 5000);
                } else {
                    $('#dv-start-crawl-btn').hide();
                    $('#dv-crawler-progress').hide();
                }
            }
            
            function getStatusText(status) {
                switch(status) {
                    case 'not_in_queue': return 'Ready';
                    case 'queued': return 'Queued';
                    case 'in_progress': return 'Syncing...';
                    default: return status;
                }
            }
            
            function updateProgress(current, total) {
                var percentage = total > 0 ? Math.round((current / total) * 100) : 0;
                $('#dv-progress-fill').css('width', percentage + '%');
                $('#dv-progress-current').text(current);
                $('#dv-progress-total').text(total);
                $('#dv-progress-percentage').text(percentage + '%');
            }
            
            function startCrawl() {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'start_product_crawl',
                        nonce: '<?php echo esc_attr(wp_create_nonce('dori_crawler_nonce')); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            loadCrawlerStatus();
                        }
                    }
                });
            }
            
            // Manual start button click
            $('#dv-start-crawl-btn').on('click', function() {
                startCrawl();
            });
            
            // Check if auto-crawling was started (from URL parameter)
            var urlParams = new URLSearchParams(window.location.search);
            var autoCrawlStarted = urlParams.get('auto_crawl_started');
            var isSuccessfulConnection = $('.dv-notice-success').length > 0;
            
            if (autoCrawlStarted === 'true' || isSuccessfulConnection) {
                shouldAutoStart = true;
                // Hide the manual start button completely for auto-started crawls
                $('#dv-crawl-actions').hide();
            }
            
            // Initial load
            getTotalProducts();
            loadCrawlerStatus();
        });
        </script>
        <?php
    }
    
    /**
     * Enqueue scripts and styles for crawler page
     */
    public static function enqueue_crawler_scripts($hook) {
        if ($hook !== 'dori-chatbot_page_dori-product-crawler') {
            return;
        }
        
        wp_enqueue_script(
            'dori-crawler-js',
            plugins_url('/assets/js/product-crawler.js', dirname(__FILE__)),
            array('jquery'),
            filemtime(plugin_dir_path(dirname(__FILE__)) . 'assets/js/product-crawler.js'),
            true
        );
        
        wp_enqueue_style(
            'dori-crawler-css',
            plugins_url('/assets/css/product-crawler.css', dirname(__FILE__)),
            array(),
            filemtime(plugin_dir_path(dirname(__FILE__)) . 'assets/css/product-crawler.css')
        );
        
        // Localize script with AJAX URL and nonce
        wp_localize_script('dori-crawler-js', 'doriCrawler', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('dori_crawler_nonce'),
            'has_client_credentials' => !empty(get_option('dori-chatbot-client-id')) && !empty(get_option('dori-chatbot-client-secret'))
        ));
    }
    
    /**
     * Render the crawler page
     */
    public static function render_crawler_page() {
        $client_id = get_option('dori-chatbot-client-id');
        $client_secret = get_option('dori-chatbot-client-secret');
        
        if (empty($client_id) || empty($client_secret)) {
            echo '<div class="wrap"><h1>Product Crawler</h1>';
            echo '<div class="notice notice-error"><p>Please configure your Integrate credentials in <a href="' . esc_url(admin_url('admin.php?page=dori-chatbot-settings')) . '">Mori Chatbot Settings</a> first.</p></div>';
            echo '</div>';
            return;
        }
        
        if (!class_exists('WooCommerce')) {
            echo '<div class="wrap"><h1>Product Crawler</h1>';
            echo '<div class="notice notice-error"><p>WooCommerce is not installed or activated. Product crawling requires WooCommerce.</p></div>';
            echo '</div>';
            return;
        }
        
        ?>
        <div class="wrap">
            <h1>Product Crawler</h1>
            <div id="crawler-container">
                
                <!-- Crawler Status Section -->
                <div class="crawler-section">
                    <h2>Crawling Status</h2>
                    <div id="crawler-status">
                        <div id="status-loading">Loading status...</div>
                        <div id="status-content" style="display: none;">
                            <div id="status-info">
                                <p><strong>Status:</strong> <span id="crawl-status">Unknown</span></p>
                                <p><strong>Last Crawl:</strong> <span id="last-crawl-time">Never</span></p>
                                <p><strong>Total Products Crawled:</strong> <span id="total-crawled">0</span></p>
                            </div>
                            
                            <div id="queue-notice" style="display: none;">
                                <div class="notice notice-info">
                                    <p><strong>Queued:</strong> Your crawl request is in the queue. It may take up to 30 minutes to start processing.</p>
                                </div>
                            </div>
                            
                            <div id="progress-section" style="display: none;">
                                <h3>Crawling Progress</h3>
                                <div class="progress-container">
                                    <div class="progress-bar">
                                        <div class="progress-fill" id="progress-fill"></div>
                                    </div>
                                    <div class="progress-text">
                                        <span id="progress-current">0</span> / <span id="progress-total">0</span> products crawled
                                        (<span id="progress-percentage">0%</span>)
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Controls Section -->
                <div class="crawler-section">
                    <h2>Crawler Controls</h2>
                    <div id="crawler-controls">
                        <button id="start-crawl-btn" class="button button-primary" type="button">
                            Start Product Crawling
                        </button>
                        <button id="refresh-status-btn" class="button" type="button">
                            Refresh Status
                        </button>
                    </div>
                    <div id="crawler-messages"></div>
                </div>
                
                <!-- WooCommerce Info Section -->
                <div class="crawler-section">
                    <h2>WooCommerce Products</h2>
                    <div id="wc-info">
                        <p><strong>Total Available Products:</strong> <span id="wc-product-count">Loading...</span></p>
                        <p class="description">This shows the number of published products in your WooCommerce store.</p>
                    </div>
                </div>
                
            </div>
        </div>
        <?php
    }
    
    /**
     * Handle AJAX request to start crawling
     */
    public static function handle_start_crawl() {
        check_ajax_referer('dori_crawler_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Permission denied');
        }
        
        try {
            // Get user_id temporarily for this operation
            $user_id = self::get_user_id();
            
            // API endpoint to start crawling
            $api_url = "https://plankton-app-zin8g.ondigitalocean.app/add-woocommerce-seller-account/" . $user_id;
            
            $data = array(
                'site_url' => get_site_url()
            );
            
            $response = wp_remote_post($api_url, array(
                'method' => 'POST',
                'timeout' => 30,
                'headers' => array(
                    'Content-Type' => 'application/json'
                ),
                'body' => json_encode($data),
            ));
            
            if (is_wp_error($response)) {
                wp_send_json_error('Failed to start crawling: ' . $response->get_error_message());
            }
            
            $response_code = wp_remote_retrieve_response_code($response);
            if ($response_code !== 200) {
                $response_body = wp_remote_retrieve_body($response);
                wp_send_json_error('Server error: ' . $response_body);
            }
            
            wp_send_json_success('Crawling started successfully');
            
        } catch (Exception $e) {
            wp_send_json_error('Error: ' . $e->getMessage());
        }
    }
    
    /**
     * Handle AJAX request to get crawl status
     */
    public static function handle_get_crawl_status() {
        check_ajax_referer('dori_crawler_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Permission denied');
        }
        
        try {
            // Get user_id temporarily for this operation
            $user_id = self::get_user_id();
            
            // API endpoint to get crawl status (using user_id in URL)
            $api_url = "https://plankton-app-zin8g.ondigitalocean.app/crawl-progress/" . $user_id;
            
            $response = wp_remote_get($api_url, array(
                'timeout' => 15,
                'headers' => array(
                    'Content-Type' => 'application/json'
                ),
            ));
            
            if (is_wp_error($response)) {
                wp_send_json_error('Failed to get status: ' . $response->get_error_message());
            }
            
            $response_code = wp_remote_retrieve_response_code($response);
            if ($response_code !== 200) {
                wp_send_json_error('Server error: ' . wp_remote_retrieve_response_code($response));
            }
            
            $body = wp_remote_retrieve_body($response);
            $status_data = json_decode($body, true);
            
            if (!$status_data) {
                wp_send_json_error('Invalid response from server');
            }
            
            wp_send_json_success($status_data);
            
        } catch (Exception $e) {
            wp_send_json_error('Error: ' . $e->getMessage());
        }
    }
    
    /**
     * Handle AJAX request to get WooCommerce in-stock product count
     */
    public static function handle_get_product_count() {
        check_ajax_referer('dori_crawler_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Permission denied');
        }
        
        if (!class_exists('WooCommerce')) {
            wp_send_json_error('WooCommerce not available');
        }
        
        // Get count of published products that are in stock
        $args = array(
            'status' => 'publish',
            'stock_status' => 'instock',
            'return' => 'ids',
            'limit' => -1
        );
        
        $products = wc_get_products($args);
        $count = count($products);
        
        wp_send_json_success(array('count' => $count));
    }
}

// Initialize the Product Crawler when WordPress is ready
add_action('init', array('Dori_Chatbot_Product_Crawler', 'init')); 