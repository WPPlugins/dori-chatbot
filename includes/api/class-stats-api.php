<?php
if (!defined('ABSPATH'))
    exit;

class Dori_Chatbot_Stats_API
{
    const NAMESPACE_V1 = 'wc-mori/v1';
    const MAX_DAYS = 93;

    public static function init()
    {
        add_action('rest_api_init', array(__CLASS__, 'register_routes'));
    }

    public static function register_routes()
    {
        $date = array(
            'required' => true,
            'type' => 'string',
            'pattern' => '^\d{4}-\d{2}-\d{2}$',
        );
        register_rest_route(self::NAMESPACE_V1, '/stats', array(
            'methods' => 'GET',
            'callback' => array(__CLASS__, 'get_stats'),
            'permission_callback' => function () {
                return current_user_can('manage_options');
            },
            'args' => array('from' => $date, 'to' => $date),
        ));
    }

    private static function day($text)
    {
        $day = DateTimeImmutable::createFromFormat('!Y-m-d', $text, wp_timezone());
        return $day && $day->format('Y-m-d') === $text ? $day : null;
    }

    public static function get_stats(WP_REST_Request $request)
    {
        if (!defined('WP_STATISTICS_VERSION') || !class_exists('WP_Statistics\Models\VisitorsModel')) {
            return new WP_Error('mori_no_stats', 'WP Statistics is not active on this site', array('status' => 404));
        }
        if (version_compare(WP_STATISTICS_VERSION, '14.12', '<')) {
            return new WP_Error('mori_old_stats', 'WP Statistics ' . WP_STATISTICS_VERSION . ' is too old: daily views need 14.12 or newer', array('status' => 404));
        }
        $from = self::day($request['from']);
        $to = self::day($request['to']);
        if (!$from || !$to || $from > $to || $from->diff($to)->days >= self::MAX_DAYS) {
            return new WP_Error('mori_bad_range', 'from and to must be real dates, from not after to, at most ' . self::MAX_DAYS . ' days', array('status' => 400));
        }
        $rows = (new \WP_Statistics\Models\VisitorsModel())->countDailyVisitors(array(
            'date' => array('from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')),
            'include_hits' => true,
        ));

        $days = array();
        for ($day = $from; $day <= $to; $day = $day->modify('+1 day')) {
            $days[$day->format('Y-m-d')] = array('date' => $day->format('Y-m-d'), 'visitors' => 0, 'views' => 0);
        }
        foreach ($rows as $row) {
            $key = substr($row->date, 0, 10);
            if (isset($days[$key])) {
                $days[$key]['visitors'] = (int) $row->visitors;
                $days[$key]['views'] = (int) $row->hits;
            }
        }

        return rest_ensure_response(array(
            'source' => 'wp-statistics',
            'version' => WP_STATISTICS_VERSION,
            'timezone' => wp_timezone_string(),
            'days' => array_values($days),
        ));
    }
}
