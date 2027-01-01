<?php
/**
 * PR2 payment hardening unit tests.
 */

function git_pay_test_assert($condition, $message) {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function git_pay_test_base_url() {
    return getenv('GIT_TEST_BASE_URL') ?: 'http://wordpress';
}

function git_pay_test_http($path, $post = null, $headers = array(), $method = null) {
    $ch = curl_init(git_pay_test_base_url() . $path);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    if ($headers) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($post) ? http_build_query($post) : $post);
    }
    if ($method) {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    }
    $raw = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $header_size = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $error = curl_error($ch);
    curl_close($ch);
    if ($raw === false) {
        throw new RuntimeException('HTTP request failed: ' . $error);
    }
    return array(
        'status' => $status,
        'headers' => substr($raw, 0, $header_size),
        'body' => substr($raw, $header_size),
    );
}

function git_pay_test_http_multi($requests) {
    $multi = curl_multi_init();
    $handles = array();
    foreach ($requests as $key => $request) {
        $ch = curl_init(git_pay_test_base_url() . $request['path']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($request['post']));
        curl_multi_add_handle($multi, $ch);
        $handles[$key] = $ch;
    }
    $running = null;
    do {
        curl_multi_exec($multi, $running);
        curl_multi_select($multi, 1.0);
    } while ($running > 0);
    $responses = array();
    foreach ($handles as $key => $ch) {
        $responses[$key] = array(
            'status' => (int) curl_getinfo($ch, CURLINFO_HTTP_CODE),
            'body' => curl_multi_getcontent($ch),
        );
        curl_multi_remove_handle($multi, $ch);
        curl_close($ch);
    }
    curl_multi_close($multi);
    return $responses;
}

function git_pay_test_create_post($title, $content) {
    $id = wp_insert_post(array(
        'post_title' => $title,
        'post_content' => $content,
        'post_status' => 'publish',
        'post_type' => 'post',
        'post_author' => 1,
    ));
    if (is_wp_error($id)) {
        throw new RuntimeException('post insert failed: ' . $id->get_error_message());
    }
    return (int) $id;
}

function git_pay_test_points_table() {
    return Points_Database::points_get_table('users');
}

function git_pay_test_reset_points($user_id, $points) {
    global $wpdb;
    $table = git_pay_test_points_table();
    $wpdb->delete($table, array('user_id' => $user_id));
    if ($points > 0) {
        Points::set_points($points, $user_id, array(
            'description' => 'unit_seed',
            'status' => POINTS_STATUS_ACCEPTED,
        ));
    }
}

function git_pay_test_points_rows($user_id, $description = null) {
    global $wpdb;
    $table = git_pay_test_points_table();
    if ($description === null) {
        return (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} WHERE user_id = %d", $user_id));
    }
    return (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$table} WHERE user_id = %d AND description = %s",
        $user_id,
        $description
    ));
}

function git_pay_test_sync_legacy_order($post_id, $code) {
    return git_legacy_order_for_code($post_id, $code);
}

$created_orders = array();
$created_posts = array();
$temp_user_id = 0;
$original_cookie = $_COOKIE;
$original_user = get_current_user_id();
$original_remote_addr = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null;
$failure = null;

