<?php
if (!defined('ABSPATH'))
    exit;

class Dori_Chatbot_Pages_API
{
    const NAMESPACE_V1 = 'wc-mori/v1';
    const STATUSES = array('publish', 'trash');

    public static function init()
    {
        add_action('rest_api_init', array(__CLASS__, 'register_routes'));
    }

    public static function register_routes()
    {
        register_rest_route(self::NAMESPACE_V1, '/pages', array(
            'methods' => 'GET',
            'callback' => array(__CLASS__, 'list_pages'),
            'permission_callback' => array(__CLASS__, 'can_edit'),
        ));
        register_rest_route(self::NAMESPACE_V1, '/pages/(?P<id>\d+)', array(
            array(
                'methods' => 'GET',
                'callback' => array(__CLASS__, 'get_page'),
                'permission_callback' => array(__CLASS__, 'can_edit'),
            ),
            array(
                'methods' => 'POST',
                'callback' => array(__CLASS__, 'update_page'),
                'permission_callback' => array(__CLASS__, 'can_edit'),
            ),
        ));
    }

    public static function can_edit(WP_REST_Request $request)
    {
        $id = (int) $request->get_param('id');
        return $id ? current_user_can('edit_page', $id) : current_user_can('edit_pages');
    }

    public static function list_pages(WP_REST_Request $request)
    {
        $query = new WP_Query(array(
            'post_type' => 'page',
            'post_status' => self::STATUSES,
            's' => (string) $request->get_param('search'),
            'posts_per_page' => 50,
            'paged' => max(1, (int) $request->get_param('page')),
            'orderby' => 'ID',
            'order' => 'ASC',
        ));
        return array(
            'writable' => current_user_can('unfiltered_html'),
            'total' => (int) $query->found_posts,
            'pages' => array_map(array(__CLASS__, 'summary'), $query->posts),
        );
    }

    public static function get_page(WP_REST_Request $request)
    {
        $post = self::page($request);
        return is_wp_error($post) ? $post : self::detail($post);
    }

