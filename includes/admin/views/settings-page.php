<?php
if ( ! defined( 'ABSPATH' ) ) exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial included from Dori_Chatbot_Admin_Settings::render_settings_page(); these variables are method-scoped, not global.

if ( ! function_exists( 'get_plugin_data' ) ) {
    require_once( ABSPATH . 'wp-admin/includes/plugin.php' );
}
$plugin_data = get_plugin_data( DORI_CHATBOT_PLUGIN_FILE );

$is_connected = false;
$woocommerce_version = null;

try {
    if (class_exists('WooCommerce')) {
        $woocommerce_version = WC()->version;
        
        if (class_exists('Dori_Chatbot_WooCommerce_Integration')) {
            $is_connected = Dori_Chatbot_WooCommerce_Integration::is_store_fully_connected();
        }
    }
} catch (Exception $e) {
    if (function_exists('error_log')) {
        error_log('Mori Chatbot - Error checking WooCommerce status: ' . $e->getMessage()); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Plugin error/debug logging.
    }
}

$woocommerce_plugin_file = 'woocommerce/woocommerce.php';
if ($woocommerce_version === null && array_key_exists($woocommerce_plugin_file, get_plugins()) && current_user_can('activate_plugins')) {
    $woocommerce_action_url = wp_nonce_url(
        admin_url('plugins.php?action=activate&plugin=' . urlencode($woocommerce_plugin_file)),
        'activate-plugin_' . $woocommerce_plugin_file
    );
} else {
    $woocommerce_action_url = admin_url('plugin-install.php?s=woocommerce&tab=search&type=term');
}

$wordpress_data = array(
    'ajaxurl' => admin_url('admin-ajax.php'),
    'woocommerceActionUrl' => $woocommerce_action_url,
    'addProductUrl' => admin_url('post-new.php?post_type=product'),
    'nonce' => wp_create_nonce('wp_rest'),
    'siteUrl' => defined('MORI_DEV_SITE_URL') ? MORI_DEV_SITE_URL : get_site_url(),
    'siteName' => get_bloginfo('name'),
    'onboardingCompleted' => get_option('dori-chatbot-onboarding-completed', false),
    'isConnected' => $is_connected,
    'woocommerceVersion' => $woocommerce_version,
    'wpVersion' => get_bloginfo('version'),
    'pluginVersion' => $plugin_data['Version'],
    'assetsUrl' => plugin_dir_url(DORI_CHATBOT_PLUGIN_FILE) . 'assets/',
    'currentUser' => array(
        'id' => get_current_user_id(),
        'canManageOptions' => current_user_can('manage_options'),
    ),
);

$wordpress_data['settings'] = array(
    'integrationId' => get_option('dori-chatbot-integrate', ''),
    'sharingId' => get_option('dori-chatbot-sharing-id', ''),
    'clientId' => get_option('dori-chatbot-client-id', ''),
);
?>
    <script>
        window.moriAdminUIData = <?php echo wp_json_encode($wordpress_data); ?>;
        if (window.location && window.location.origin && !<?php echo defined('MORI_DEV_SITE_URL') ? 'true' : 'false'; ?>) {
            window.moriAdminUIData.siteUrl = window.location.origin;
        }
    </script>

<div class="wrap dv-admin-wrap">
    <div id="mori-admin-ui-root"></div>
</div>

<?php
$admin_ui_url = Dori_Chatbot_API_Constants::get_admin_ui_url();
$is_local_dev = (strpos($admin_ui_url, '127.0.0.1') !== false || strpos($admin_ui_url, 'localhost') !== false);

if ($is_local_dev) {
    $admin_ui_url = str_replace('127.0.0.1', 'localhost', $admin_ui_url);
}

$vite_server = $admin_ui_url;
?>

<?php if ($is_local_dev): ?>
    <?php // phpcs:disable WordPress.WP.EnqueuedResources -- Vite dev server (HMR) assets, local development only; never runs in production. ?>
    <script type="module">
        window.__mori_dev_mode = true;
        import RefreshRuntime from '<?php echo esc_js($vite_server); ?>/@react-refresh'
        RefreshRuntime.injectIntoGlobalHook(window)
        window.$RefreshReg$ = () => {}
        window.$RefreshSig$ = () => (type) => type
        window.__vite_plugin_react_preamble_installed__ = true
    </script>
    <link rel="stylesheet" href="<?php echo esc_url($vite_server . '/src/styles/index.css'); ?>">
    <script type="module" src="<?php echo esc_url($vite_server . '/@vite/client'); ?>"></script>
    <script type="module" src="<?php echo esc_url($vite_server . '/src/index.tsx'); ?>"></script>
    <?php // phpcs:enable WordPress.WP.EnqueuedResources ?>
