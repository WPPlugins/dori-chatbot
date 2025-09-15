<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

/*
Plugin Name: Mori Chatbot
Description: Dori Chat Bot allows users to integrate a chatbot by simply adding a shortcode to any page.
Version: 2.0.3
Author: Dori Tech
Author URI:  https://dori.tech/
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
*/

// Include WooCommerce integration
require_once plugin_dir_path(__FILE__) . 'includes/woocommerce-integration.php';

// Include Product Crawler
require_once plugin_dir_path(__FILE__) . 'includes/product-crawler.php';

function dori_chatbot_enqueue_scripts() {
    $plugin_dir = plugin_dir_path(__FILE__);

    // Get modification time for cache busting
    $chatbot_js_path = $plugin_dir . 'assets/js/wrapper.js';
    $marked_js_path = $plugin_dir . 'assets/js/marked.min.js';

    $chatbot_js_version = file_exists($chatbot_js_path) ? filemtime($chatbot_js_path) : time();
    $marked_js_version = file_exists($marked_js_path) ? filemtime($marked_js_path) : time();

    // Enqueue marked.min.js - keep as regular script
    wp_enqueue_script(
        'marked-js',
        plugins_url('/assets/js/marked.min.js', __FILE__),
        array(),
        $marked_js_version,
        true
    );

    // Enqueue wrapper.js as module - IMPORTANT: NO DEPENDENCIES HERE!
    wp_register_script(
        'dori-chatbot-script',
        plugins_url('/assets/js/wrapper.js', __FILE__),
        array(), // Remove dependencies from here
        $chatbot_js_version,
        true
    );
    
    // Add type="module" attribute using wp_script_add_data (cleaner approach)
    wp_script_add_data('dori-chatbot-script', 'type', 'module');
    
    // Now enqueue the script
    wp_enqueue_script('dori-chatbot-script');

    // Get the user string from the database
    $sharing_id = get_option('dori-chatbot-sharing-id');

    // Pass the user string and plugin URL to JavaScript
    wp_localize_script('dori-chatbot-script', 'chatbotData', array(
        'sharingID' => esc_js($sharing_id),
        'pluginUrl' => plugins_url('/', __FILE__),
        'markedUrl' => plugins_url('/assets/js/marked.min.js', __FILE__), // Add the URL to marked.js
    ));
}
add_action('wp_enqueue_scripts', 'dori_chatbot_enqueue_scripts');

// As a fallback, also add the filter approach
function dori_chatbot_script_tag_fix($tag, $handle, $src) {
    if ('dori-chatbot-script' === $handle) {
        // Remove any existing type attribute first
        $tag = preg_replace('/ type=([\'"])[^\'"]*\1/', '', $tag);
        // Add module type
        $tag = str_replace(' src=', ' type="module" src=', $tag);
    }
    return $tag;
}
add_filter('script_loader_tag', 'dori_chatbot_script_tag_fix', 10, 3);

function dori_chatbot_shortcode() {
    return '<div id="chat-widget-container"></div>';
}
// Update the shortcode tag to match your documentation
add_shortcode('dori-chatbot', 'dori_chatbot_shortcode');

// Hook to create the settings menu
add_action('admin_menu', 'dori_chatbot_create_menu');

function dori_chatbot_create_menu() {
    // Create new menu in the WordPress admin dashboard
    add_menu_page(
        'Dori Setup',     // Page title
        'Dori Chatbot',           // Menu title
        'manage_options',
        'dori-chatbot-settings',    // Menu slug
        'dori_chatbot_settings_page' // Function to display the settings page
    );

    // Register settings
    add_action('admin_init', 'dori_chatbot_register_settings');
}

// Enqueue admin styles
function dori_chatbot_admin_styles($hook) {
    if ($hook !== 'toplevel_page_dori-chatbot-settings') {
        return;
    }
    wp_enqueue_style(
        'dori-admin-style',
        plugins_url('assets/css/admin-style.css', __FILE__),
        array(),
        filemtime(plugin_dir_path(__FILE__) . 'assets/css/admin-style.css')
    );
}
add_action('admin_enqueue_scripts', 'dori_chatbot_admin_styles');

