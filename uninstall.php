<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// ✅ 1. Delete all plugin options from the database
delete_option('dori-chatbot-sharing-id');  // Remove stored chatbot sharing ID
delete_option('dori-chatbot-integrate');    // Remove integrate field
delete_option('dori-chatbot-client-id');   // Remove stored client ID
delete_option('dori-chatbot-client-secret'); // Remove stored client secret
delete_option('dori-chatbot-version');     // Remove version tracking
delete_option('dori-chatbot-other-setting'); // Add any other settings you may have used

// ✅ 2. Remove custom database tables (if your plugin created any)
global $wpdb;
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}dori_chatbot_logs");
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}dori_chatbot_settings");

// ✅ 3. Delete uploaded assets using WP_Filesystem
$upload_dir = wp_upload_dir();
$plugin_assets_dir = $upload_dir['basedir'] . '/dori-chatbot-assets/';

// Initialize the WordPress filesystem
require_once(ABSPATH . 'wp-admin/includes/file.php');
$creds = request_filesystem_credentials(site_url() . '/wp-admin/', '', false, false, array());

if (WP_Filesystem($creds)) {
    global $wp_filesystem;
    
    if ($wp_filesystem->is_dir($plugin_assets_dir)) {
        // Delete all files in the directory
        $files = $wp_filesystem->dirlist($plugin_assets_dir);
        if (is_array($files)) {
            foreach ($files as $file) {
                $wp_filesystem->delete($plugin_assets_dir . $file['name'], false, 'f');
            }
        }
        
        // Remove the directory itself
        $wp_filesystem->rmdir($plugin_assets_dir, false);
    }
}

// ✅ 4. Remove transient data (if your plugin stores temporary data)
delete_transient('dori_chatbot_cache');

// ✅ 5. Clear scheduled cron jobs (if your plugin sets up any)
wp_clear_scheduled_hook('dori_chatbot_cron_event');

// ✅ 6. Remove user meta (if your plugin stores per-user settings)
$wpdb->query("DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE 'dori_chatbot_%'");

// ✅ 7. Remove any additional options stored in `wp_options` table (optional)
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE 'dori_chatbot_%'");

error_log("Mori Chatbot Plugin: All data and files have been deleted.");
?>