    public static function update_page(WP_REST_Request $request)
    {
        $post = self::page($request);
        if (is_wp_error($post)) {
            return $post;
        }
        if (!current_user_can('unfiltered_html')) {
            return self::error('mori_html_filtered', 'The WordPress user of the Mori key cannot save unfiltered HTML here, so WordPress would clean the whole page on save; nothing was changed', 409);
        }
        $body = $request->get_json_params();
        $replace = isset($body['replace']) ? $body['replace'] : array();
        $status = isset($body['status']) ? $body['status'] : null;
        $images = isset($body['images']) ? $body['images'] : array();
        if (!is_array($replace) || !is_array($images) || (!$replace && !$images && $status === null)) {
            return self::error('mori_bad_request', 'Send replace [{from, to}], images [{element, key, src}] or status', 400);
        }
        if ($images) {
            if ($replace || $status !== null) {
                return self::error('mori_bad_request', 'Send images alone, without replace or status', 400);
            }
            $done = self::swap_images($post, $images);
            if (is_wp_error($done)) {
                return $done;
            }
            Dori_Chatbot_Logger::debug(sprintf('page %d changed: %d images', $post->ID, count($images)));
            return self::detail(get_post($post->ID));
        }
        if ($status !== null && !in_array($status, self::STATUSES, true)) {
            return self::error('mori_bad_status', 'status must be trash, or publish to restore a page from the trash', 400);
        }
        if ($status === 'publish' && $post->post_status === 'trash' && get_post_meta($post->ID, '_wp_trash_meta_status', true) !== 'publish') {
            return self::error('mori_not_restorable', 'This page was not published before it went to the trash; restore it in the WordPress panel', 409);
        }
        if ($status === 'trash' && self::protected_page($post->ID)) {
            return self::error('mori_protected_page', 'This page is the home, blog or a WooCommerce page and stays published', 409);
        }
        $bad = self::check_replace($replace);
        if (is_wp_error($bad)) {
            return $bad;
        }
        if ($replace && $post->post_status === 'trash') {
            return self::error('mori_trashed', 'Restore the page before changing its text', 409);
        }

        if ($replace) {
            $done = self::replace_text($post, $replace);
            if (is_wp_error($done)) {
                return $done;
            }
        }
        if ($status === 'trash' && $post->post_status !== 'trash') {
            wp_trash_post($post->ID);
        } elseif ($status === 'publish' && $post->post_status === 'trash') {
            add_filter('wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10, 3);
            wp_untrash_post($post->ID);
            remove_filter('wp_untrash_post_status', 'wp_untrash_post_set_previous_status', 10);
        }
        Dori_Chatbot_Logger::debug(sprintf('page %d changed: %d replace, status %s', $post->ID, count($replace), $status ?: '-'));
        return self::detail(get_post($post->ID));
    }

    /** Also used by the posts API: each item a non-empty from and a different, safe to. */
    public static function check_replace($replace)
    {
        foreach ($replace as $pair) {
            if (!is_array($pair) || !isset($pair['from'], $pair['to']) || !is_string($pair['from']) || !is_string($pair['to']) || $pair['from'] === '' || $pair['from'] === $pair['to']) {
                return self::error('mori_bad_replace', 'Each replace item needs a non-empty from and a different to', 400);
            }
            if (html_entity_decode(wp_kses_post($pair['to'])) !== html_entity_decode($pair['to'])) {
                return self::error('mori_unsafe_html', 'to may hold text and simple formatting only, no scripts, frames or event attributes', 400);
            }
        }
        return true;
    }

    /** Also used by the posts API: swaps each from, found exactly once in the shown text, for its to. */
    public static function replace_text($post, $replace)
    {
        return self::is_elementor($post->ID) ? self::replace_elementor($post, $replace) : self::replace_content($post, $replace);
    }

    private static function replace_elementor($post, $replace)
    {
        $raw = get_post_meta($post->ID, '_elementor_data', true);
        $before = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($before)) {
            return self::error('mori_elementor_unreadable', 'The Elementor data of this page could not be read', 409);
        }
        $texts = self::texts($post);
        $new = $raw;
        $expected = $before;
        foreach ($replace as $pair) {
            $shown = 0;
            foreach ($texts as $t) {
                $shown += substr_count($t['text'], $pair['from']);
            }
            $hits = array();
            foreach (self::json_forms($pair['from']) as $flags => $form) {
                $count = substr_count($new, $form);
                if ($count) {
                    $hits[] = array($flags, $form, $count);
                }
            }
            $stored = array_sum(array_column($hits, 2));
            if ($shown !== 1) {
                return self::error('mori_text_not_unique', sprintf('"%s" must appear exactly once in the page text; found %d', $pair['from'], $shown), 409);
            }
            if ($stored !== 1) {
                return self::error('mori_text_not_unique', sprintf('"%s" also appears in hidden page settings; give a longer piece of the text', $pair['from']), 409);
            }
            $new = str_replace($hits[0][1], substr(wp_json_encode($pair['to'], $hits[0][0]), 1, -1), $new);
            array_walk_recursive($expected, function (&$value) use ($pair) {
                if (is_string($value)) {
                    $value = str_replace($pair['from'], $pair['to'], $value);
                }
            });
            $texts = array_map(function ($t) use ($pair) {
                $t['text'] = str_replace($pair['from'], $pair['to'], $t['text']);
                return $t;
            }, $texts);
        }
        if (json_decode($new, true) !== $expected) {
            return self::error('mori_elementor_mismatch', 'The change would touch more than the page text; nothing was saved', 409);
        }
        update_metadata('post', $post->ID, '_elementor_data', wp_slash($new));
        delete_post_meta($post->ID, '_elementor_element_cache');
        $content = $post->post_content;
        foreach ($replace as $pair) {
            $content = str_replace($pair['from'], $pair['to'], $content);
        }
        wp_update_post(wp_slash(array('ID' => $post->ID, 'post_content' => $content)));
        return true;
    }

