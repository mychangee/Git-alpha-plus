<?php
/**
 * Idempotent PR3 WeChat official-account login fixtures.
 */

$page = get_page_by_path('weauth', OBJECT, 'page');
$page_data = array(
    'post_title' => '微信登录',
    'post_name' => 'weauth',
    'post_content' => '',
    'post_status' => 'publish',
    'post_type' => 'page',
    'post_author' => 1,
);
if ($page) {
    $page_data['ID'] = $page->ID;
    $page_id = wp_update_post($page_data);
} else {
    $page_id = wp_insert_post($page_data);
}
if (!is_wp_error($page_id) && $page_id) {
    update_post_meta($page_id, '_wp_page_template', 'pages/weauth.php');
}

$fixture_file = __DIR__ . '/fixtures/weauth-callback.json';
$fixture = array();
if (is_readable($fixture_file)) {
    $decoded = json_decode(file_get_contents($fixture_file), true);
    if (is_array($decoded)) {
        $fixture = $decoded;
    }
}
$test_token = 'testwechatmptoken1234567890';
if (!empty($fixture['test_config']['token']) && preg_match('/^[A-Za-z0-9]{3,32}$/', $fixture['test_config']['token'])) {
    $test_token = $fixture['test_config']['token'];
}

$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 21 21" width="210" height="210" shape-rendering="crispEdges"><rect width="21" height="21" fill="#fff"/>';
for ($y = 0; $y < 21; $y++) {
    for ($x = 0; $x < 21; $x++) {
        $corner = ($x < 7 && $y < 7) || ($x > 13 && $y < 7) || ($x < 7 && $y > 13);
        $edge = $corner && ($x === 0 || $y === 0 || $x === 6 || $y === 6 || $x === 14 || $y === 14 || $x === 20 || $y === 20);
        $center = $corner && $x >= 2 && $x <= 4 && $y >= 2 && $y <= 4;
        $center_right = $x >= 16 && $x <= 18 && $y >= 2 && $y <= 4;
        $center_bottom = $x >= 2 && $x <= 4 && $y >= 16 && $y <= 18;
        $body = !$corner && ((crc32($x . ':' . $y) % 3) === 0);
        if ($edge || $center || $center_right || $center_bottom || $body) {
            $svg .= '<rect x="' . $x . '" y="' . $y . '" width="1" height="1" fill="#111"/>';
        }
    }
}
$svg .= '</svg>';
$qr_data_uri = 'data:image/svg+xml;base64,' . base64_encode($svg);

$options = get_option('git_options_setup', array());
if (!is_array($options)) {
    $options = array();
}
$options['git_weauth_oauth'] = '1';
$options['git_weauth_oauth_force'] = '0';
$options['git_weauth_mp_token'] = $test_token;
$options['git_mp_qr'] = $qr_data_uri;
$options['git_mp_name'] = '测试公众号';
$options['git_mp_tips'] = '扫码关注公众号，并把页面上的验证码发送给公众号';
update_option('git_options_setup', $options);
if (function_exists('git_update_options')) {
    git_update_options();
}

update_option('git_seed_weauth_version', '1');