<?php endif; // production assets are registered in Dori_Chatbot_Admin_Settings::enqueue_admin_ui() ?>

<script>
    (function() {
        const adminUiUrl = <?php echo wp_json_encode($admin_ui_url); ?>;
        const isDev = <?php echo $is_local_dev ? 'true' : 'false'; ?>;
        const cspHosts = {
            files: new URL(adminUiUrl).origin,
            connect: <?php echo wp_json_encode(Dori_Chatbot_API_Constants::get_server_base_url() . ' ' . Dori_Chatbot_API_Constants::get_mori_style_base_url()); ?>
        };

        function showLoadError(src, cspDirective) {
            const root = document.getElementById('mori-admin-ui-root');
            if (!root || (root.children.length && !root.dataset.moriLoadError)) return;
            if (root.dataset.moriLoadError === 'csp') return;
            console.error('Mori Admin UI Load Error:', { src: src, csp: cspDirective || null });

            let errorHtml = '<div class="notice notice-error" style="padding: 20px; max-width: 600px; margin: 20px 0;">';
            errorHtml += '<h2 style="color: #dc3232; margin-top: 0;">متأسفانه خطایی در بارگذاری رابط کاربری رخ داده است</h2>';

            if (cspDirective) {
                errorHtml += '<p>هدر امنیتی <strong>Content-Security-Policy</strong> سایت شما جلوی بارگذاری فایل‌های موری را گرفته است (' + cspDirective + ').</p>';
                errorHtml += '<p>در همان جایی که این هدر تنظیم شده (پنل هاست، CDN یا افزونه امنیتی)، این دامنه را به script-src و style-src و font-src اضافه کنید:</p>';
                errorHtml += '<pre style="background: #f1f1f1; padding: 15px; border-radius: 5px; direction: ltr; overflow-x: auto;"><code>' + cspHosts.files + '</code></pre>';
                errorHtml += '<p>و برای این‌که چت موری روی سایت هم کار کند، این‌ها را به connect-src:</p>';
                errorHtml += '<pre style="background: #f1f1f1; padding: 15px; border-radius: 5px; direction: ltr; overflow-x: auto;"><code>' + cspHosts.connect + '</code></pre>';
            } else if (isDev) {
                errorHtml += '<p>به نظر می‌رسد در حالت <strong>توسعه (Development Mode)</strong> هستید اما سرور Vite پاسخگو نیست.</p>';
                errorHtml += '<p>لطفاً دستور زیر را در ترمینال اجرا کنید:</p>';
                errorHtml += '<pre style="background: #f1f1f1; padding: 15px; border-radius: 5px; overflow-x: auto;"><code>make admin-ui-dev</code></pre>';
                errorHtml += '<p>سپس صفحه را دوباره بارگذاری کنید.</p>';
            } else {
                errorHtml += '<p>تلاش برای بارگذاری رابط کاربری با شکست مواجه شد.</p>';
                errorHtml += '<p><strong>URL attempted:</strong> <code>' + src + '</code></p>';
                errorHtml += '<p>لطفاً اتصال اینترنت خود را بررسی کنید و دوباره تلاش کنید.</p>';
            }

            errorHtml += '<button onclick="location.reload()" style="background: #0073aa; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; margin-top: 10px;">تلاش مجدد</button>';
            errorHtml += '</div>';
            root.innerHTML = errorHtml;
            root.dataset.moriLoadError = cspDirective ? 'csp' : 'load';
        }

        document.addEventListener('securitypolicyviolation', function(e) {
            if (e.disposition === 'enforce' && String(e.blockedURI || '').indexOf(adminUiUrl) === 0) {
                showLoadError(e.blockedURI, e.violatedDirective);
            }
        });

        window.addEventListener('error', function(e) {
            const target = e.target || e.srcElement;
            const src = (target && (target.src || target.href)) || '';
            if (src.indexOf(adminUiUrl) === 0) {
                showLoadError(src, null);
            }
        }, true);
    })();
</script>

<?php // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound ?>