    private static function replace_content($post, $replace)
    {
        $content = $post->post_content;
        foreach ($replace as $pair) {
            $count = substr_count($content, $pair['from']);
            if ($count !== 1) {
                return self::error('mori_text_not_unique', sprintf('"%s" must appear exactly once in the page text; found %d', $pair['from'], $count), 409);
            }
            $content = str_replace($pair['from'], $pair['to'], $content);
        }
        wp_update_post(wp_slash(array('ID' => $post->ID, 'post_content' => $content)));
        return true;
    }

    private static function swap_images($post, $images)
    {
        if (!self::is_elementor($post->ID) || $post->post_status === 'trash') {
            return self::error('mori_not_elementor', 'Only pictures of a published Elementor page can be swapped', 409);
        }
        if (count($images) > 10) {
            return self::error('mori_bad_images', 'At most 10 pictures in one change', 400);
        }
        $raw = get_post_meta($post->ID, '_elementor_data', true);
        $tree = is_string($raw) ? json_decode($raw) : null;
        if (!is_array($tree)) {
            return self::error('mori_elementor_unreadable', 'The Elementor data of this page could not be read', 409);
        }
        $plan = array();
        foreach ($images as $item) {
            if (!is_array($item) || !isset($item['element'], $item['key'], $item['src']) || !is_string($item['element']) || !is_string($item['key']) || !is_string($item['src']) || !preg_match('#^https://\S+$#', $item['src'])) {
                return self::error('mori_bad_images', 'Each image needs element, key and an https src', 400);
            }
            $at = $item['element'] . ' ' . $item['key'];
            $node = self::image_node($tree, $item['element'], explode('.', $item['key']));
            if (!$node) {
                return self::error('mori_no_image', sprintf('No picture at element %s key %s; read the page images', $item['element'], $item['key']), 409);
            }
            if (isset($plan[$at])) {
                return self::error('mori_bad_images', 'Each picture once', 400);
            }
            $plan[$at] = array('item' => $item, 'node' => $node, 'old' => array('url' => $node->url, 'has_id' => property_exists($node, 'id'), 'id' => isset($node->id) ? $node->id : null));
        }
        $made = array();
        $host = function ($url) {
            return preg_replace('/^www\./', '', strtolower((string) wp_parse_url($url, PHP_URL_HOST)));
        };
        foreach ($plan as $at => $step) {
            $src = $step['item']['src'];
            $id = isset($made[$src]) ? $made[$src] : attachment_url_to_postid($src);
            if (!$id && $host($src) === $host(home_url())) {
                $id = self::error('mori_not_in_library', sprintf('%s is on this site but not a picture of its media library; nothing was saved', $src), 409);
            } elseif (!$id) {
                $id = self::sideload($src, $post->ID);
                if (!is_wp_error($id)) {
                    $made[$src] = $id;
                }
            } elseif (!wp_attachment_is_image($id)) {
                $id = self::error('mori_not_image', 'That file of the media library is not a picture', 409);
            }
            if (is_wp_error($id)) {
                foreach ($made as $new) {
                    wp_delete_attachment($new, true);
                }
                return $id;
            }
            $plan[$at]['id'] = $id;
        }
        $content = $post->post_content;
        foreach ($plan as $step) {
            $url = wp_get_attachment_url($step['id']);
            $content = str_replace($step['old']['url'], $url, $content);
            $step['node']->url = $url;
            $step['node']->id = $step['id'];
        }
        $new = wp_json_encode($tree);
        $check = json_decode($new);
        foreach ($plan as $step) {
            $node = self::image_node($check, $step['item']['element'], explode('.', $step['item']['key']));
            $node->url = $step['old']['url'];
            if ($step['old']['has_id']) {
                $node->id = $step['old']['id'];
            } else {
                unset($node->id);
            }
        }
        if (json_decode(wp_json_encode($check), true) !== json_decode($raw, true)) {
            foreach ($made as $id) {
                wp_delete_attachment($id, true);
            }
            return self::error('mori_elementor_mismatch', 'The change would touch more than these pictures; nothing was saved', 409);
        }
        add_post_meta($post->ID, '_mori_elementor_before', wp_slash($raw), true);
        update_metadata('post', $post->ID, '_elementor_data', wp_slash($new));
        delete_post_meta($post->ID, '_elementor_element_cache');
        if (class_exists('\Elementor\Core\Files\CSS\Post')) {
            \Elementor\Core\Files\CSS\Post::create($post->ID)->update();
        }
        wp_update_post(wp_slash(array('ID' => $post->ID, 'post_content' => $content)));
        if (function_exists('rocket_clean_post')) {
            rocket_clean_post($post->ID);
        }
        return true;
    }

