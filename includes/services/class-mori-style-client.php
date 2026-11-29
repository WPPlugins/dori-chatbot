<?php
if (!defined('ABSPATH'))
    exit;

class Dori_Chatbot_Mori_Style_Client
{
    private static function post($path, $body, $error)
    {
        $url = Dori_Chatbot_API_Constants::get_mori_style_base_url() . $path;

        $response = Dori_Chatbot_API_Client::call_api_post_fast(
            $url,
            $body,
            array(),
            Dori_Chatbot_API_Client::get_timeout_long(),
            3
        );

        return Dori_Chatbot_API_Client::handle_api_response($response, $error);
    }

    public static function register_by_phone($phone, $website_url, $platform_selection, $how_find_us, $invite_code = '')
    {
        $body = array(
            'phoneNumber' => $phone,
            'websiteUrl' => $website_url,
            'platformSelection' => $platform_selection,
            'howFindUs' => $how_find_us,
        );
        if (!empty($invite_code)) {
            $body['inviteCode'] = $invite_code;
        }
        return self::post('/api/wordpress/register', $body, 'MoriStyle: Registration failed');
    }

    public static function resend_sms($user_id)
    {
        return self::post('/api/wordpress/resend-sms', array(
            'userId' => $user_id,
        ), 'MoriStyle: Resend SMS failed');
    }

    public static function verify_sms($user_id, $code)
    {
        return self::post('/api/wordpress/verify-sms', array(
            'userId' => $user_id,
            'code' => $code,
        ), 'MoriStyle: Verify SMS failed');
    }

    public static function extract_status($user_id, $save_empty_bot)
    {
        return self::post('/api/wordpress/extract-status', array(
            'userId' => $user_id,
            'saveEmptyBot' => $save_empty_bot,
        ), 'MoriStyle: Extract Status failed');
    }

    public static function health($user_id, $client_id, $client_secret)
    {
        return self::post('/api/wordpress/health', array(
            'userId' => $user_id,
            'clientId' => $client_id,
            'clientSecret' => $client_secret,
        ), 'MoriStyle: Health check failed');
    }

    public static function dashboard_ticket($user_id, $client_id, $client_secret, $page)
    {
        return self::post('/api/wordpress/dashboard-ticket', array(
            'userId' => $user_id,
            'clientId' => $client_id,
            'clientSecret' => $client_secret,
            'page' => $page,
        ), 'MoriStyle: Dashboard ticket failed');
    }

    public static function activate_trial($user_id)
    {
        return self::post('/api/wordpress/activate-trial', array(
            'userId' => $user_id,
        ), 'MoriStyle: Activate Trial failed');
    }

    public static function connect_verify($user_id)
    {
        return self::post('/api/wordpress/connect-verify', array(
            'userId' => $user_id,
        ), 'MoriStyle: Connect Verify failed');
    }

    public static function get_integration_id($user_id)
    {
        $url = Dori_Chatbot_API_Constants::get_mori_style_base_url() . "/api/wordpress/get-integration-id?userId={$user_id}";

        $response = Dori_Chatbot_API_Client::call_api_get_fast(
            $url,
            array(),
            Dori_Chatbot_API_Client::get_timeout_short(),
            3
        );

        return Dori_Chatbot_API_Client::handle_api_response($response, 'MoriStyle: Get Integration ID failed');
    }
}