// Hide WordPress footer on Dori settings page
function dori_chatbot_hide_admin_footer($hook) {
    if ($hook === 'toplevel_page_dori-chatbot-settings') {
        add_filter('admin_footer_text', '__return_empty_string', 11);
        add_filter('update_footer', '__return_empty_string', 11);
    }
}
add_action('admin_enqueue_scripts', 'dori_chatbot_hide_admin_footer');

function dori_chatbot_register_settings() {
    // Register integrate field for client_id,client_secret input
    register_setting('dori-chatbot-settings-group', 'dori-chatbot-integrate', array(
        'sanitize_callback' => 'dori_chatbot_sanitize_integrate',
    ));
    
    // Keep sharing_id for internal storage (received from server)
    register_setting('dori-chatbot-settings-group', 'dori-chatbot-sharing-id', array(
        'sanitize_callback' => 'dori_chatbot_sanitize_sharing_id',
    ));

}

// Add handler for combined connect store action
add_action('admin_post_dori_connect_store', 'dori_chatbot_handle_connect_store');

function dori_chatbot_handle_connect_store() {
    // Security checks
    if (!wp_verify_nonce($_POST['dori_connect_store_nonce'], 'dori_connect_store')) {
        wp_die('Security check failed');
    }
    
    if (!current_user_can('manage_options')) {
        wp_die('You do not have permission to perform this action');
    }
    
    if (!class_exists('WooCommerce')) {
        wp_die('WooCommerce is not installed or activated');
    }
    
    try {
        // First, save and parse the integration ID
        $integrate_string = sanitize_text_field($_POST['dori-chatbot-integrate']);
        
        if (empty($integrate_string)) {
            throw new Exception('Integration ID is required');
        }
        
        // Parse client_id,client_secret
        $parts = explode(',', $integrate_string);
        if (count($parts) !== 2) {
            throw new Exception('Invalid Integration ID format. Expected format: client_id,client_secret');
        }
        
        $client_id = trim($parts[0]);
        $client_secret = trim($parts[1]);
        
        if (empty($client_id) || empty($client_secret)) {
            throw new Exception('Both client ID and client secret are required');
        }
        
        // Save the integration data
        update_option('dori-chatbot-integrate', $integrate_string);
        update_option('dori-chatbot-client-id', $client_id);
        update_option('dori-chatbot-client-secret', $client_secret);
        
        // Now generate WooCommerce keys and send to server
        if (class_exists('Dori_Chatbot_WooCommerce_Integration')) {
            // Check if keys already exist and work
            $existing_keys = Dori_Chatbot_WooCommerce_Integration::get_and_test_keys();
            
            if (!$existing_keys) {
                // Generate new keys
                $keys = dori_chatbot_generate_wc_keys();
                
                // Send keys to server
                dori_chatbot_send_keys_to_server($keys);
                
                // Auto-start product crawling after successful connection
                dori_chatbot_auto_start_crawling();
            }
        }
        
        wp_redirect(add_query_arg(array(
            'wc_keys_generated' => 'success',
            'auto_crawl_started' => 'true'
        ), wp_get_referer()));
        exit;
        
    } catch (Exception $e) {
        wp_redirect(add_query_arg(array(
            'wc_keys_generated' => 'error', 
            'error_message' => urlencode($e->getMessage())
        ), wp_get_referer()));
        exit;
    }
}