    private static function sideload($src, $post_id)
    {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $tmp = download_url($src, 60);
        if (is_wp_error($tmp)) {
            return self::error('mori_download_failed', 'The new picture could not be downloaded: ' . $tmp->get_error_message(), 502);
        }
        $id = media_handle_sideload(array('name' => wp_basename(wp_parse_url($src, PHP_URL_PATH)), 'tmp_name' => $tmp), $post_id);
        if (is_wp_error($id)) {
            wp_delete_file($tmp);
            return self::error('mori_upload_failed', 'The new picture could not be added to the media library: ' . $id->get_error_message(), 502);
        }
        if (!wp_attachment_is_image($id)) {
            wp_delete_attachment($id, true);
            return self::error('mori_not_image', 'The new file is not a picture', 400);
        }
        return $id;
    }

    private static function image_node($elements, $element, $parts)
    {
        foreach ($elements as $el) {
            if (!is_object($el)) {
                continue;
            }
            if (isset($el->id) && (string) $el->id === $element) {
                $node = isset($el->settings) ? $el->settings : null;
                foreach ($parts as $part) {
                    if (is_array($node) && ctype_digit($part) && isset($node[(int) $part])) {
                        $node = $node[(int) $part];
                    } elseif (is_object($node) && isset($node->$part)) {
                        $node = $node->$part;
                    } else {
                        return null;
                    }
                }
                return is_object($node) && self::is_image((array) $node) ? $node : null;
            }
            if (isset($el->elements) && is_array($el->elements)) {
                $found = self::image_node($el->elements, $element, $parts);
                if ($found) {
                    return $found;
                }
            }
        }
        return null;
    }

    public static function images($post)
    {
        if (!self::is_elementor($post->ID)) {
            return array();
        }
        $data = json_decode(get_post_meta($post->ID, '_elementor_data', true), true);
        $images = array();
        self::collect_images(is_array($data) ? $data : array(), $images);
        return $images;
    }

    private static function collect_images($elements, &$images)
    {
        foreach ($elements as $el) {
            if (!is_array($el)) {
                continue;
            }
            if (isset($el['id'], $el['settings']) && is_array($el['settings'])) {
                $type = isset($el['widgetType']) ? $el['widgetType'] : (isset($el['elType']) ? $el['elType'] : '');
                self::image_leaves($el['settings'], '', (string) $el['id'], $type, $images);
            }
            if (isset($el['elements']) && is_array($el['elements'])) {
                self::collect_images($el['elements'], $images);
            }
        }
    }

    private static function image_leaves($value, $path, $element, $type, &$images)
    {
        foreach ($value as $k => $v) {
            if (!is_array($v)) {
                continue;
            }
            $key = $path === '' ? (string) $k : $path . '.' . $k;
            if (self::is_image($v)) {
                $images[] = array('element' => $element, 'widget' => $type, 'key' => $key, 'url' => $v['url'], 'id' => (int) (isset($v['id']) ? $v['id'] : 0));
            } else {
                self::image_leaves($v, $key, $element, $type, $images);
            }
        }
    }

    private static function is_image($value)
    {
        return isset($value['url']) && is_string($value['url']) && preg_match('#^https?://[^\s?]+\.(jpe?g|png|webp|gif|avif)(\?\S*)?$#i', $value['url']);
    }

    private static function json_forms($text)
    {
        $forms = array();
        foreach (array(0, JSON_UNESCAPED_UNICODE, JSON_UNESCAPED_SLASHES, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) as $flags) {
            $form = substr(wp_json_encode($text, $flags), 1, -1);
            if (!in_array($form, $forms, true)) {
                $forms[$flags] = $form;
            }
        }
        return $forms;
    }

