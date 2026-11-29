<?php
if (!defined('ABSPATH'))
    exit;

class Dori_Chatbot_Logger
{
    private static $instance = null;
    private $log_file = null;
    private $is_enabled = null;
    private static $reported = 0;
    private static $sending = false;

    public static function get_instance()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        $this->log_file = WP_CONTENT_DIR . '/dori-chatbot-execution.log';
    }

    private function is_enabled()
    {
        return $this->is_enabled = Dori_Chatbot_API_Constants::get_show_debug_log();
    }

    public static function debug($message)
    {
        $instance = self::get_instance();

        if (!$instance->is_enabled()) {
            return;
        }

        $context = self::get_calling_context();

        $log_entry = 'MORI PLUGIN: ' . $context . $message;

        error_log($log_entry); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Plugin error/debug logging.

        $timestamp = current_time('mysql');
        $file_entry = "[$timestamp] $log_entry\n";
        file_put_contents($instance->log_file, $file_entry, FILE_APPEND);
    }

    public static function error($message, $context = array())
    {
        error_log('MORI PLUGIN ERROR: ' . self::get_calling_context() . $message . self::format_context($context)); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Plugin error/debug logging.
        self::report('error', $message, $context);
    }

    private static function format_context($context)
    {
        return empty($context) ? '' : ' ' . wp_json_encode($context);
    }

    private static function report($level, $message, $context)
    {
        if (self::$sending || self::$reported >= 5) {
            return;
        }
        self::$sending = true;
        try {
            $key = 'dori_chatbot_log_sent_' . gmdate('YmdH');
            $count = (int) get_transient($key);
            if ($count < 60) {
                self::$reported++;
                set_transient($key, $count + 1, HOUR_IN_SECONDS);
                Dori_Chatbot_Telemetry::send_log($level, $message, $context);
            }
        } catch (Throwable $t) {
            error_log('MORI PLUGIN ERROR: [Logger::report]: telemetry send failed: ' . $t->getMessage()); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Plugin error/debug logging.
        } finally {
            self::$sending = false;
        }
    }

    private static function get_calling_context()
    {
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- Reads the call stack only to label log lines with the calling method.

        if (isset($trace[2])) {
            $caller = $trace[2];

            if (isset($caller['class']) && isset($caller['function'])) {
                $class = str_replace('Dori_Chatbot_', '', $caller['class']);
                $method = $caller['function'];
                $type = isset($caller['type']) ? $caller['type'] : '::';

                return '[' . $class . $type . $method . ']: ';
            } elseif (isset($caller['function'])) {
                return '[' . $caller['function'] . ']: ';
            }
        }

        return '';
    }
}
