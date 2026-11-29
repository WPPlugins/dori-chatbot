<?php
if (!defined('ABSPATH'))
    exit;

if (!defined('ADMIN_UI_URL')) {
    define('ADMIN_UI_URL', 'https://mori-js.s3.ir-thr-at1.arvanstorage.ir/admin-ui');
}
if (!defined('WIDGET_URL')) {
    define('WIDGET_URL', 'https://mori-js.s3.ir-thr-at1.arvanstorage.ir/widget.js');
}
if (!defined('BACKEND_URL')) {
    define('BACKEND_URL', 'https://api.mori.ir');
}
if (!defined('CRAWLER_URL')) {
    define('CRAWLER_URL', 'https://gollum.mori.ir');
}
if (!defined('MORI_STYLE_API_URL')) {
    define('MORI_STYLE_API_URL', 'https://mori.style');
}
if (!defined('SHOW_WORDPRESS_DEBUG_LOG')) {
    define('SHOW_WORDPRESS_DEBUG_LOG', false);
}


class Dori_Chatbot_API_Constants
{

    const ENDPOINT_ADD_SELLER_ACCOUNT = "/add-woocommerce-seller-account";
    const ENDPOINT_CRAWL_PROGRESS = "/crawl-progress";
    const ENDPOINT_EXTRACT_BOT_DATA = "/woocommerce-seller/extract-bot-data";

    const ENDPOINT_CREATE_BOT = "/seller/bot";
    const ENDPOINT_HEALTH_CHECK = "/seller/health-check";

    const ENDPOINT_WOOCOMMERCE_LOOKUP_USER = "/woocommerce/lookup-user";
    const ENDPOINT_WOOCOMMERCE_INTEGRATE = "/woocommerce/integrate";

    const ENDPOINT_TELEMETRY = "/wordpress/telemetry";

    public static function get_server_base_url()
    {
        if (defined('BACKEND_URL') && !empty(BACKEND_URL)) {
            return BACKEND_URL;
        }

        return 'https://api.mori.ir';
    }

    public static function get_crawler_base_url()
    {
        return defined('CRAWLER_URL') ? CRAWLER_URL : 'https://gollum.mori.ir';
    }

    public static function get_admin_ui_url()
    {
        return defined('ADMIN_UI_URL') ? ADMIN_UI_URL : 'https://mori-js.s3.ir-thr-at1.arvanstorage.ir/admin-ui';
    }

    public static function get_widget_url()
    {
        return defined('WIDGET_URL') ? WIDGET_URL : 'https://mori-js.s3.ir-thr-at1.arvanstorage.ir/widget.js';
    }

    public static function get_show_debug_log()
    {
        return defined('SHOW_WORDPRESS_DEBUG_LOG') ? SHOW_WORDPRESS_DEBUG_LOG : false;
    }

    public static function get_mori_style_base_url()
    {
        return defined('MORI_STYLE_API_URL') ? MORI_STYLE_API_URL : 'https://mori.style';
    }
}
