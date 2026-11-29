<?php
if (!defined('ABSPATH'))
    exit;

class Dori_Chatbot_Plugins_API
{
    const NAMESPACE_V1 = 'wc-mori/v1';
    const ACTIONS = array('update', 'deactivate', 'activate', 'delete');

    public static function init()
    {
        add_action('rest_api_init', array(__CLASS__, 'register_routes'));
    }

    public static function register_routes()
    {
        $plugin = array(
            'required' => true,
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
        );
        register_rest_route(self::NAMESPACE_V1, '/plugins', array(
            array(
                'methods' => 'GET',
                'callback' => array(__CLASS__, 'get_status'),
                'permission_callback' => function () {
                    return current_user_can('activate_plugins');
                },
                'args' => array('plugin' => $plugin),
            ),
            array(
                'methods' => 'POST',
                'callback' => array(__CLASS__, 'change'),
                'permission_callback' => function (WP_REST_Request $request) {
                    $cap = array('update' => 'update_plugins', 'delete' => 'delete_plugins');
                    return current_user_can($cap[$request->get_param('action')] ?? 'activate_plugins');
                },
                'args' => array(
                    'plugin' => $plugin,
                    'action' => array('required' => true, 'type' => 'string', 'enum' => self::ACTIONS),
                    'version' => array('type' => 'string', 'sanitize_callback' => 'sanitize_text_field'),
                ),
            ),
        ));
    }

