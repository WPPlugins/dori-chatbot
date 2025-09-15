<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// ✅ 1. Delete all plugin options from the database
delete_option('dori-chatbot-sharing-id');  // Remove stored chatbot sharing ID
delete_option('dori-chatbot-version');     // Remove version tracking
delete_option('dori-chatbot-other-setting'); // Add any other settings you may have used

// ✅ 2. Remove custom database tables (if your plugin created any)
global $wpdb;
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}dori_chatbot_logs");
$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}dori_chatbot_settings");

// ✅ 3. Delete uploaded assets (if your plugin stores any files)
$upload_dir = wp_upload_dir();
$plugin_assets_dir = $upload_dir['basedir'] . '/dori-chatbot-assets/';

if (is_dir($plugin_assets_dir)) {
    array_map('unlink', glob("$plugin_assets_dir/*")); // Delete all files inside the directory
    rmdir($plugin_assets_dir); // Remove the directory itself
}

// ✅ 4. Remove transient data (if your plugin stores temporary data)
delete_transient('dori_chatbot_cache');

// ✅ 5. Clear scheduled cron jobs (if your plugin sets up any)
wp_clear_scheduled_hook('dori_chatbot_cron_event');

// ✅ 6. Remove user meta (if your plugin stores per-user settings)
$wpdb->query("DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE 'dori_chatbot_%'");

// ✅ 7. Remove any additional options stored in `wp_options` table (optional)
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE 'dori_chatbot_%'");

error_log("Dori Chatbot Plugin: All data and files have been deleted.");
?>
