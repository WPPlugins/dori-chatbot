<?php
if (!defined('ABSPATH'))
    exit;

class Dori_Chatbot_Standard_API_Client
{
    public static function get_aggregate_statistics($user_id)
    {
        $url = Dori_Chatbot_API_Constants::get_server_base_url() . "/aggregate-stat/{$user_id}";

        $response = Dori_Chatbot_API_Client::call_api_get_fast(
            $url,
            Dori_Chatbot_API_Client::signed_headers('GET'),
            Dori_Chatbot_API_Client::get_timeout_long()
        );

        return Dori_Chatbot_API_Client::handle_api_response($response, 'StandardAPI: Fetch Aggregate Statistics failed');
    }
}
