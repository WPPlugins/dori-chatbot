<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

/**
 * WooCommerce Integration for Dori Chatbot
 * Simplified version - handles key retrieval, testing, and generation
 */

class Dori_Chatbot_WooCommerce_Integration {
    
    /**
     * Initialize the WooCommerce integration
     */
    public static function init() {
        add_action('admin_post_generate_woocommerce_keys', array(__CLASS__, 'handle_create_keys'));
        add_action('admin_post_update_order_tracking', array(__CLASS__, 'handle_order_tracking_update'));
    }
    

    /**
     * Call API with client authentication
     */
    public static function call_api($api_url, $data) {
        $client_id = get_option('dori-chatbot-client-id');
        $client_secret = get_option('dori-chatbot-client-secret');
        
        if (empty($client_id) || empty($client_secret)) {
            throw new Exception('Client ID or Client Secret not configured');
        }

        $body = wp_json_encode($data);
        $timestamp = time();
        $to_sign = "POST\n{$body}\n{$timestamp}";
        $signature = hash_hmac('sha256', $to_sign, $client_secret);

        $args = array(
            'headers' => array(
                'X-Client-Id' => $client_id,
                'X-Signature' => $signature,
                'X-Timestamp' => $timestamp,
                'Content-Type' => 'application/json',
            ),
            'body' => $body,
            'timeout' => 30,
        );

        return wp_remote_post($api_url, $args);
    }
    