    private static function page(WP_REST_Request $request)
    {
        $post = get_post((int) $request->get_param('id'));
        return $post && $post->post_type === 'page' && in_array($post->post_status, self::STATUSES, true) ? $post : self::error('mori_not_a_page', 'No published or trashed page with this id', 404);
    }

    private static function summary($post)
    {
        return array(
            'id' => $post->ID,
            'title' => $post->post_title,
            'slug' => $post->post_name,
            'status' => $post->post_status,
            'link' => get_permalink($post),
            'modified' => $post->post_modified,
            'elementor' => self::is_elementor($post->ID),
            'protected' => self::protected_page($post->ID),
            'restorable' => $post->post_status === 'trash' && get_post_meta($post->ID, '_wp_trash_meta_status', true) === 'publish',
        );
    }

    private static function detail($post)
    {
        return self::summary($post) + array('writable' => current_user_can('unfiltered_html'), 'texts' => self::texts($post), 'images' => self::images($post));
    }

    public static function texts($post)
    {
        if (!self::is_elementor($post->ID)) {
            return array(array('widget' => 'content', 'key' => 'post_content', 'text' => $post->post_content));
        }
        $data = json_decode(get_post_meta($post->ID, '_elementor_data', true), true);
        $texts = array();
        self::collect(is_array($data) ? $data : array(), $texts);
        return $texts;
    }

    private static function collect($elements, &$texts)
    {
        foreach ($elements as $el) {
            if (!is_array($el)) {
                continue;
            }
            $type = isset($el['widgetType']) ? $el['widgetType'] : (isset($el['elType']) ? $el['elType'] : '');
            if (isset($el['settings']) && is_array($el['settings'])) {
                self::leaves($el['settings'], '', $type, $texts);
            }
            if (isset($el['elements']) && is_array($el['elements'])) {
                self::collect($el['elements'], $texts);
            }
        }
    }

    private static function leaves($value, $path, $type, &$texts)
    {
        foreach ($value as $k => $v) {
            $k = (string) $k;
            if ($k !== '' && $k[0] === '_') {
                continue;
            }
            $key = $path === '' ? $k : $path . '.' . $k;
            if (preg_match('/(^|_)icon$/', $k)) {
                continue;
            }
            if (is_array($v)) {
                self::leaves($v, $key, $type, $texts);
            } elseif (is_string($v) && preg_match('/\p{L}/u', $v) && !preg_match('#^(https?:)?//\S*$#i', $v) && (preg_match('/[^\x00-\x7F\s]|\s/u', trim($v)) || (self::text_key($k) && !in_array($v, array('yes', 'no'), true)))) {
                $texts[] = array('widget' => $type, 'key' => $key, 'text' => $v);
            }
        }
    }

    private static function text_key($key)
    {
        return (bool) preg_match('/(^|_)(title|subtitle|text|editor|content|description|caption|label|heading|html|placeholder|prefix|suffix|button|name|job|period|message)(_|$)/', $key)
            && !preg_match('/_(tag|size|type|align|position|width|height|id|color|style)$|(^|_)(typography|font|family|transform|decoration|animation|border|weight)(_|$)/', $key);
    }

    public static function is_elementor($id)
    {
        return get_post_meta($id, '_elementor_edit_mode', true) === 'builder' && get_post_meta($id, '_elementor_data', true) !== '';
    }

    private static function protected_page($id)
    {
        $ids = array((int) get_option('page_on_front'), (int) get_option('page_for_posts'));
        if (function_exists('wc_get_page_id')) {
            foreach (array('shop', 'cart', 'checkout', 'myaccount', 'terms') as $name) {
                $ids[] = (int) wc_get_page_id($name);
            }
        }
        return in_array((int) $id, $ids, true);
    }

    private static function error($code, $message, $status)
    {
        return new WP_Error($code, $message, array('status' => $status));
    }
}