try {
    // Table creation and schema.
    git_pay_test_assert(git_pay_orders_table_exists(), 'payment orders table exists');
    git_pay_test_assert(get_option('git_pay_orders_db_version') === '1', 'payment orders db version recorded');
    global $wpdb;
    $table = git_pay_orders_table();
    $columns = wp_list_pluck($wpdb->get_results("SHOW COLUMNS FROM {$table}", ARRAY_A), 'Field');
    foreach (array('order_id', 'order_type', 'post_id', 'user_id', 'amount', 'status', 'access_token_hash', 'token_expires_at', 'legacy_code_hash', 'expires_at', 'created_at', 'updated_at') as $column) {
        git_pay_test_assert(in_array($column, $columns, true), 'missing column ' . $column);
    }
    $indexes = array();
    foreach ($wpdb->get_results("SHOW INDEX FROM {$table}", ARRAY_A) as $row) {
        $indexes[$row['Key_name']][] = $row;
    }
    $has_unique_order = false;
    $has_unique_legacy = false;
    foreach ($indexes as $rows) {
        $is_unique = (int) $rows[0]['Non_unique'] === 0;
        $cols = array_map(function ($r) { return $r['Column_name']; }, $rows);
        if ($is_unique && $cols === array('order_id')) {
            $has_unique_order = true;
        }
        if ($is_unique && in_array('post_id', $cols, true) && in_array('legacy_code_hash', $cols, true)) {
            $has_unique_legacy = true;
        }
    }
    git_pay_test_assert($has_unique_order, 'order_id unique index exists');
    git_pay_test_assert($has_unique_legacy, 'unique legacy lookup index exists');

    // Option merge preservation.
    $options = get_option('git_options_setup', array());
    git_pay_test_assert(is_array($options) && count($options) > 100, 'theme options preserved');
    git_pay_test_assert(isset($options['git_chongzhi_dh']), 'pre-existing option preserved');
    git_pay_test_assert($options['git_pay_way'] === 'git_payjs_ok', 'pay way test option merged');
    git_pay_test_assert($options['git_payjs_id'] === 'test_mchid', 'payjs id test option merged');
    git_pay_test_assert($options['git_payjs_secret'] === 'test_secret', 'payjs secret test option merged');
    git_pay_test_assert(!empty(get_option('git_payjs_callback_stub')), 'local signed callback stub fixture present');

    // Order id format and uniqueness.
    $seen_ids = array();
    for ($i = 0; $i < 50; $i++) {
        $order = git_order_id();
        git_pay_test_assert((bool) preg_match('/^G[0-9a-f]{24}$/', $order), 'order id format ' . $order);
        git_pay_test_assert(strlen($order) === 25, 'order id length');
        git_pay_test_assert(!isset($seen_ids[$order]), 'order id unique');
        $seen_ids[$order] = true;
    }

    // Seed price metadata sanity.
    $seed_pay_id = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND post_type = 'post' LIMIT 1",
        'PR2 积分付费文章'
    ));
    $seed_pax_id = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND post_type = 'post' LIMIT 1",
        'PR2 免登录付费文章'
    ));
    git_pay_test_assert($seed_pay_id && git_get_paid_points_price($seed_pay_id) === 10, 'seed points price');
    git_pay_test_assert($seed_pax_id && git_get_paid_price_cents($seed_pax_id) === 500, 'seed pax price');

    // Dedicated unit user and temp posts.
    $login = 'pr2unit_' . substr(md5((string) time()), 0, 8);
    $temp_user_id = wp_insert_user(array(
        'user_login' => $login,
        'user_pass' => wp_generate_password(20, false),
        'user_email' => $login . '@example.com',
        'display_name' => 'PR2 Unit User',
        'role' => 'subscriber',
    ));
    git_pay_test_assert(!is_wp_error($temp_user_id), 'unit user created');
    $temp_user_id = (int) $temp_user_id;

    $pay_post = git_pay_test_create_post('PR2 unit pay post', '[pay point="5"]UNIT PAID BODY</pay>');
    $created_posts[] = $pay_post;
    $other_pay_post = git_pay_test_create_post('PR2 unit pay post two', '[pay point="5"]UNIT PAID BODY TWO</pay>');
    $created_posts[] = $other_pay_post;
    $pax_post = git_pay_test_create_post('PR2 unit pax post', '[pax money="3"]UNIT PAX BODY</pax>');
    $created_posts[] = $pax_post;
    $secret_post = git_pay_test_create_post('PR2 unit secret post', '[secret pass="unitpass"]UNIT SECRET BODY[/secret]');
    $created_posts[] = $secret_post;
    $GLOBALS['post'] = get_post($secret_post);
    setup_postdata($GLOBALS['post']);
    do_shortcode(get_post($secret_post)->post_content);
    wp_reset_postdata();
    git_pay_test_assert(get_post_meta($secret_post, 'pass_content', true) === 'UNIT SECRET BODY', 'secret render stores pass_content');

    // Server-side price metadata and backfill.
    git_pay_test_assert((int) get_post_meta($pay_post, '_git_pay_points', true) === 5, 'points price meta saved');
    git_pay_test_assert((int) get_post_meta($pax_post, '_git_pax_price', true) === 300, 'pax price meta saved');
    delete_post_meta($pax_post, '_git_pax_price');
    git_pay_test_assert(git_get_paid_price_cents($pax_post) === 300, 'pax price backfilled on read');

    // Server-side price enforcement and way whitelist.
    git_pay_test_assert(git_pay_way_is_valid('') && git_pay_way_is_valid('0') && git_pay_way_is_valid('1'), 'way whitelist accepts empty/0/1');
    git_pay_test_assert(git_pay_way_is_valid('wechat') && git_pay_way_is_valid('alipay'), 'way whitelist accepts wechat/alipay');
    git_pay_test_assert(!git_pay_way_is_valid('paypal') && !git_pay_way_is_valid('ALIPAY') && !git_pay_way_is_valid(array('x')), 'way whitelist rejects others');
    $bad_way = git_pay_create_paid_content_order($pax_post, 'paypal');
    git_pay_test_assert(empty($bad_way['ok']) && $bad_way['code'] === 'invalid_input', 'way whitelist rejects bad way');
    $paid_order = git_pay_create_paid_content_order($pax_post, '');
    git_pay_test_assert(!empty($paid_order['ok']), 'paid content order created');
    $created_orders[] = $paid_order['order_id'];
    git_pay_test_assert((int) git_pay_order_get($paid_order['order_id'])['amount'] === 300, 'order uses server-side price');

    // Duplicate paid-block rejection.
    $dup_pax = git_pay_test_create_post('PR2 unit duplicate pax', '[pax money="1"]a[/pax][pax money="2"]b[/pax]');
    $created_posts[] = $dup_pax;
    git_pay_test_assert(get_post_meta($dup_pax, '_git_pax_price', true) === '', 'duplicate pax price meta skipped');
    git_pay_test_assert(get_transient('git_pay_config_warning_' . $dup_pax), 'duplicate pax admin warning stored');
    $dup_pax_order = git_pay_create_paid_content_order($dup_pax, '');
    git_pay_test_assert(empty($dup_pax_order['ok']) && $dup_pax_order['code'] === 'invalid_config', 'duplicate pax payment rejected');

    $dup_pay = git_pay_test_create_post('PR2 unit duplicate pay', '[pay point="1"]a[/pay][pay point="2"]b[/pay]');
    $created_posts[] = $dup_pay;
    git_pay_test_assert(get_post_meta($dup_pay, '_git_pay_points', true) === '', 'duplicate pay price meta skipped');
    git_pay_test_reset_points($temp_user_id, 100);
    $dup_buy = git_pay_purchase_post_with_points($temp_user_id, $dup_pay);
    git_pay_test_assert(empty($dup_buy['ok']) && $dup_buy['code'] === 'invalid_config', 'duplicate pay purchase rejected');
    git_pay_test_assert((int) Points::get_user_total_points($temp_user_id, POINTS_STATUS_ACCEPTED) === 100, 'duplicate pay did not charge');

    // Duplicate secret rejection and admin warning.
    $dup_secret = git_pay_test_create_post('PR2 unit duplicate secret', '[secret pass="a"]one[/secret][secret pass="b"]two[/secret]');
    $created_posts[] = $dup_secret;
    update_post_meta($dup_secret, 'pass_content', 'KEEP ORIGINAL');
    git_pay_test_assert(get_post_meta($dup_secret, '_git_pass_password_hash', true) === '', 'duplicate secret password meta skipped');
    git_pay_test_assert(get_transient('git_pay_config_warning_' . $dup_secret), 'duplicate secret admin warning stored');
    git_pay_test_assert(git_verify_post_password($dup_secret, 'a') === false, 'duplicate secret unlock rejected');
    wp_set_current_user(1);
    $GLOBALS['post'] = get_post($dup_secret);
    setup_postdata($GLOBALS['post']);
    $dup_secret_html = do_shortcode(get_post($dup_secret)->post_content);
    wp_reset_postdata();
    wp_set_current_user(0);
    git_pay_test_assert(strpos($dup_secret_html, '只支持一个') !== false, 'duplicate secret admin warning rendered');
    git_pay_test_assert(get_post_meta($dup_secret, 'pass_content', true) === 'KEEP ORIGINAL', 'duplicate secret did not overwrite pass_content');

    // Token lifecycle, expiry, one-time consumption, and reissue.
    $pending_order = git_pay_order_create(array(
        'order_type' => 'paid_content',
        'post_id' => $pax_post,
        'amount' => 300,
        'status' => 'pending',
        'expires_at' => gmdate('Y-m-d H:i:s', time() + 1800),
    ));
    git_pay_test_assert($pending_order !== false, 'pending order created');
    $created_orders[] = $pending_order;
    git_pay_test_assert(git_pay_order_issue_token($pending_order, $pax_post) === false, 'pending order token rejected');
    git_pay_test_assert(git_pay_order_issue_token($pending_order, $other_pay_post) === false, 'mismatched post token rejected');
    git_pay_order_update($pending_order, array('status' => 'paid'));
    $token = git_pay_order_issue_token($pending_order, $pax_post);
    git_pay_test_assert(is_string($token) && $token !== '', 'paid order token issued');
    git_pay_test_assert(git_pay_order_validate_token($pending_order, $pax_post, $token) === true, 'token validates once');
    git_pay_test_assert(git_pay_order_validate_token($pending_order, $pax_post, $token) === false, 'token is one-time');
    $token2 = git_pay_order_issue_token($pending_order, $pax_post);
    git_pay_order_update($pending_order, array('token_expires_at' => gmdate('Y-m-d H:i:s', time() - 10)));
    git_pay_test_assert(git_pay_order_validate_token($pending_order, $pax_post, $token2) === false, 'expired token rejected');
    $token3 = git_pay_order_issue_token($pending_order, $pax_post);
    git_pay_test_assert(is_string($token3) && $token3 !== '' && $token3 !== $token2, 'token reissued after expiry');
    git_pay_test_assert(git_pay_order_validate_token($pending_order, $pax_post, $token3) === true, 'reissued token validates');
    git_pay_test_assert(git_pay_order_validate_token($pending_order, $pax_post, $token2) === false, 'old token invalid after reissue');

    // Token reissue endpoint rejects pending and rate limits.
    $anon_nonce = wp_create_nonce('git_pay_nonce');
    $pending_for_add = git_pay_order_create(array(
        'order_type' => 'paid_content',
        'post_id' => $pax_post,
        'amount' => 300,
        'status' => 'pending',
        'expires_at' => gmdate('Y-m-d H:i:s', time() + 1800),
    ));
    $created_orders[] = $pending_for_add;
    $add_pending = git_pay_test_http('/wp-admin/admin-ajax.php', array(
        'action' => 'addcode',
        'id' => $pax_post,
        'order_id' => $pending_for_add,
        'nonce' => $anon_nonce,
    ));
    git_pay_test_assert($add_pending['status'] === 403, 'addcode rejects pending order');
    $_SERVER['REMOTE_ADDR'] = '203.0.113.50';
    for ($i = 0; $i < 10; $i++) {
        git_pay_rate_hit('addcode', $pax_post, $pending_for_add);
    }
    git_pay_test_assert(git_pay_rate_is_limited('addcode', $pax_post, $pending_for_add), 'addcode rate limit triggers');
    git_pay_rate_reset('addcode', $pax_post, $pending_for_add);

    // Token issuance rate limit via HTTP.
    git_pay_order_update($paid_order['order_id'], array('status' => 'paid'));
    $paid_add = git_pay_test_http('/wp-admin/admin-ajax.php', array(
        'action' => 'addcode',
        'id' => $pax_post,
        'order_id' => $paid_order['order_id'],
        'nonce' => $anon_nonce,
    ));
    git_pay_test_assert($paid_add['status'] === 200, 'paid order addcode succeeds');
    $paid_add_json = json_decode($paid_add['body'], true);
    git_pay_test_assert(!empty($paid_add_json['success']) && !empty($paid_add_json['data']['token']), 'addcode JSON token contract');

    // Legacy code order rows and independent tokens.
    $legacy_post = git_pay_test_create_post('PR2 unit legacy post', 'legacy body');
    $created_posts[] = $legacy_post;
    update_post_meta($legacy_post, 'pay_log', 'legacy-one,legacy-two');
    $legacy_one = git_legacy_order_for_code($legacy_post, 'legacy-one');
    $legacy_one_again = git_legacy_order_for_code($legacy_post, 'legacy-one');
    $legacy_two = git_legacy_order_for_code($legacy_post, 'legacy-two');
    git_pay_test_assert($legacy_one && $legacy_one_again && $legacy_one['order_id'] === $legacy_one_again['order_id'], 'same legacy code reuses row');
    git_pay_test_assert($legacy_two && $legacy_two['order_id'] !== $legacy_one['order_id'], 'different legacy codes keep independent rows');
    $legacy_token_one = git_pay_order_set_token($legacy_one['order_id']);
    $legacy_token_two = git_pay_order_set_token($legacy_two['order_id']);
    git_pay_test_assert(git_pay_order_validate_token($legacy_one['order_id'], $legacy_post, $legacy_token_one) === true, 'legacy token one validates');
    git_pay_test_assert(git_pay_order_validate_token($legacy_two['order_id'], $legacy_post, $legacy_token_two) === true, 'legacy token two independent');

    // Concurrent legacy code validation creates exactly one row.
    $race_post = git_pay_test_create_post('PR2 unit legacy race', 'race body');
    $created_posts[] = $race_post;
    update_post_meta($race_post, 'pay_log', 'race-code');
    $race_requests = array();
    for ($i = 0; $i < 5; $i++) {
        $race_requests[$i] = array(
            'path' => '/wp-admin/admin-ajax.php',
            'post' => array(
                'action' => 'check_code',
                'id' => $race_post,
                'code' => 'race-code',
                'nonce' => $anon_nonce,
            ),
        );
    }
    $race_responses = git_pay_test_http_multi($race_requests);
    foreach ($race_responses as $response) {
        $decoded = json_decode($response['body'], true);
        git_pay_test_assert($response['status'] === 200 && !empty($decoded['success']), 'concurrent check_code succeeds: ' . $response['body']);
    }
    $race_hash = hash_hmac('sha256', 'race-code', wp_salt('auth'));
    $race_rows = (int) $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$table} WHERE post_id = %d AND legacy_code_hash = %s",
        $race_post,
        $race_hash
    ));
    git_pay_test_assert($race_rows === 1, 'concurrent legacy validation creates one row');

    // Anonymous denial and nonce denial through HTTP.
    $anon_get = git_pay_test_http('/wp-admin/admin-ajax.php', array(
        'action' => 'getcontent',
        'id' => $pax_post,
        'nonce' => $anon_nonce,
    ));
    git_pay_test_assert($anon_get['status'] === 403 || trim($anon_get['body']) === '0' || trim($anon_get['body']) === '', 'anonymous getcontent denied');
    git_pay_test_assert(strpos($anon_get['body'], 'UNIT PAX BODY') === false, 'anonymous getcontent leaks no content');

    $pay_log_before = (string) get_post_meta($pax_post, 'pay_log', true);
    $anon_add = git_pay_test_http('/wp-admin/admin-ajax.php', array(
        'action' => 'addcode',
        'id' => $pax_post,
        'order_id' => 'G000000000000000000000000',
        'nonce' => $anon_nonce,
    ));
    git_pay_test_assert($anon_add['status'] === 403, 'anonymous addcode rejected');
    git_pay_test_assert((string) get_post_meta($pax_post, 'pay_log', true) === $pay_log_before, 'anonymous addcode leaves pay_log unchanged');

    $bad_nonce = git_pay_test_http('/wp-admin/admin-ajax.php', array(
        'action' => 'addcode',
        'id' => $pax_post,
        'order_id' => $paid_order['order_id'],
        'nonce' => 'badnonce',
    ));
    git_pay_test_assert($bad_nonce['status'] === 403 && strpos($bad_nonce['body'], 'invalid_nonce') !== false, 'nonce denial enforced');
    $anon_buy = git_pay_test_http('/wp-admin/admin-ajax.php', array(
        'action' => 'pay_buy',
        'id' => $pay_post,
        'nonce' => $anon_nonce,
    ));
    git_pay_test_assert($anon_buy['status'] === 400 || $anon_buy['status'] === 403, 'anonymous pay_buy denied');
    git_pay_test_assert(trim($anon_buy['body']) === '0' || strpos($anon_buy['body'], 'login_required') !== false, 'anonymous pay_buy returns no content');

    // checkpayjs pending/expired/mismatched order handling.
    $check_pending_order = git_pay_order_create(array(
        'order_type' => 'paid_content',
        'post_id' => $pax_post,
        'amount' => 300,
        'status' => 'pending',
        'expires_at' => gmdate('Y-m-d H:i:s', time() + 1800),
    ));
    $created_orders[] = $check_pending_order;
    $check_pending = git_pay_test_http('/wp-admin/admin-ajax.php', array(
        'action' => 'checkpayjs',
        'id' => $pax_post,
        'orderid' => $check_pending_order,
        'nonce' => $anon_nonce,
    ));
    git_pay_test_assert(in_array($check_pending['status'], array(402, 403, 410), true), 'unpaid order rejected by checkpayjs status=' . $check_pending['status'] . ' body=' . $check_pending['body']);
    $expired_pending = git_pay_order_create(array(
        'order_type' => 'paid_content',
        'post_id' => $pax_post,
        'amount' => 300,
        'status' => 'pending',
        'expires_at' => gmdate('Y-m-d H:i:s', time() - 60),
    ));
    $created_orders[] = $expired_pending;
    $check_expired = git_pay_test_http('/wp-admin/admin-ajax.php', array(
        'action' => 'checkpayjs',
        'id' => $pax_post,
        'orderid' => $expired_pending,
        'nonce' => $anon_nonce,
    ));
    git_pay_test_assert($check_expired['status'] === 410, 'expired pending order rejected by checkpayjs');
    $check_mismatch = git_pay_test_http('/wp-admin/admin-ajax.php', array(
        'action' => 'checkpayjs',
        'id' => $other_pay_post,
        'orderid' => $check_pending_order,
        'nonce' => $anon_nonce,
    ));
    git_pay_test_assert($check_mismatch['status'] === 403, 'mismatched post rejected by checkpayjs');

    // Stale pending cleanup.
    $cleanup_expired = git_pay_order_create(array(
        'order_type' => 'paid_content',
        'post_id' => $pax_post,
        'amount' => 300,
        'status' => 'pending',
        'expires_at' => gmdate('Y-m-d H:i:s', time() - 120),
    ));
    $created_orders[] = $cleanup_expired;
    $cleanup_future = git_pay_order_create(array(
        'order_type' => 'paid_content',
        'post_id' => $pax_post,
        'amount' => 300,
        'status' => 'pending',
        'expires_at' => gmdate('Y-m-d H:i:s', time() + 1800),
    ));
    $created_orders[] = $cleanup_future;
    $cleaned = git_pay_orders_cleanup();
    git_pay_test_assert($cleaned >= 1, 'stale pending cleanup count');
    git_pay_test_assert(git_pay_order_get($cleanup_expired)['status'] === 'failed', 'expired pending marked failed');
    git_pay_test_assert(git_pay_order_get($cleanup_future)['status'] === 'pending', 'future pending untouched');
    $cleanup_option = get_option('git_pay_orders_last_cleanup');
    git_pay_test_assert(is_array($cleanup_option) && (int) $cleanup_option['count'] === $cleaned && !empty($cleanup_option['time']), 'cleanup count recorded');

    // Points purchase: exact post binding, duplicate no-op, duplicate post charge, non-negative balance.
    git_pay_test_reset_points($temp_user_id, 20);
    $buy1 = git_pay_purchase_post_with_points($temp_user_id, $pay_post);
    git_pay_test_assert(!empty($buy1['ok']) && $buy1['already_purchased'] === false, 'first purchase succeeds');
    git_pay_test_assert((int) Points::get_user_total_points($temp_user_id, POINTS_STATUS_ACCEPTED) === 15, 'balance debited by price');
    git_pay_test_assert(git_user_has_paid_post($temp_user_id, $pay_post) === true, 'purchase is post-bound positive');
    git_pay_test_assert(git_user_has_paid_post($temp_user_id, $other_pay_post) === false, 'purchase does not unlock other post');
    $buy2 = git_pay_purchase_post_with_points($temp_user_id, $pay_post);
    git_pay_test_assert(!empty($buy2['ok']) && $buy2['already_purchased'] === true, 'duplicate purchase no-op');
    git_pay_test_assert((int) Points::get_user_total_points($temp_user_id, POINTS_STATUS_ACCEPTED) === 15, 'duplicate purchase does not charge');
    git_pay_test_assert(git_pay_test_points_rows($temp_user_id, (string) $pay_post) === 1, 'one purchase ledger row');
    $buy_other = git_pay_purchase_post_with_points($temp_user_id, $other_pay_post);
    git_pay_test_assert(!empty($buy_other['ok']) && (int) Points::get_user_total_points($temp_user_id, POINTS_STATUS_ACCEPTED) === 10, 'other post charges separately');
    git_pay_test_reset_points($temp_user_id, 3);
    $buy_insufficient = git_pay_purchase_post_with_points($temp_user_id, $pay_post);
    git_pay_test_assert(empty($buy_insufficient['ok']) && $buy_insufficient['code'] === 'insufficient_points', 'insufficient points rejected');
    git_pay_test_assert((int) Points::get_user_total_points($temp_user_id, POINTS_STATUS_ACCEPTED) === 3, 'balance unchanged when insufficient');
    git_pay_test_assert((int) Points::get_user_total_points($temp_user_id, POINTS_STATUS_ACCEPTED) >= 0, 'balance not negative');

    // Payjs signature hardening.
    if (!class_exists('Payjs')) {
        require_once get_template_directory() . '/modules/lib/Payjs.php';
    }
    $payjs = new Payjs(array('mchid' => 'test_mchid', 'key' => 'test_secret'));
    $signed = $payjs->sign(array('out_trade_no' => 'G123', 'total_fee' => 100));
    git_pay_test_assert($payjs->checkSign($signed) === true, 'valid signature accepted');
    $invalid = $signed;
    $invalid['sign'] = 'BAD';
    git_pay_test_assert($payjs->checkSign($invalid) === false, 'invalid signature rejected');
    unset($invalid['sign']);
    git_pay_test_assert($payjs->checkSign($invalid) === false, 'missing signature rejected');
    $array_sign = $signed;
    $array_sign['sign'] = array('x');
    git_pay_test_assert($payjs->checkSign($array_sign) === false, 'non-string signature rejected');
    git_pay_test_assert((bool) wp_next_scheduled('git_pay_orders_cleanup_hook'), 'cleanup cron scheduled');

    // Invalid or missing signatures are rejected at push.php before order or points changes.
    git_pay_test_reset_points($temp_user_id, 0);
    $sig_order = git_pay_order_create(array(
        'order_type' => 'recharge',
        'user_id' => $temp_user_id,
        'amount' => 100,
        'status' => 'pending',
        'expires_at' => gmdate('Y-m-d H:i:s', time() + 1800),
    ));
    $created_orders[] = $sig_order;
    $bad_sign_push = git_pay_test_http('/wp-content/themes/Git-alpha/modules/push.php', array(
        'return_code' => '1',
        'out_trade_no' => $sig_order,
        'total_fee' => '100',
        'attach' => (string) $temp_user_id,
        'mchid' => 'test_mchid',
        'sign' => 'BADSIGN',
    ));
    git_pay_test_assert(strpos($bad_sign_push['body'], '验签失败') !== false, 'invalid signature rejected by push endpoint');
    git_pay_test_assert(git_pay_order_get($sig_order)['status'] === 'pending', 'invalid signature leaves order pending');
    git_pay_test_assert((int) Points::get_user_total_points($temp_user_id, POINTS_STATUS_ACCEPTED) === 0, 'invalid signature adds no points');
    $missing_sign_push = git_pay_test_http('/wp-content/themes/Git-alpha/modules/push.php', array(
        'return_code' => '1',
        'out_trade_no' => $sig_order,
        'total_fee' => '100',
        'attach' => (string) $temp_user_id,
        'mchid' => 'test_mchid',
    ));
    git_pay_test_assert(strpos($missing_sign_push['body'], '验签失败') !== false, 'missing signature rejected by push endpoint');
    git_pay_test_assert(git_pay_order_get($sig_order)['status'] === 'pending', 'missing signature leaves order pending');

    // Callback validation, amount mismatch, transaction rollback and retry, duplicate idempotency, late payment.
    git_pay_test_reset_points($temp_user_id, 0);
    $rate = (float) git_get_option('git_chongzhi_dh');
    $expected_points = (100 / 100) * $rate;

    $bad_code_order = git_pay_order_create(array(
        'order_type' => 'recharge',
        'user_id' => $temp_user_id,
        'amount' => 100,
        'status' => 'pending',
        'expires_at' => gmdate('Y-m-d H:i:s', time() + 1800),
    ));
    $created_orders[] = $bad_code_order;
    $res = git_pay_process_verified_callback(array('return_code' => '0', 'out_trade_no' => $bad_code_order, 'total_fee' => '100', 'attach' => (string) $temp_user_id));
    git_pay_test_assert($res === 'failed' && git_pay_order_get($bad_code_order)['status'] === 'pending', 'return_code 0 rejected');
    $res = git_pay_process_verified_callback(array('return_code' => '1', 'out_trade_no' => $bad_code_order, 'total_fee' => '99', 'attach' => (string) $temp_user_id));
    git_pay_test_assert($res === 'failed' && git_pay_order_get($bad_code_order)['status'] === 'pending', 'amount mismatch rejected');
    $res = git_pay_process_verified_callback(array('return_code' => '1', 'out_trade_no' => $bad_code_order, 'total_fee' => '100', 'attach' => (string) ($temp_user_id + 1000)));
    git_pay_test_assert($res === 'failed' && git_pay_order_get($bad_code_order)['status'] === 'pending', 'attach mismatch rejected');
    git_pay_test_assert((int) Points::get_user_total_points($temp_user_id, POINTS_STATUS_ACCEPTED) === 0, 'rejected callback adds no points');

    $dup_callback_order = git_pay_order_create(array(
        'order_type' => 'recharge',
        'user_id' => $temp_user_id,
        'amount' => 100,
        'status' => 'pending',
        'expires_at' => gmdate('Y-m-d H:i:s', time() + 1800),
    ));
    $created_orders[] = $dup_callback_order;
    $cb = array('return_code' => '1', 'out_trade_no' => $dup_callback_order, 'total_fee' => '100', 'attach' => (string) $temp_user_id);
    git_pay_test_assert(git_pay_process_verified_callback($cb) === 'success', 'callback first success');
    git_pay_test_assert(git_pay_process_verified_callback($cb) === 'success', 'callback duplicate success');
    git_pay_test_assert(git_pay_order_get($dup_callback_order)['status'] === 'paid', 'order paid once');
    git_pay_test_assert(git_pay_test_points_rows($temp_user_id, $dup_callback_order) === 1, 'duplicate callback inserts one points row');
    git_pay_test_assert(abs((float) Points::get_user_total_points($temp_user_id, POINTS_STATUS_ACCEPTED) - $expected_points) < 0.0001, 'duplicate callback credits once');

    // Late payment for expired pending order.
    git_pay_test_reset_points($temp_user_id, 0);
    $late_order = git_pay_order_create(array(
        'order_type' => 'recharge',
        'user_id' => $temp_user_id,
        'amount' => 100,
        'status' => 'pending',
        'expires_at' => gmdate('Y-m-d H:i:s', time() - 120),
    ));
    $created_orders[] = $late_order;
    git_pay_test_assert(git_pay_process_verified_callback(array('return_code' => '1', 'out_trade_no' => $late_order, 'total_fee' => '100', 'attach' => (string) $temp_user_id)) === 'success', 'late callback accepted');
    git_pay_test_assert(git_pay_order_get($late_order)['status'] === 'paid', 'late order marked paid');
    git_pay_test_assert(git_pay_test_points_rows($temp_user_id, $late_order) === 1, 'late callback credits points');

    // Failed-but-unpaid order valid callback accepted.
    git_pay_test_reset_points($temp_user_id, 0);
    $failed_order = git_pay_order_create(array(
        'order_type' => 'recharge',
        'user_id' => $temp_user_id,
        'amount' => 100,
        'status' => 'failed',
        'expires_at' => gmdate('Y-m-d H:i:s', time() - 120),
    ));
    $created_orders[] = $failed_order;
    git_pay_test_assert(git_pay_process_verified_callback(array('return_code' => '1', 'out_trade_no' => $failed_order, 'total_fee' => '100', 'attach' => (string) $temp_user_id)) === 'success', 'failed unpaid order accepted on valid callback');
    git_pay_test_assert(git_pay_order_get($failed_order)['status'] === 'paid', 'failed order transitioned paid');

    // Rollback and retry with missing user then fixed user.
    git_pay_test_reset_points($temp_user_id, 0);
    $missing_user_id = 99999999;
    $rollback_order = git_pay_order_create(array(
        'order_type' => 'recharge',
        'user_id' => $missing_user_id,
        'amount' => 100,
        'status' => 'pending',
        'expires_at' => gmdate('Y-m-d H:i:s', time() + 1800),
    ));
    $created_orders[] = $rollback_order;
    $rollback_result = git_pay_process_verified_callback(array('return_code' => '1', 'out_trade_no' => $rollback_order, 'total_fee' => '100', 'attach' => (string) $missing_user_id));
    git_pay_test_assert($rollback_result === 'failed', 'missing user rollback triggers failure');
    git_pay_test_assert(git_pay_order_get($rollback_order)['status'] === 'pending', 'rollback restores pending status');
    git_pay_test_assert(git_pay_test_points_rows($missing_user_id, $rollback_order) === 0, 'rollback removes inserted points row');
    git_pay_order_update($rollback_order, array('user_id' => $temp_user_id));
    $retry_result = git_pay_process_verified_callback(array('return_code' => '1', 'out_trade_no' => $rollback_order, 'total_fee' => '100', 'attach' => (string) $temp_user_id));
    git_pay_test_assert($retry_result === 'success', 'callback retry succeeds after rollback');
    git_pay_test_assert(git_pay_order_get($rollback_order)['status'] === 'paid', 'retry marks order paid');
    git_pay_test_assert(git_pay_test_points_rows($temp_user_id, $rollback_order) === 1, 'retry inserts one points row');

    // Password metadata, cookie signing, HTTP pass_view, forged pass_ok rejection.
    git_pay_test_assert(git_verify_post_password($secret_post, 'unitpass') === true, 'per-post password verifies');
    git_pay_test_assert(git_verify_post_password($secret_post, 'wrong') === false, 'wrong per-post password rejected');
    $cookie_name = git_pass_cookie_name($secret_post);
    git_pay_test_assert((bool) preg_match('/^git_pass_[0-9a-f]{16}$/', $cookie_name), 'cookie name has post hash');
    $cookie_value = git_make_pass_cookie_value($secret_post);
    git_pay_test_assert((bool) preg_match('/^[A-Za-z0-9_-]+$/', $cookie_value), 'cookie value is URL-safe base64');
    $decoded_cookie = git_base64url_decode($cookie_value);
    $cookie_parts = explode('|', $decoded_cookie);
    git_pay_test_assert(count($cookie_parts) === 3 && (int) $cookie_parts[0] === $secret_post, 'cookie payload format');
    git_pay_test_assert(((int) $cookie_parts[1] - time()) > 6 * DAY_IN_SECONDS && ((int) $cookie_parts[1] - time()) <= 7 * DAY_IN_SECONDS, 'cookie expiry is 7 days');
    $_COOKIE[$cookie_name] = $cookie_value;
    git_pay_test_assert(git_verify_pass_cookie($secret_post) === true, 'signed cookie verifies');
    $_COOKIE[$cookie_name] = $cookie_value . 'x';
    git_pay_test_assert(git_verify_pass_cookie($secret_post) === false, 'tampered cookie rejected');
    $_COOKIE[$cookie_name] = git_make_pass_cookie_value($secret_post, time() - 10);
    git_pay_test_assert(git_verify_pass_cookie($secret_post) === false, 'expired cookie rejected');
    $_COOKIE[$cookie_name] = git_make_pass_cookie_value($other_pay_post);
    git_pay_test_assert(git_verify_pass_cookie($secret_post) === false, 'cookie bound to wrong post rejected');
    unset($_COOKIE[$cookie_name]);

    $pass_nonce = wp_create_nonce('git_pass_view');
    $wrong_pass = git_pay_test_http('/wp-admin/admin-ajax.php', array(
        'action' => 'pass_view',
        'id' => $secret_post,
        'pass' => 'wrong',
        'nonce' => $pass_nonce,
    ), array('Cookie: pass_ok=10086'));
    git_pay_test_assert($wrong_pass['status'] === 403, 'wrong password with forged pass_ok cookie rejected');
    $right_pass = git_pay_test_http('/wp-admin/admin-ajax.php', array(
        'action' => 'pass_view',
        'id' => $secret_post,
        'pass' => 'unitpass',
        'nonce' => $pass_nonce,
    ));
    git_pay_test_assert($right_pass['status'] === 200 && strpos($right_pass['body'], 'UNIT SECRET BODY') !== false, 'correct password unlocks content');
    git_pay_test_assert(preg_match('/Set-Cookie:\s*' . preg_quote($cookie_name, '/') . '=([^;]+)/i', $right_pass['headers'], $matches) === 1, 'pass_view sets post cookie');
    git_pay_test_assert(stripos($right_pass['headers'], 'HttpOnly') !== false, 'pass cookie is HttpOnly');
    git_pay_test_assert(stripos($right_pass['headers'], 'SameSite=Lax') !== false, 'pass cookie is SameSite Lax');
    $set_cookie_value = $matches[1];
    git_pay_test_assert((bool) preg_match('/^[A-Za-z0-9_-]+$/', $set_cookie_value), 'set cookie value URL-safe');
    $_COOKIE[$cookie_name] = $set_cookie_value;
    git_pay_test_assert(git_verify_pass_cookie($secret_post) === true, 'server issued cookie verifies');
    unset($_COOKIE[$cookie_name]);

    // e_secret rendering: forged pass_ok cookie still prompts, signed cookie unlocks.
    wp_set_current_user(0);
    $GLOBALS['post'] = get_post($secret_post);
    setup_postdata($GLOBALS['post']);
    $_COOKIE['pass_ok'] = '10086';
    $forged_html = do_shortcode(get_post($secret_post)->post_content);
    git_pay_test_assert(strpos($forged_html, 'UNIT SECRET BODY') === false, 'forged pass_ok cookie does not unlock');
    git_pay_test_assert(strpos($forged_html, 'verifycode') !== false, 'forged cookie still shows prompt');
    $_COOKIE[$cookie_name] = $set_cookie_value;
    $unlocked_html = do_shortcode(get_post($secret_post)->post_content);
    git_pay_test_assert(strpos($unlocked_html, 'UNIT SECRET BODY') !== false, 'signed cookie unlocks secret content');
    unset($_COOKIE[$cookie_name], $_COOKIE['pass_ok']);
    wp_reset_postdata();

    // Paid count must not count an empty pay_log as one.
    $empty_log_post = git_pay_test_create_post('PR2 unit empty pay log', '[pax money="2"]body</pax]');
    $created_posts[] = $empty_log_post;
    git_pay_test_assert(git_get_paid_content_count($empty_log_post) === 0, 'empty pay_log counts zero');
    update_post_meta($empty_log_post, 'pay_log', 'a,b');
    git_pay_test_assert(git_get_paid_content_count($empty_log_post) === 2, 'non-empty pay_log counts entries');
} catch (Throwable $e) {
    $failure = $e->getMessage();
} finally {
    $_COOKIE = $original_cookie;
    wp_set_current_user($original_user);
    if ($original_remote_addr === null) {
        unset($_SERVER['REMOTE_ADDR']);
    } else {
        $_SERVER['REMOTE_ADDR'] = $original_remote_addr;
    }
    global $wpdb;
    if (git_pay_orders_table_exists()) {
        foreach (array_unique($created_orders) as $cleanup_order) {
            if ($cleanup_order) {
                $wpdb->delete(git_pay_orders_table(), array('order_id' => $cleanup_order));
            }
        }
        foreach ($created_posts as $post_id) {
            $wpdb->delete(git_pay_orders_table(), array('post_id' => $post_id));
        }
    }
    if ($temp_user_id) {
        $table = git_pay_test_points_table();
        $wpdb->delete($table, array('user_id' => $temp_user_id));
        if (!function_exists('wp_delete_user')) {
            require_once ABSPATH . 'wp-admin/includes/user.php';
        }
        wp_delete_user($temp_user_id);
    }
    foreach ($created_posts as $post_id) {
        wp_delete_post($post_id, true);
    }
}

if ($failure !== null) {
    fwrite(STDERR, "test-payments failed: {$failure}\n");
    exit(1);
}
echo "test-payments: ok\n";
