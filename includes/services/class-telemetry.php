<?php
if (!defined('ABSPATH'))
    exit;

class Dori_Chatbot_Telemetry
{
    public static function init()
    {
        add_filter('cron_schedules', array(__CLASS__, 'add_cron_interval'));
        add_action('dori_chatbot_health_snapshot', array(__CLASS__, 'send_health'));

        if (!wp_next_scheduled('dori_chatbot_health_snapshot')) {
            wp_schedule_event(time(), 'dori_three_hours', 'dori_chatbot_health_snapshot');
        }

        register_shutdown_function(array(__CLASS__, 'catch_fatal'));
    }

    public static function add_cron_interval($schedules)
    {
        $schedules['dori_three_hours'] = array(
            'interval' => 3 * HOUR_IN_SECONDS,
            'display' => 'Every 3 hours',
        );
        return $schedules;
    }

    public static function send_health()
    {
        if (get_transient('dori_chatbot_health_sent')) {
            return;
        }
        set_transient('dori_chatbot_health_sent', 1, HOUR_IN_SECONDS);

        self::send('health', self::build_health_data());
    }

    private static function build_health_data()
    {
        $wc_active = function_exists('WC');
        $sharing_id = get_option('dori-chatbot-sharing-id', '');

        return array(
            'php_version' => PHP_VERSION,
            'wp_version' => isset($GLOBALS['wp_version']) ? $GLOBALS['wp_version'] : null,
            'wc_version' => $wc_active ? WC()->version : null,
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time'),
            'active_plugins_count' => count((array) get_option('active_plugins', array())),
            'cache_plugins' => self::detect_cache_plugins(),
            'theme' => wp_get_theme()->get('Name'),
            'locale' => get_locale(),
            'multisite' => is_multisite(),
            'wp_cron_disabled' => defined('DISABLE_WP_CRON') && DISABLE_WP_CRON,
            'product_count' => $wc_active ? Dori_Chatbot_Cache_Manager::get_product_count() : null,
            'widget_configured' => !empty($sharing_id),
        );
    }

    private static function detect_cache_plugins()
    {
        $found = array();
        if (function_exists('update_rocket_option')) {
            $found[] = 'wp-rocket';
        }
        if (function_exists('litespeed_conf')) {
            $found[] = 'litespeed-cache';
        }
        if (class_exists('autoptimizeMain')) {
            $found[] = 'autoptimize';
        }
        if (function_exists('w3tc_get_config')) {
            $found[] = 'w3-total-cache';
        }
        if (function_exists('wp_cache_clear_cache')) {
            $found[] = 'wp-super-cache';
        }
        if (class_exists('WP_Optimize')) {
            $found[] = 'wp-optimize';
        }
        return $found;
    }

    public static function catch_fatal()
    {
        try {
            $e = error_get_last();
            if (!$e) {
                return;
            }

            $fatal_types = array(E_ERROR, E_PARSE, E_COMPILE_ERROR, E_CORE_ERROR);
            if (!in_array($e['type'], $fatal_types, true)) {
                return;
            }

            $plugin_dir = dirname(DORI_CHATBOT_PLUGIN_FILE);
            if (strpos($e['file'], $plugin_dir) === false) {
                return;
            }

            if (get_transient('dori_chatbot_fatal_sent')) {
                return;
            }
            set_transient('dori_chatbot_fatal_sent', 1, HOUR_IN_SECONDS);

            self::send('fatal', array(
                'message' => substr($e['message'], 0, 1000),
                'file' => ltrim(str_replace($plugin_dir, '', $e['file']), '/'),
                'line' => $e['line'],
                'error_type' => $e['type'],
                'php_version' => PHP_VERSION,
                'wp_version' => isset($GLOBALS['wp_version']) ? $GLOBALS['wp_version'] : null,
            ));
        } catch (Throwable $t) {
            error_log('MORI PLUGIN ERROR: [Telemetry::catch_fatal]: ' . $t->getMessage()); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Plugin error/debug logging.
        }
    }

    public static function send_log($level, $message, $context)
    {
        $api_url = Dori_Chatbot_API_Constants::get_server_base_url() . Dori_Chatbot_API_Constants::ENDPOINT_TELEMETRY;
        Dori_Chatbot_API_Client::call_api_async($api_url, array(
            'type' => 'log',
            'level' => $level,
            'message' => substr((string) $message, 0, 1000),
            'seller_id' => get_option('dori-chatbot-temp-user-id', ''),
            'sharing_id' => Dori_Chatbot_Cache_Manager::get_sharing_id(),
            'site_url' => home_url(),
            'plugin_version' => DORI_CHATBOT_VERSION,
            'context' => (object) $context,
        ));
    }

    private static function send($type, $data)
    {
        $api_url = Dori_Chatbot_API_Constants::get_server_base_url() . Dori_Chatbot_API_Constants::ENDPOINT_TELEMETRY;
        $payload = array(
            'type' => $type,
            'sharing_id' => get_option('dori-chatbot-sharing-id', ''),
            'site_url' => home_url(),
            'plugin_version' => DORI_CHATBOT_VERSION,
            'data' => $data,
        );

        Dori_Chatbot_API_Client::call_api_async($api_url, $payload);
    }
}