    /**
     * Main function to get and test existing keys
     * 
     * @return array|false Returns key data if valid keys exist, false otherwise
     */
    public static function get_and_test_keys() {
        if (!class_exists('WooCommerce')) {
            return false;
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'woocommerce_api_keys';
        
        // Check if WooCommerce API keys table exists
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
            return false;
        }
        
        // Get existing Dori Chatbot keys
        $existing_keys = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT consumer_key, consumer_secret, description FROM $table_name WHERE description LIKE %s AND consumer_key IS NOT NULL AND consumer_secret IS NOT NULL ORDER BY key_id DESC LIMIT 1",
                '%Dori Chatbot%'
            ),
            ARRAY_A
        );
        
        if (!$existing_keys) {
            return false;
        }
        
        // Test if keys work by making a simple API call
        $site_url = get_site_url();
        $api_url = $site_url . '/wp-json/wc/v3/system_status';
        
        $response = wp_remote_get($api_url, array(
            'timeout' => 10,
            'headers' => array(
                'Authorization' => 'Basic ' . base64_encode($existing_keys['consumer_key'] . ':' . $existing_keys['consumer_secret']),
                'Content-Type' => 'application/json'
            ),
        ));
        
        // If API call successful, keys are working
        if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
            return $existing_keys;
        }
        
        return false;
    }
    
    /**
     * Handle creating new keys and sending to server
     */
    public static function handle_create_keys() {
        // Security checks
        if (!wp_verify_nonce($_POST['woocommerce_keys_nonce'], 'generate_woocommerce_keys')) {
            wp_die('Security check failed');
        }
        
        if (!current_user_can('manage_options')) {
            wp_die('You do not have permission to perform this action');
        }
        
        if (!class_exists('WooCommerce')) {
            wp_die('WooCommerce is not installed or activated');
        }
        
        try {
            // Generate new keys
            $keys = self::generate_keys();
            
            // Send keys to server
            self::send_to_server($keys);
            
            wp_redirect(add_query_arg('wc_keys_generated', 'success', wp_get_referer()));
            exit;
            
        } catch (Exception $e) {
            wp_redirect(add_query_arg(array(
                'wc_keys_generated' => 'error', 
                'error_message' => urlencode($e->getMessage())
            ), wp_get_referer()));
            exit;
        }
    }
    
    /**
     * Generate WooCommerce API keys
     */
    private static function generate_keys() {
        global $wpdb;
        
        $consumer_key = 'ck_' . wp_generate_password(40, false);
        $consumer_secret = 'cs_' . wp_generate_password(40, false);
        
        $table_name = $wpdb->prefix . 'woocommerce_api_keys';
        
        $result = $wpdb->insert(
            $table_name,
            array(
                'user_id' => get_current_user_id(),
                'description' => 'Dori Chatbot Auto Generated Keys - ' . gmdate('Y-m-d H:i:s'),
                'permissions' => 'read_write',
                'consumer_key' => wc_api_hash($consumer_key),
                'consumer_secret' => $consumer_secret,
                'nonces' => '',
                'truncated_key' => substr($consumer_key, -7),
            ),
            array('%d', '%s', '%s', '%s', '%s', '%s', '%s')
        );
        
        if ($result === false) {
            throw new Exception('Failed to save WooCommerce API keys to database');
        }
        
        return array(
            'consumer_key' => $consumer_key,
            'consumer_secret' => $consumer_secret
        );
    }
    
    /**
     * Send keys to server
     */
    private static function send_to_server($keys) {
        $api_url = "https://standardapi.dori.tech/woocommerce/integrate";
        
        $data = array(
            'consumer_key' => $keys['consumer_key'],
            'consumer_secret' => $keys['consumer_secret'],
            'site_url' => get_site_url(),
            'site_name' => get_bloginfo('name'),
            'woocommerce_version' => class_exists('WooCommerce') ? WC()->version : 'Not installed',
            'wp_version' => get_bloginfo('version'),
            'allow_order_tracking' => get_option('dori_chatbot_allow_order_tracking', 0),
            'generated_at' => current_time('mysql')
        );
        
        $response = self::call_api($api_url, $data);
        
        if (is_wp_error($response)) {
            throw new Exception('Failed to send data to server: ' . esc_html($response->get_error_message()));
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            $response_body = wp_remote_retrieve_body($response);
            throw new Exception('Server responded with error code ' . esc_html($response_code) . ': ' . esc_html($response_body));
        }
        
        // Parse response and save sharing_id
        $response_body = wp_remote_retrieve_body($response);
        $response_data = json_decode($response_body, true);
        
        if (!$response_data['success']) {
            throw new Exception('Server error: ' . esc_html($response_data['message']));
        }
        
        if (isset($response_data['sharing_id'])) {
            update_option('dori-chatbot-sharing-id', $response_data['sharing_id']);
        }
    }
    
    /**
     * Render the settings section
     */
    public static function render_settings_section() {
        // Handle status messages
        if (isset($_GET['wc_keys_generated'])) {
            $status = $_GET['wc_keys_generated'];
            switch ($status) {
                case 'success':
                    echo '<div class="notice notice-success is-dismissible"><p><strong>Success!</strong> WooCommerce API keys have been generated and sent to your server.</p></div>';
                    break;
                case 'error':
                    $error_message = isset($_GET['error_message']) ? urldecode($_GET['error_message']) : 'Unknown error occurred';
                    echo '<div class="notice notice-error is-dismissible"><p><strong>Error:</strong> ' . esc_html($error_message) . '</p></div>';
                    break;
            }
        }
        
        // Handle order tracking update message
        if (isset($_GET['order_tracking_updated']) && $_GET['order_tracking_updated'] === 'success') {
            echo '<div class="notice notice-success is-dismissible"><p><strong>Success!</strong> Order tracking setting has been updated.</p></div>';
        }
        
        // Check if WooCommerce is installed
        if (!class_exists('WooCommerce')) {
            ?>
            <div class="dv-step dv-step-disabled">
                <div class="dv-step-header">
                    <span class="dv-step-number">2</span>
                    <h2>Connect Your Store</h2>
                </div>
                <div class="dv-step-content">
                                            <div class="dv-notice dv-notice-error">
                            <div class="dv-notice-icon">⚠</div>
                            <div class="dv-notice-content">
                                <strong>WooCommerce Required:</strong> Please install and activate WooCommerce to connect your store to Dori service.
                            </div>
                        </div>
                </div>
            </div>
            <?php
            return;
        }
        
        // Check if client credentials are configured
        $client_id = get_option('dori-chatbot-client-id');
        $client_secret = get_option('dori-chatbot-client-secret');
        
        if (empty($client_id) || empty($client_secret)) {
            ?>
            <div class="dv-step dv-step-disabled">
                <div class="dv-step-header">
                    <span class="dv-step-number">2</span>
                    <h2>Connect Your Store</h2>
                </div>
                <div class="dv-step-content">
                    <div class="dv-notice dv-notice-error">
                        <div class="dv-notice-icon">🔑</div>
                        <div class="dv-notice-content">
                            <strong>API Key Required:</strong> Please save your API key in Step 1 above before proceeding with store connection.
                        </div>
                    </div>
                </div>
            </div>
            <?php
            return;
        }
        
        // Get and test keys
        $existing_keys = self::get_and_test_keys();
        ?>
        
        <!-- Step 2: WooCommerce Integration -->
        <div class="dv-step">
            <div class="dv-step-header">
                <span class="dv-step-number">2</span>
                <h2>Connect Your Store</h2>
            </div>
            <div class="dv-step-content">
                <p class="dv-description">
                    Connect your WooCommerce store to the Dori service. This will automatically generate 
                    secure API keys and send them to your server for integration.
                </p>
        
                <div class="dv-status dv-status-success">
                    <span class="dv-status-icon">✓</span>
                    <span class="dv-status-text">WooCommerce Version <?php echo esc_html(WC()->version); ?> is installed and active</span>
                </div>
                
                <?php if ($existing_keys): ?>
                    <div class="dv-status dv-status-success">
                        <span class="dv-status-icon">🔗</span>
                        <span class="dv-status-text">Store is already connected and working properly</span>
                    </div>
                    <div class="dv-help-text">
                        Connection established: <?php echo esc_html($existing_keys['description']); ?>
                    </div>
                <?php else: ?>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="dv-integration-form" id="connect-store-form">
                        <input type="hidden" name="action" value="generate_woocommerce_keys">
                        <?php wp_nonce_field('generate_woocommerce_keys', 'woocommerce_keys_nonce'); ?>
                        
                        <div class="dv-step-actions">
                            <button type="submit" class="dv-btn dv-btn-primary" id="connect-store-btn">
                                <span class="dv-btn-text">🔗 Connect Store to Dori</span>
                                <span class="dv-btn-loading" style="display: none;">
                                    <span class="dv-spinner"></span>
                                    Connecting...
                                </span>
                            </button>
                        </div>
                        <div class="dv-help-text">
                            This will securely generate API keys and establish the connection with your Dori service.
                        </div>
                        
                        <div class="dv-loading-message" id="loading-message" style="display: none;">
                            <div class="dv-loading-content">
                                <div class="dv-loading-spinner">
                                    <div class="dv-spinner-ring"></div>
                                </div>
                                <div class="dv-loading-text">
                                    <h4>🔄 Connecting Your Store...</h4>
                                    <p>This is a heavy process that may take up to 10 seconds.</p>
                                    <p>Please wait while we securely establish the connection.</p>
                                    <div class="dv-loading-steps">
                                        <div class="dv-step-item active" id="step-1">📝 Generating API keys...</div>
                                        <div class="dv-step-item" id="step-2">🔒 Securing connection...</div>
                                        <div class="dv-step-item" id="step-3">🚀 Finalizing setup...</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                    
                    <script>
                    jQuery(document).ready(function($) {
                        $('#connect-store-form').on('submit', function(e) {
                            var $form = $(this);
                            var $btn = $('#connect-store-btn');
                            var $btnText = $btn.find('.dv-btn-text');
                            var $btnLoading = $btn.find('.dv-btn-loading');
                            var $loadingMessage = $('#loading-message');
                            
                            // Show confirmation dialog
                            if (!confirm('This will connect your store to Dori service. The process may take up to 10 seconds. Continue?')) {
                                e.preventDefault();
                                return false;
                            }
                            
                            // Disable button and show loading state
                            $btn.prop('disabled', true).addClass('dv-btn-loading-state');
                            $btnText.hide();
                            $btnLoading.show();
                            $loadingMessage.fadeIn(300);
                            
                            // Animate through steps
                            setTimeout(function() {
                                $('#step-1').removeClass('active');
                                $('#step-2').addClass('active');
                            }, 3000);
                            
                            setTimeout(function() {
                                $('#step-2').removeClass('active');
                                $('#step-3').addClass('active');
                            }, 6000);
                            
                            // Allow form submission to continue
                            return true;
                        });
                    });
                    </script>
                <?php endif; ?>
        
            </div>
        </div>
        <?php
    }
    
    /**
     * Handle order tracking setting update
     */
    public static function handle_order_tracking_update() {
        // Security checks
        if (!wp_verify_nonce($_POST['order_tracking_nonce'], 'update_order_tracking')) {
            wp_die('Security check failed');
        }
        
        if (!current_user_can('manage_options')) {
            wp_die('You do not have permission to perform this action');
        }
        
        // Get the tracking setting value
        $allow_tracking = isset($_POST['allow_order_tracking']) ? 1 : 0;
        
        // Save to WordPress options
        update_option('dori_chatbot_allow_order_tracking', $allow_tracking);
        
        // Redirect back with success message
        wp_redirect(add_query_arg('order_tracking_updated', 'success', wp_get_referer()));
        exit;
    }
}

// Initialize the WooCommerce integration
Dori_Chatbot_WooCommerce_Integration::init(); 