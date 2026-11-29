<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class Dori_Chatbot_WooCommerce_Session {

    public static function init() {
        add_action('wp_ajax_dori_store_thread_session', array(__CLASS__, 'store_thread_session'));
        add_action('wp_ajax_nopriv_dori_store_thread_session', array(__CLASS__, 'store_thread_session'));
    }

    public static function store_thread_session() {
        $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
        if (!wp_verify_nonce($nonce, 'dori_thread_session')) {
            wp_die('Security check failed', 'Error', array('response' => 403));
        }

        $thread_id = isset($_POST['thread_id']) ? sanitize_text_field(wp_unslash($_POST['thread_id'])) : '';
        $session_key = isset($_POST['session_key']) ? sanitize_text_field(wp_unslash($_POST['session_key'])) : '';

        $wc_exists = function_exists('WC');
        $wc_session_available = $wc_exists && WC()->session;

        if ($thread_id && $wc_exists && $wc_session_available) {
            WC()->session->set('dori_thread_id', $thread_id);

            if ($session_key) {
                WC()->session->set('dori_session_key', $session_key);
            }

            if (is_user_logged_in()) {
                $user_id = get_current_user_id();
                update_user_meta($user_id, 'dori_current_thread_id', $thread_id);
                if ($session_key) {
                    update_user_meta($user_id, 'dori_session_key', $session_key);
                }
            }

            wp_send_json_success('Thread ID and session key stored successfully');
        } else {
            $error_details = array();
            if (!$thread_id) $error_details[] = 'thread_id is empty';
            if (!$wc_exists) $error_details[] = 'WC() function not available';
            if (!$wc_session_available) $error_details[] = 'WC()->session is NULL';

            $error_msg = 'Failed to store thread ID: ' . implode(', ', $error_details);

            wp_send_json_error($error_msg);
        }
    }
}
