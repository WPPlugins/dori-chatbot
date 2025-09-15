<?php
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

/*
Plugin Name: Dori Chatbot
Description: Dori Chat Bot allows users to integrate a chatbot by simply adding a shortcode to any page.
Version: 1.1.9
Author: Dori Tech
Author URI:  https://dori.tech/
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
*/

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
        'Dori Chatbot Settings',    // Page title
        'Dori Chatbot',             // Menu title
        'manage_options',
        'dori-chatbot-settings',    // Menu slug
        'dori_chatbot_settings_page' // Function to display the settings page
    );

    // Register settings
    add_action('admin_init', 'dori_chatbot_register_settings');
}

function dori_chatbot_register_settings() {
    // Register a new setting for storing the user's input with sanitization
    register_setting('dori-chatbot-settings-group', 'dori-chatbot-sharing-id', array(
        'sanitize_callback' => 'dori_chatbot_sanitize_sharing_id',
    ));
}

function dori_chatbot_sanitize_sharing_id($input) {
    // Sanitize the sharing ID
    return sanitize_text_field($input);
}

function dori_chatbot_settings_page() {
    ?>
    <div class="wrap">
        <h1>Dori Chatbot Plugin Settings</h1>
        <form method="post" action="options.php">
            <?php
            settings_fields('dori-chatbot-settings-group');
            do_settings_sections('dori-chatbot-settings-group');
            ?>
            <table class="form-table">
                <tr valign="top">
                    <th scope="row">Enter Your Sharing ID</th>
                    <td>
                        <input type="text" name="dori-chatbot-sharing-id" value="<?php echo esc_attr(get_option('dori-chatbot-sharing-id')); ?>" />
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}