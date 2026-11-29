<?php
if (!defined('ABSPATH'))
    exit;

class Dori_Chatbot_Plugin_Update_API
{
    const NAMESPACE_V1 = 'wc-mori/v1';

    public static function init()
    {
        add_action('rest_api_init', array(__CLASS__, 'register_routes'));
    }

    public static function register_routes()
    {
        register_rest_route(self::NAMESPACE_V1, '/plugin', array(
            'methods' => 'GET',
            'callback' => array(__CLASS__, 'get_status'),
            'permission_callback' => function () {
                return current_user_can('manage_woocommerce');
            },
        ));
        register_rest_route(self::NAMESPACE_V1, '/plugin/update', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'update'),
            'permission_callback' => function () {
                return current_user_can('update_plugins')
                    || (!wp_is_file_mod_allowed('mori_plugin_update') && current_user_can('manage_options'));
            },
        ));
    }

    private static function latest()
    {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        require_once ABSPATH . 'wp-admin/includes/update.php';
        wp_update_plugins();
        $updates = get_site_transient('update_plugins');
        $basename = plugin_basename(DORI_CHATBOT_PLUGIN_FILE);
        if (isset($updates->response[$basename]->new_version)) {
            return $updates->response[$basename]->new_version;
        }
        if (isset($updates->no_update[$basename]->new_version)) {
            return $updates->no_update[$basename]->new_version;
        }
        return null;
    }

    private static function unknown()
    {
        return new WP_Error('mori_update_unknown', 'WordPress could not reach WordPress.org to check for a newer version.', array('status' => 503));
    }

    private static function why_not()
    {
        if (!wp_is_file_mod_allowed('mori_plugin_update')) {
            return 'File changes are disabled on this site (DISALLOW_FILE_MODS).';
        }
        if (!current_user_can('update_plugins')) {
            return 'This user cannot update plugins.';
        }
        require_once ABSPATH . 'wp-admin/includes/file.php';
        if (get_filesystem_method() !== 'direct') {
            return 'WordPress needs FTP credentials to write files.';
        }
        return null;
    }

    public static function get_status()
    {
        $latest = self::latest();
        if ($latest === null) {
            return self::unknown();
        }
        $why = self::why_not();
        $auto = (array) get_site_option('auto_update_plugins', array());
        return array(
            'version' => DORI_CHATBOT_VERSION,
            'latest' => $latest,
            'update' => version_compare($latest, DORI_CHATBOT_VERSION, '>'),
            'can_update' => $why === null,
            'why' => $why,
            'auto_update' => in_array(plugin_basename(DORI_CHATBOT_PLUGIN_FILE), $auto, true),
        );
    }

    public static function update()
    {
        $why = self::why_not();
        if ($why !== null) {
            return new WP_Error('mori_cannot_update', $why, array('status' => 409));
        }
        $latest = self::latest();
        if ($latest === null) {
            return self::unknown();
        }
        if (!version_compare($latest, DORI_CHATBOT_VERSION, '>')) {
            return array('updated' => false, 'version' => DORI_CHATBOT_VERSION);
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/misc.php';
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

        $basename = plugin_basename(DORI_CHATBOT_PLUGIN_FILE);
        ignore_user_abort(true);
        if (function_exists('set_time_limit')) {
            set_time_limit(300); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Raises the time limit for a single plugin self-update; best-effort.
        }
        register_shutdown_function(function () use ($basename) {
            if (!is_plugin_active($basename) && file_exists(WP_PLUGIN_DIR . '/' . $basename)) {
                activate_plugin($basename);
            }
        });
        $skin = new Automatic_Upgrader_Skin();
        $upgrader = new Plugin_Upgrader($skin);
        $result = $upgrader->bulk_upgrade(array($basename));

        $messages = array_map(function ($m) { return html_entity_decode(wp_strip_all_tags($m)); }, (array) $skin->get_upgrade_messages());
        $item = is_array($result) ? ($result[$basename] ?? null) : null;
        if (is_wp_error($item)) {
            $messages[] = $item->get_error_message();
        }

        if (!is_plugin_active($basename)) {
            $activated = activate_plugin($basename);
            if (is_wp_error($activated)) {
                $messages[] = $activated->get_error_message();
            }
        }

        $data = get_plugin_data(DORI_CHATBOT_PLUGIN_FILE, false, false);
        $to = $data['Version'];
        $active = is_plugin_active($basename);
        error_log('Mori plugin update ' . DORI_CHATBOT_VERSION . ' -> ' . $to); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Plugin error/debug logging.

        if (!$item || is_wp_error($item) || $to === DORI_CHATBOT_VERSION) {
            return new WP_Error('mori_update_failed', 'Plugin update failed: ' . implode(' | ', $messages), array('status' => 500, 'active' => $active));
        }

        return array(
            'updated' => true,
            'from' => DORI_CHATBOT_VERSION,
            'to' => $to,
            'active' => $active,
            'messages' => $messages,
        );
    }
}
