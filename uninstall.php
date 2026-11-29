<?php
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

/**
 * All uninstall work runs inside this function so its variables stay local
 * instead of polluting the global scope.
 *
 * The direct database queries below remove the plugin's own leftover rows
 * (options, user meta, transients, WooCommerce sessions and API keys) during a
 * one-time uninstall. There is no WordPress API that deletes rows by a LIKE
 * pattern, and object caching is irrelevant while the plugin is being removed.
 */
function dori_chatbot_run_uninstall() {
    global $wpdb;

    delete_option('dori-chatbot-sharing-id');
    delete_option('dori-chatbot-integrate');
    delete_option('dori-chatbot-client-id');
    delete_option('dori-chatbot-client-secret');
    delete_option('dori-chatbot-version');
    delete_option('dori-chatbot-banner');

    delete_option('dori_chatbot_auto_update');
    delete_option('dori_chatbot_last_update');
    delete_option('dori_chatbot_update_error');
    delete_option('dori_chatbot_last_update_check');

    if (function_exists('as_unschedule_all_actions')) {
        as_unschedule_all_actions('dori_chatbot_send_order_data', array(), 'dori-chatbot');
        as_unschedule_all_actions('dori_chatbot_send_cart_data', array(), 'dori-chatbot');
    }

    wp_clear_scheduled_hook('dori_chatbot_send_order_data');
    wp_clear_scheduled_hook('dori_chatbot_send_cart_data');

    $upload_dir = wp_upload_dir();
    $plugin_assets_dir = $upload_dir['basedir'] . '/dori-chatbot-assets/';

    require_once ABSPATH . 'wp-admin/includes/file.php';
    $creds = request_filesystem_credentials(site_url() . '/wp-admin/', '', false, false, array());

    if (WP_Filesystem($creds)) {
        global $wp_filesystem;

        if ($wp_filesystem->is_dir($plugin_assets_dir)) {
            $files = $wp_filesystem->dirlist($plugin_assets_dir);
            if (is_array($files)) {
                foreach ($files as $file) {
                    $wp_filesystem->delete($plugin_assets_dir . $file['name'], false, 'f');
                }
            }

            $wp_filesystem->rmdir($plugin_assets_dir, false);
        }
    }

    delete_transient('dori_chatbot_cache');

    // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- One-time uninstall cleanup; deletes the plugin's own rows by LIKE pattern, no caching applies, table names come only from $wpdb.
    $transients = $wpdb->get_results("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE '_transient_dori%' OR option_name LIKE '_transient_timeout_dori%'");
    foreach ($transients as $transient) {
        $name = str_replace(array('_transient_', '_transient_timeout_'), '', $transient->option_name);
        delete_transient($name);
    }

    $wpdb->query("DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE 'dori_chatbot_%'");

    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE 'dori_chatbot_%'");

    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE 'dori-chatbot-%'");

    delete_post_meta_by_key('_dori_thread_id');

    if (function_exists('WC')) {
        $session_table = $wpdb->prefix . 'woocommerce_sessions';
        $sessions = $wpdb->get_results("SELECT session_key FROM {$session_table} WHERE session_value LIKE '%dori%'");
        foreach ($sessions as $session) {
            $wpdb->delete($session_table, array('session_key' => $session->session_key), array('%s'));
        }

        $api_keys = $wpdb->get_results("SELECT key_id FROM {$wpdb->prefix}woocommerce_api_keys WHERE description LIKE '%Dori Chatbot%' OR description LIKE '%Mori Chatbot%'");
        foreach ($api_keys as $key) {
            $wpdb->delete($wpdb->prefix . 'woocommerce_api_keys', array('key_id' => $key->key_id), array('%d'));
        }
    }
    // phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
}

dori_chatbot_run_uninstall();