function dori_chatbot_generate_wc_keys() {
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

function dori_chatbot_send_keys_to_server($keys) {
    $api_url = "https://standardapi.dori.tech/woocommerce/integrate";
    
    $client_id = get_option('dori-chatbot-client-id');
    $client_secret = get_option('dori-chatbot-client-secret');
    
    if (empty($client_id) || empty($client_secret)) {
        throw new Exception('Client ID or Client Secret not configured');
    }
    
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

    $response = wp_remote_post($api_url, $args);
    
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

function dori_chatbot_auto_start_crawling() {
    if (!class_exists('Dori_Chatbot_Product_Crawler')) {
        return;
    }
    
    try {
        // Use the same logic as the AJAX handler but in a direct call
        $client_id = get_option('dori-chatbot-client-id');
        $client_secret = get_option('dori-chatbot-client-secret');
        
        if (empty($client_id) || empty($client_secret)) {
            return;
        }
        
        // Get user_id for the API call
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
            return;
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        if ($response_code !== 200) {
            return;
        }
        
        $response_body = wp_remote_retrieve_body($response);
        $response_data = json_decode($response_body, true);
        
        if (!$response_data['success']) {
            return;
        }
        
        $user_id = $response_data['user_id'];
        
        // Start crawling
        $crawl_api_url = "https://plankton-app-zin8g.ondigitalocean.app/add-woocommerce-seller-account/" . $user_id;
        
        $crawl_data = array(
            'site_url' => get_site_url()
        );
        
        wp_remote_post($crawl_api_url, array(
            'method' => 'POST',
            'timeout' => 30,
            'headers' => array(
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($crawl_data),
        ));
        
        // Note: We don't throw errors here because we don't want to break the connection process
        // if crawling fails to start automatically
        
    } catch (Exception $e) {
        // Silently fail - don't break the connection process
    }
}

function dori_chatbot_sanitize_sharing_id($input) {
    // Sanitize the sharing ID
    return sanitize_text_field($input);
}

function dori_chatbot_sanitize_integrate($input) {
    // Sanitize and parse the integrate string (client_id,client_secret)
    $input = sanitize_text_field($input);
    
    if (empty($input)) {
        // Clear stored credentials if empty
        update_option('dori-chatbot-client-id', '');
        update_option('dori-chatbot-client-secret', '');
        return $input;
    }
    
    // Parse client_id,client_secret
    $parts = explode(',', $input);
    if (count($parts) === 2) {
        $client_id = trim($parts[0]);
        $client_secret = trim($parts[1]);
        
        // Store the parsed values
        update_option('dori-chatbot-client-id', $client_id);
        update_option('dori-chatbot-client-secret', $client_secret);
    } else {
        // Invalid format, clear stored credentials
        update_option('dori-chatbot-client-id', '');
        update_option('dori-chatbot-client-secret', '');
    }
    
    return $input;
}

function dori_chatbot_get_client_credentials() {
    // Helper function to get parsed client credentials
    return array(
        'client_id' => get_option('dori-chatbot-client-id', ''),
        'client_secret' => get_option('dori-chatbot-client-secret', '')
    );
}

function dori_chatbot_settings_page() {
    if (isset($_GET['wc_keys_generated'])) {
        if ($_GET['wc_keys_generated'] === 'success') {
            $message = '<strong>Success!</strong> Your store has been connected to Dori service successfully!';
            if (isset($_GET['auto_crawl_started']) && $_GET['auto_crawl_started'] === 'true') {
                $message .= ' Product crawling has been automatically started.';
            }
            echo '<div class="dv-notice dv-notice-success"><div class="dv-notice-icon">✓</div><div class="dv-notice-content">' . wp_kses_post($message) . '</div></div>';
        } elseif ($_GET['wc_keys_generated'] === 'error') {
            $error_message = isset($_GET['error_message']) ? urldecode($_GET['error_message']) : 'Unknown error occurred';
            echo '<div class="dv-notice dv-notice-error"><div class="dv-notice-icon">⚠</div><div class="dv-notice-content"><strong>Connection Failed:</strong> ' . esc_html($error_message) . '</div></div>';
        }
    }
    
    ?>
    <div class="wrap dv-admin-wrap">
        <div class="dv-header">
            <h1><span class="dv-logo">🤖</span> Dori Setup</h1>
            <p class="dv-subtitle">Connect your WooCommerce store to Dori AI service in just a few simple steps</p>
            <p class="dv-buy-link">Don't have Dori yet? <a href="https://dori.tech" target="_blank" class="dv-header-link">Get Dori at dori.tech →</a></p>
        </div>
        
        <div class="dv-container">
            <?php 
            $client_id = get_option('dori-chatbot-client-id');
            $client_secret = get_option('dori-chatbot-client-secret');
            $sharing_id = get_option('dori-chatbot-sharing-id');
            
            if (!empty($client_id) && !empty($client_secret) && !empty($sharing_id)) {
                ?>
                <div class="dv-step dv-step-success">
                    <div class="dv-step-header">
                        <span class="dv-step-number">✓</span>
                        <h2>Store Connected Successfully!</h2>
                    </div>
                    <div class="dv-step-content">
                        <div class="dv-notice dv-notice-success">
                            <div class="dv-notice-icon">🎉</div>
                            <div class="dv-notice-content">
                                <strong>Congratulations!</strong> Your WooCommerce store is now connected to Dori service. 
                                You can now use the <code>[dori-chatbot]</code> shortcode on any page to display your Dori chat widget.
                            </div>
                        </div>
                        
                        <div class="dv-final-actions">
                            <h3>Next Steps:</h3>
                            <ul class="dv-checklist">
                                <li>Add <code>[dori-chatbot]</code> shortcode to your pages</li>
                                <li>Test the Dori chat widget on your website</li>
                                <li>Product crawling was automatically initiated</li>
                                <li>Monitor crawling progress in the Crawler Status below</li>
                            </ul>
                        </div>
                    </div>
                </div>
                <?php
            } else {
                ?>
                <div class="dv-step">
                    <div class="dv-step-header">
                        <span class="dv-step-number">1</span>
                        <h2>Connect Store to Dori</h2>
                    </div>
                    <div class="dv-step-content">
                        <p class="dv-description">
                            Enter your Integration ID from your Dori dashboard and connect your WooCommerce store to the Dori service.
                            You received this ID after purchasing Dori from <a href="https://dori.tech" target="_blank">dori.tech</a>.
                        </p>
                        
                        <?php if (!class_exists('WooCommerce')): ?>
                            <div class="dv-notice dv-notice-error">
                                <div class="dv-notice-icon">⚠</div>
                                <div class="dv-notice-content">
                                    <strong>WooCommerce Required:</strong> Please install and activate WooCommerce to connect your store to Dori service.
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="dv-status dv-status-success">
                                <span class="dv-status-icon">✓</span>
                                <span class="dv-status-text">WooCommerce Version <?php echo esc_html(WC()->version); ?> is installed and active</span>
                            </div>
                            
                            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="dv-integration-form" id="connect-store-form">
                                <input type="hidden" name="action" value="dori_connect_store">
                                <?php wp_nonce_field('dori_connect_store', 'dori_connect_store_nonce'); ?>
                                
                                <div class="dv-input-group">
                                    <label class="dv-label">Integration ID</label>
                                    <input 
                                        type="text" 
                                        name="dori-chatbot-integrate" 
                                        value="<?php echo esc_attr(get_option('dori-chatbot-integrate')); ?>" 
                                        class="dv-input" 
                                        placeholder="Enter your Integration ID (format: client_id,client_secret)"
                                        required
                                    />
                                    <div class="dv-help-text">
                                        The Integration ID should be in the format: <code>your_client_id,your_client_secret</code>
                                    </div>
                                </div>
                                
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
                                    This will save your Integration ID, securely generate API keys, and establish the connection with your Dori service.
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
                                                <div class="dv-step-item active" id="step-1">📝 Saving Integration ID...</div>
                                                <div class="dv-step-item" id="step-2">🔑 Generating API keys...</div>
                                                <div class="dv-step-item" id="step-3">🔒 Securing connection...</div>
                                                <div class="dv-step-item" id="step-4">🚀 Finalizing setup...</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                <?php
            }
            ?>
            
            <?php 
            if (class_exists('Dori_Chatbot_Product_Crawler')) {
                Dori_Chatbot_Product_Crawler::render_crawler_section();
            }
            ?>
        </div>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        $('#connect-store-form').on('submit', function(e) {
            var $form = $(this);
            var $btn = $('#connect-store-btn');
            var $btnText = $btn.find('.dv-btn-text');
            var $btnLoading = $btn.find('.dv-btn-loading');
            var $loadingMessage = $('#loading-message');
            var $integrationInput = $form.find('input[name="dori-chatbot-integrate"]');
            
            if (!$integrationInput.val().trim()) {
                alert('Please enter your Integration ID before connecting.');
                e.preventDefault();
                return false;
            }
            
            if (!confirm('This will connect your store to Dori service. The process may take up to 10 seconds. Continue?')) {
                e.preventDefault();
                return false;
            }
            
            $btn.prop('disabled', true).addClass('dv-btn-loading-state');
            $btnText.hide();
            $btnLoading.show();
            $loadingMessage.fadeIn(300);
            
            setTimeout(function() {
                $('#step-1').removeClass('active');
                $('#step-2').addClass('active');
            }, 2000);
            
            setTimeout(function() {
                $('#step-2').removeClass('active');
                $('#step-3').addClass('active');
            }, 5000);
            
            setTimeout(function() {
                $('#step-3').removeClass('active');
                $('#step-4').addClass('active');
            }, 8000);
            
            return true;
        });
    });
    </script>
    <?php
}