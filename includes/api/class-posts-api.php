<?php
if (!defined('ABSPATH'))
    exit;

class Dori_Chatbot_Posts_API
{
    const NAMESPACE_V1 = 'wc-mori/v1';
    const STATUSES = array('publish', 'draft', 'pending', 'future');

    public static function init()
    {
        add_action('rest_api_init', array(__CLASS__, 'register_routes'));
    }

    public static function register_routes()
    {
        register_rest_route(self::NAMESPACE_V1, '/posts', array(
            array(
                'methods' => 'GET',
                'callback' => array(__CLASS__, 'list_posts'),
                'permission_callback' => array(__CLASS__, 'can_edit'),
            ),
            array(
                'methods' => 'POST',
                'callback' => array(__CLASS__, 'create_post'),
                'permission_callback' => array(__CLASS__, 'can_edit'),
            ),
        ));
        register_rest_route(self::NAMESPACE_V1, '/posts/(?P<id>\d+)', array(
            array(
                'methods' => 'GET',
                'callback' => array(__CLASS__, 'get_post'),
                'permission_callback' => array(__CLASS__, 'can_edit'),
            ),
            array(
                'methods' => 'POST',
                'callback' => array(__CLASS__, 'update_post'),
                'permission_callback' => array(__CLASS__, 'can_edit'),
            ),
        ));
    }

    public static function can_edit()
    {
        return current_user_can('edit_others_posts');
    }

    public static function list_posts(WP_REST_Request $request)
    {
        $query = new WP_Query(array(
            'post_type' => 'post',
            'post_status' => self::STATUSES,
            's' => (string) $request->get_param('search'),
            'title' => (string) $request->get_param('title'),
            'posts_per_page' => 20,
            'paged' => max(1, (int) $request->get_param('page')),
            'orderby' => 'date',
            'order' => 'DESC',
        ));
        $terms = get_terms(array('taxonomy' => 'category', 'hide_empty' => false, 'number' => 200));
        return array(
            'total' => (int) $query->found_posts,
            'posts' => array_map(array(__CLASS__, 'summary'), $query->posts),
            'categories' => is_wp_error($terms) ? array() : array_map(function ($t) {
                return array('id' => $t->term_id, 'name' => $t->name, 'parent' => $t->parent, 'count' => $t->count);
            }, $terms),
        );
    }

    public static function get_post(WP_REST_Request $request)
    {
        $post = self::post($request);
        return is_wp_error($post) ? $post : self::detail($post);
    }

    /** Swaps 1 to 10 exact pieces of an existing post's text ({from, to}), like a page; WordPress keeps a revision. */
    public static function update_post(WP_REST_Request $request)
    {
        $post = self::post($request);
        if (is_wp_error($post)) {
            return $post;
        }
        if (!current_user_can('edit_post', $post->ID)) {
            return new WP_Error('mori_cannot_edit', 'The WordPress user of the Mori key cannot edit this post', array('status' => 403));
        }
        if (!current_user_can('unfiltered_html')) {
            return new WP_Error('mori_html_filtered', 'The WordPress user of the Mori key cannot save unfiltered HTML here, so WordPress would clean the whole post on save; nothing was changed', array('status' => 409));
        }
        $body = $request->get_json_params();
        $replace = isset($body['replace']) ? $body['replace'] : null;
        if (!is_array($replace) || !$replace || count($replace) > 10 || array_keys($replace) !== range(0, count($replace) - 1)) {
            return new WP_Error('mori_bad_request', 'Send replace: a list of 1 to 10 {from, to}', array('status' => 400));
        }
        $done = Dori_Chatbot_Pages_API::check_replace($replace);
        if (!is_wp_error($done)) {
            $done = Dori_Chatbot_Pages_API::replace_text($post, $replace);
        }
        if (is_wp_error($done)) {
            return $done;
        }
        Dori_Chatbot_Logger::debug(sprintf('post %d changed: %d replace', $post->ID, count($replace)));
        return self::detail(get_post($post->ID));
    }

    private static function post(WP_REST_Request $request)
    {
        $post = get_post((int) $request->get_param('id'));
        if (!$post || $post->post_type !== 'post' || !in_array($post->post_status, self::STATUSES, true)) {
            return new WP_Error('mori_not_a_post', 'No post with this id', array('status' => 404));
        }
        return $post;
    }

    private static function detail($post)
    {
        return self::summary($post) + array(
            'content' => $post->post_content,
            'excerpt' => $post->post_excerpt,
            'elementor' => Dori_Chatbot_Pages_API::is_elementor($post->ID),
            'writable' => current_user_can('unfiltered_html'),
            'texts' => Dori_Chatbot_Pages_API::texts($post),
        );
    }

    public static function create_post(WP_REST_Request $request)
    {
        $body = $request->get_json_params();
        $title = isset($body['title']) && is_string($body['title']) ? trim($body['title']) : '';
        $content = isset($body['content']) && is_string($body['content']) ? $body['content'] : '';
        $categories = isset($body['categories']) ? $body['categories'] : array();
        if ($title === '' || trim($content) === '') {
            return new WP_Error('mori_bad_request', 'Send title and content', array('status' => 400));
        }
        if (!is_array($categories) || count($categories) > 5) {
            return new WP_Error('mori_bad_request', 'categories: up to 5 category ids', array('status' => 400));
        }
        foreach ($categories as $id) {
            if (!is_int($id) || !term_exists($id, 'category')) {
                return new WP_Error('mori_bad_category', sprintf('No such category: %s', wp_json_encode($id)), array('status' => 400));
            }
        }
        $id = wp_insert_post(wp_slash(array(
            'post_type' => 'post',
            'post_status' => 'draft',
            'post_title' => sanitize_text_field($title),
            'post_content' => wp_kses_post($content),
            'post_category' => $categories,
        )), true);
        if (is_wp_error($id)) {
            return $id;
        }
        Dori_Chatbot_Logger::debug(sprintf('draft post %d created', $id));
        return self::summary(get_post($id)) + array('content' => get_post($id)->post_content);
    }

    private static function summary($post)
    {
        return array(
            'id' => $post->ID,
            'title' => $post->post_title,
            'status' => $post->post_status,
            'link' => get_permalink($post),
            'date' => $post->post_date,
            'modified' => $post->post_modified,
            'categories' => array_map('intval', wp_get_post_categories($post->ID)),
        );
    }
}
