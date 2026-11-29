<?php
if (!defined('ABSPATH'))
    exit;

class Dori_Chatbot_Sellers_API
{
    const NAMESPACE_V1 = 'wc-mori/v1';

    public static function init()
    {
        add_action('rest_api_init', array(__CLASS__, 'register_routes'));
    }

    public static function register_routes()
    {
        register_rest_route(self::NAMESPACE_V1, '/sellers/(?P<id>\d+)', array(
            'methods' => 'GET',
            'callback' => array(__CLASS__, 'get_seller'),
            'permission_callback' => array(__CLASS__, 'can_edit'),
        ));
        register_rest_route(self::NAMESPACE_V1, '/products/(?P<id>\d+)/seller', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'set_seller'),
            'permission_callback' => array(__CLASS__, 'can_edit'),
        ));
    }

    public static function can_edit()
    {
        return current_user_can('edit_others_products');
    }

    private static function is_seller($id)
    {
        return $id > 0 && function_exists('dokan_is_user_seller') && dokan_is_user_seller($id);
    }

    public static function get_seller(WP_REST_Request $request)
    {
        $id = (int) $request['id'];
        $user = get_userdata($id);
        return array('id' => $id, 'seller' => (bool) $user && self::is_seller($id), 'name' => $user ? $user->display_name : null);
    }

    public static function set_seller(WP_REST_Request $request)
    {
        $id = (int) $request['id'];
        $seller = (int) $request->get_param('seller');
        if (get_post_type($id) !== 'product') {
            return new WP_Error('mori_not_found', 'No such product', array('status' => 404));
        }
        if (!self::is_seller($seller)) {
            return new WP_Error('mori_bad_request', 'That user is not a seller on this site', array('status' => 400));
        }
        $posts = array_merge(array($id), get_children(array('post_parent' => $id, 'post_type' => 'product_variation', 'fields' => 'ids')));
        foreach ($posts as $post) {
            $done = wp_update_post(array('ID' => $post, 'post_author' => $seller), true);
            if (is_wp_error($done)) {
                return $done;
            }
        }
        return array('product' => $id, 'seller' => (int) get_post_field('post_author', $id));
    }
}
