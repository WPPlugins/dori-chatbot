<?php
if (!defined('ABSPATH'))
    exit;

class Dori_Chatbot_WooCommerce_Integration
{
    public static function init()
    {
        Dori_Chatbot_WooCommerce_Session::init();
        add_action('woocommerce_after_add_to_cart_form', array(__CLASS__, 'render_pdp_embedded_widget'), 25);
        add_action('woocommerce_before_shop_loop', array(__CLASS__, 'render_banner'), 5);
    }

    public static function render_banner()
    {
        $banner = get_option(Dori_Chatbot_Public_API::BANNER_OPTION, array());

        if (empty($banner['enabled']) || empty($banner['image_url']) || empty($banner['link'])) {
            return;
        }

        printf(
            '<a class="mori-banner" href="%1$s" rel="nofollow sponsored" style="display:block;width:100%%;margin:0 0 20px"><img src="%2$s" alt="%3$s" loading="lazy" style="display:block;width:100%%;height:auto" /></a>',
            esc_url($banner['link']),
            esc_url($banner['image_url']),
            esc_attr(isset($banner['alt']) ? $banner['alt'] : '')
        );
    }

    public static function render_pdp_embedded_widget()
    {
        echo '<div id="mori-pdp-embedded-widget-container" style="margin-top: 20px;"></div>';
    }

    public static function is_store_fully_connected()
    {
        $credentials = Dori_Chatbot_Cache_Manager::get_api_credentials();
        $client_id = $credentials['client_id'];
        $client_secret = $credentials['client_secret'];
        $sharing_id = Dori_Chatbot_Cache_Manager::get_sharing_id();

        if (empty($client_id)) {
            return false;
        }

        if (empty($client_secret)) {
            return false;
        }

        if (empty($sharing_id)) {
            return false;
        }

        if (is_admin()) {
            $consumer_key = get_option('dori-chatbot-wc-consumer-key');
            $consumer_secret = get_option('dori-chatbot-wc-consumer-secret');
            $wc_keys_valid = !empty($consumer_key) && !empty($consumer_secret);
        } else {
            $wc_keys_valid = Dori_Chatbot_WooCommerce_API_Keys::get_and_test_keys();
        }

        if ($wc_keys_valid === false) {
            return false;
        }

        return true;
    }

    public static function verify_store_connection_fresh($skip_api_test = true)
    {
        $client_id = get_option('dori-chatbot-client-id', '');
        $client_secret = get_option('dori-chatbot-client-secret', '');
        $sharing_id = get_option('dori-chatbot-sharing-id', '');

        if (empty($client_id)) {
            return false;
        }

        if (empty($client_secret)) {
            return false;
        }

        if (empty($sharing_id)) {
            return false;
        }

        $wc_keys_valid = Dori_Chatbot_WooCommerce_API_Keys::get_and_test_keys(true, $skip_api_test);

        if ($wc_keys_valid === false) {
            return false;
        }

        return true;
    }
}