    private static function load()
    {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
        require_once ABSPATH . 'wp-admin/includes/update.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }

    private static function find($file)
    {
        $plugins = get_plugins();
        if (!isset($plugins[$file])) {
            return new WP_Error('mori_not_found', 'No such plugin on this site: ' . $file, array('status' => 404));
        }
        return $plugins[$file];
    }

    private static function offer($file)
    {
        $saved = get_site_transient('update_plugins');
        delete_site_transient('update_plugins');
        wp_update_plugins();
        $updates = get_site_transient('update_plugins');
        if (!isset($updates->response)) {
            set_site_transient('update_plugins', $saved);
            return new WP_Error('mori_update_unknown', 'WordPress could not reach the update servers to check for a newer version.', array('status' => 503));
        }
        return isset($updates->response[$file]->new_version) ? $updates->response[$file]->new_version : null;
    }

    private static function dependents($file)
    {
        if (!class_exists('WP_Plugin_Dependencies')) {
            return array();
        }
        WP_Plugin_Dependencies::initialize();
        return WP_Plugin_Dependencies::has_active_dependents($file) ? WP_Plugin_Dependencies::get_dependent_names($file) : array();
    }

    private static function why_not($file, $action)
    {
        if (is_multisite()) {
            return 'This is a multisite network; plugins are managed by the network admin.';
        }
        if ($file === plugin_basename(DORI_CHATBOT_PLUGIN_FILE)) {
            return 'Mori Chatbot updates itself with wc-mori/v1/plugin/update and is never switched off or deleted here.';
        }
        if (in_array($action, array('update', 'delete'), true) && !wp_is_file_mod_allowed('mori_plugins')) {
            return 'File changes are disabled on this site (DISALLOW_FILE_MODS).';
        }
        if (in_array($action, array('update', 'delete'), true) && get_filesystem_method() !== 'direct') {
            return 'WordPress needs FTP credentials to write files.';
        }
        if (in_array($action, array('deactivate', 'delete'), true)) {
            if ($file === 'woocommerce/woocommerce.php') {
                return 'WooCommerce is never switched off or deleted here.';
            }
            $dependents = self::dependents($file);
            if ($dependents) {
                return 'Active plugins need it: ' . implode(', ', $dependents) . '.';
            }
        }
        if ($action === 'delete' && is_plugin_active($file)) {
            return 'Only an inactive plugin can be deleted; switch it off first.';
        }
        if ($action === 'deactivate' && !is_plugin_active($file)) {
            return 'It is already inactive.';
        }
        if ($action === 'activate' && is_plugin_active($file)) {
            return 'It is already active.';
        }
        return null;
    }

    private static function status($file, $data)
    {
        return array(
            'plugin' => $file,
            'name' => $data['Name'],
            'version' => $data['Version'],
            'active' => is_plugin_active($file),
            'requires_wp' => $data['RequiresWP'] ?? '',
            'requires_php' => $data['RequiresPHP'] ?? '',
            'uninstall' => is_uninstallable_plugin($file),
        );
    }

    public static function get_status(WP_REST_Request $request)
    {
        self::load();
        $file = $request->get_param('plugin');
        $data = self::find($file);
        if (is_wp_error($data)) {
            return $data;
        }
        $why = array();
        foreach (self::ACTIONS as $action) {
            $why[$action] = self::why_not($file, $action);
        }
        $offer = self::offer($file);
        return array_merge(self::status($file, $data), array(
            'offer' => is_wp_error($offer) ? null : $offer,
            'offer_error' => is_wp_error($offer) ? $offer->get_error_message() : null,
            'why_not' => $why,
            'dependents' => self::dependents($file),
        ));
    }

    public static function change(WP_REST_Request $request)
    {
        self::load();
        $file = $request->get_param('plugin');
        $action = $request->get_param('action');
        $data = self::find($file);
        if (is_wp_error($data)) {
            return $data;
        }
        $why = self::why_not($file, $action);
        if ($why !== null) {
            return new WP_Error('mori_cannot_change', $why, array('status' => 409));
        }
        $before = self::status($file, $data);
        if ($action === 'update') {
            $result = self::update($file, $before, $request->has_param('version') ? (string) $request->get_param('version') : null);
        } elseif ($action === 'deactivate') {
            $result = self::deactivate($file);
        } elseif ($action === 'activate') {
            $result = self::activate($file);
        } else {
            $result = self::delete($file);
        }
        if (is_wp_error($result)) {
            return $result;
        }
        wp_clean_plugins_cache(false);
        $after = self::find($file);
        error_log('Mori plugins ' . $action . ' ' . $file . ' ' . $before['version'] . ($before['active'] ? ' active' : ' inactive')); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Plugin error/debug logging.
        return array(
            'action' => $action,
            'before' => $before,
            'after' => is_wp_error($after) ? null : self::status($file, $after),
            'messages' => $result,
        );
    }

    private static function update($file, $before, $want)
    {
        $offer = self::offer($file);
        if (is_wp_error($offer)) {
            return $offer;
        }
        if ($want === '') {
            return new WP_Error('mori_bad_request', 'version is empty; send the approved version or leave it out.', array('status' => 400));
        }
        if ($offer === null || !version_compare($offer, $before['version'], '>')) {
            return new WP_Error('mori_no_update', 'WordPress offers no newer version of this plugin on this site.', array('status' => 409));
        }
        if ($want !== null && $want !== $offer) {
            return new WP_Error('mori_offer_changed', 'WordPress now offers ' . $offer . ', not the approved ' . $want . '; nothing was changed.', array('status' => 409));
        }
        require_once ABSPATH . 'wp-admin/includes/misc.php';
        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        ignore_user_abort(true);
        if (function_exists('set_time_limit')) {
            set_time_limit(300); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Raises the time limit for a single plugin update; best-effort.
        }
        if ($before['active']) {
            register_shutdown_function(function () use ($file) {
                if (!is_plugin_active($file) && file_exists(WP_PLUGIN_DIR . '/' . $file)) {
                    activate_plugin($file);
                }
            });
        }
        $skin = new Automatic_Upgrader_Skin();
        $upgrader = new Plugin_Upgrader($skin);
        $result = $upgrader->bulk_upgrade(array($file));
        $messages = array_map(function ($m) { return html_entity_decode(wp_strip_all_tags($m)); }, (array) $skin->get_upgrade_messages());
        $item = is_array($result) ? ($result[$file] ?? null) : null;
        if ($before['active'] && !is_plugin_active($file)) {
            $activated = self::activate($file);
            if (is_wp_error($activated)) {
                $messages[] = 'The updated plugin is now inactive: ' . $activated->get_error_message();
            }
        }
        if (!$item || is_wp_error($item)) {
            if (is_wp_error($item)) {
                $messages[] = $item->get_error_message();
            }
            return new WP_Error('mori_update_failed', 'Plugin update failed: ' . implode(' | ', $messages), array('status' => 500));
        }
        return $messages;
    }

    private static function deactivate($file)
    {
        deactivate_plugins($file);
        return is_plugin_active($file)
            ? new WP_Error('mori_deactivate_failed', 'The plugin is still active.', array('status' => 500))
            : array();
    }

    private static function activate($file)
    {
        try {
            $done = activate_plugin($file);
        } catch (Throwable $error) {
            return new WP_Error('mori_activate_failed', 'The plugin crashed while switching on, so it stays off: ' . $error->getMessage(), array('status' => 500));
        }
        return is_wp_error($done) ? $done : array();
    }

    private static function delete($file)
    {
        $uninstall = is_uninstallable_plugin($file);
        $done = delete_plugins(array($file));
        if (is_wp_error($done)) {
            return $done;
        }
        if (!$done) {
            return new WP_Error('mori_delete_failed', 'WordPress could not delete the plugin files.', array('status' => 500));
        }
        return $uninstall ? array('The plugin\'s own uninstall code ran: its settings and data may be erased.') : array();
    }
}
