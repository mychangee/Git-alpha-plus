<?php
/**
 * Idempotent PR2 payment fixtures.
 */

function git_seed_payment_find_post($title) {
    global $wpdb;
    $id = $wpdb->get_var($wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND post_type = 'post' LIMIT 1",
        $title
    ));
    return $id ? (int) $id : 0;
}

function git_seed_payment_upsert_post($title, $content) {
    $id = git_seed_payment_find_post($title);
    $data = array(
        'post_title' => $title,
        'post_content' => $content,
        'post_status' => 'publish',
        'post_type' => 'post',
        'post_author' => 1,
    );
    if ($id) {
        $data['ID'] = $id;
        wp_update_post($data);
    } else {
        $id = wp_insert_post($data);
    }
    if (is_wp_error($id)) {
        return 0;
    }
    git_sync_paid_post_meta($id);
    return (int) $id;
}

$pay_post_id = git_seed_payment_upsert_post('PR2 积分付费文章', '[pay point="10"]PR2 points content[/pay]');
if ($pay_post_id) {
    update_post_meta($pay_post_id, '_git_pay_points', 10);
    update_post_meta($pay_post_id, 'pay_content', 'PR2 points content');
}

$pax_post_id = git_seed_payment_upsert_post('PR2 免登录付费文章', '[pax money="5"]PR2 pax content[/pax]');
if ($pax_post_id) {
    update_post_meta($pax_post_id, '_git_pax_price', 500);
    update_post_meta($pax_post_id, 'git_pay_content', 'PR2 pax content');
    update_post_meta($pax_post_id, 'pay_log', 'legacy-code-123');
}

$secret_post_id = git_seed_payment_upsert_post('PR2 密码保护文章', '[secret pass="postpass"]PR2 secret content[/secret]');
if ($secret_post_id) {
    update_post_meta($secret_post_id, 'pass_content', 'PR2 secret content');
    update_post_meta($secret_post_id, '_git_pass_password_hash', wp_hash_password('postpass'));
}

$pay_user = get_user_by('login', 'payuser');
if (!$pay_user) {
    $user_id = wp_insert_user(array(
        'user_login' => 'payuser',
        'user_pass' => 'paypass',
        'user_email' => 'payuser@example.com',
        'display_name' => 'Pay User',
        'role' => 'subscriber',
    ));
    if (is_wp_error($user_id)) {
        $user_id = 0;
    }
} else {
    $user_id = $pay_user->ID;
}

if ($user_id) {
    if (class_exists('Points_Class')) {
        Points_Class::activate();
    }
    $table = Points_Database::points_get_table('users');
    global $wpdb;
    $has_points = $wpdb->get_var($wpdb->prepare(
        "SELECT point_id FROM {$table} WHERE user_id = %d AND description = %s AND status = 'accepted' LIMIT 1",
        $user_id,
        'seed_points'
    ));
    if (!$has_points && class_exists('Points')) {
        Points::set_points(100, $user_id, array(
            'description' => 'seed_points',
            'status' => POINTS_STATUS_ACCEPTED,
        ));
    }
}

$options = get_option('git_options_setup', array());
if (!is_array($options)) {
    $options = array();
}
$options['git_pay_way'] = 'git_payjs_ok';
$options['git_payjs_id'] = 'test_mchid';
$options['git_payjs_secret'] = 'test_secret';
$options['git_payjs_alipay'] = '1';
update_option('git_options_setup', $options);
if (function_exists('git_update_options')) {
    git_update_options();
}

$existing_stub = get_option('git_payjs_callback_stub');
$stub_order_ok = is_array($existing_stub)
    && !empty($existing_stub['out_trade_no'])
    && git_pay_order_get($existing_stub['out_trade_no']);
if (!$stub_order_ok && $user_id) {
    $stub_order_id = git_order_id();
    $stub_order = git_pay_order_create(array(
        'order_id' => $stub_order_id,
        'order_type' => 'recharge',
        'user_id' => $user_id,
        'amount' => 100,
        'status' => 'pending',
        'expires_at' => gmdate('Y-m-d H:i:s', time() + GIT_PAY_ORDER_TTL),
    ));
    if ($stub_order) {
        $payload = array(
            'return_code' => '1',
            'out_trade_no' => $stub_order_id,
            'total_fee' => '100',
            'attach' => (string) $user_id,
            'mchid' => 'test_mchid',
        );
        array_filter($payload);
        ksort($payload);
        $payload['sign'] = strtoupper(md5(urldecode(http_build_query($payload) . '&key=test_secret')));
        update_option('git_payjs_callback_stub', $payload, false);
    }
}

update_option('git_seed_payments_version', '2');
