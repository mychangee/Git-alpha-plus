<?php

function git_weauth_test_assert($condition, $message) {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function git_weauth_test_base_url() {
    return getenv('GIT_TEST_BASE_URL') ?: 'http://wordpress';
}

function git_weauth_test_http($path, $post = null, $headers = array(), $raw_body = null) {
    $ch = curl_init(git_weauth_test_base_url() . $path);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    if ($headers) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    if ($raw_body !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $raw_body);
    } elseif ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, is_array($post) ? http_build_query($post) : $post);
    }
    $raw = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $header_size = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $error = curl_error($ch);
    curl_close($ch);
    if ($raw === false) {
        throw new RuntimeException('HTTP request failed: ' . $error);
    }
    wp_cache_flush();
    return array(
        'status' => $status,
        'headers' => substr($raw, 0, $header_size),
        'body' => substr($raw, $header_size),
    );
}

function git_weauth_test_sign_query($token, $timestamp = null, $nonce = null) {
    $timestamp = $timestamp === null ? (string) time() : (string) $timestamp;
    $nonce = $nonce === null ? bin2hex(random_bytes(6)) : (string) $nonce;
    $parts = array($token, $timestamp, $nonce);
    sort($parts, SORT_STRING);
    return array(
        'signature' => sha1(implode('', $parts)),
        'timestamp' => $timestamp,
        'nonce' => $nonce,
    );
}

function git_weauth_test_xml($openid, $content, $msg_id, $to_user = 'gh_test') {
    return '<xml><ToUserName><![CDATA[' . $to_user . ']]></ToUserName><FromUserName><![CDATA[' . $openid . ']]></FromUserName><CreateTime>' . time() . '</CreateTime><MsgType><![CDATA[text]]></MsgType><Content><![CDATA[' . $content . ']]></Content><MsgId>' . $msg_id . '</MsgId></xml>';
}

function git_weauth_test_send_callback($token, $xml, $timestamp = null, $nonce = null, $extra_query = array()) {
    $query = git_weauth_test_sign_query($token, $timestamp, $nonce);
    if ($extra_query) {
        $query = array_merge($query, $extra_query);
    }
    $path = '/weauth-callback/?' . http_build_query($query);
    return git_weauth_test_http($path, null, array('Content-Type: text/xml; charset=UTF-8'), $xml);
}

function git_weauth_test_nonceless_session_count($openid) {
    $users = get_users(array('meta_key' => 'wx_openid', 'meta_value' => $openid));
    return is_wp_error($users) ? 0 : count($users);
}

$fixture = json_decode(file_get_contents(__DIR__ . '/fixtures/weauth-callback.json'), true);
$token = $fixture['test_config']['token'];
$fixture_openid = $fixture['test_config']['openid'];
$original_user = get_current_user_id();
$original_cookie = $_COOKIE;
$original_remote = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : null;
$created_user_ids = array();
$temp_email_user_id = 0;
$temp_email = '';
$failure = null;

try {
    git_weauth_test_assert(is_array($fixture) && !empty($token), 'weauth fixture loaded');
    $options = get_option('git_options_setup', array());
    git_weauth_test_assert(is_array($options) && isset($options['git_weauth_oauth']), 'weauth options seeded');
    git_weauth_test_assert(isset($options['git_weauth_mp_token']) && $options['git_weauth_mp_token'] === $token, 'fixture token matches seed option');
    git_weauth_test_assert(isset($options['git_mp_qr']) && strpos($options['git_mp_qr'], 'data:image/') === 0, 'fixture QR seeded');
    git_weauth_test_assert((int) git_page_id('weauth') > 0, 'weauth page exists');
    git_weauth_test_assert(get_post_meta(git_page_id('weauth'), '_wp_page_template', true) === 'pages/weauth.php', 'weauth page template set');

    git_weauth_test_assert(!function_exists('get_weauth_qr'), 'old get_weauth_qr removed');
    git_weauth_test_assert(!function_exists('get_weauth_token'), 'old get_weauth_token removed');
    git_weauth_test_assert(!function_exists('weauth_oauth'), 'old weauth_oauth removed');
    git_weauth_test_assert(!has_action('init', 'weauth_oauth_init'), 'old weauth init callback removed');
    git_weauth_test_assert(!has_action('wp_ajax_nopriv_weauth_qr_gen'), 'old QR endpoint removed');

    // Signature and timestamp checks.
    $q = git_weauth_test_sign_query($token, '1700000000', 'nonce01');
    git_weauth_test_assert(git_weauth_check_signature($token, '1700000000', 'nonce01', $q['signature']) === true, 'valid WeChat signature accepted');
    git_weauth_test_assert(git_weauth_check_signature($token, '1700000000', 'nonce01', 'bad') === false, 'invalid WeChat signature rejected');
    git_weauth_test_assert(git_weauth_check_signature($token, '', 'nonce01', $q['signature']) === false, 'missing timestamp rejected');
    git_weauth_test_assert(git_weauth_check_signature('', '1700000000', 'nonce01', $q['signature']) === false, 'missing token rejected');

    // URL verification GET.
    $get_query = git_weauth_test_sign_query($token);
    $get_query['echostr'] = 'echo_verify_' . bin2hex(random_bytes(4));
    $get_res = git_weauth_test_http('/weauth-callback/?' . http_build_query($get_query));
    git_weauth_test_assert($get_res['status'] === 200 && $get_res['body'] === $get_query['echostr'], 'GET verification echoes echostr');
    $bad_get = $get_query;
    $bad_get['signature'] = str_repeat('0', 40);
    $bad_get_res = git_weauth_test_http('/weauth-callback/?' . http_build_query($bad_get));
    git_weauth_test_assert($bad_get_res['status'] === 403, 'GET verification rejects bad signature');

    // Session ticket and code shape.
    git_pay_rate_reset('weauth_session', 0, '');
    $session = git_weauth_issue_login_session();
    git_weauth_test_assert(!empty($session['code']) && !empty($session['ticket']), 'login session issued');
    git_weauth_test_assert((bool) preg_match('/^[0-9a-f]{32}$/', $session['ticket']), 'browser ticket is 32 hex');
    git_weauth_test_assert((bool) preg_match('/^[A-HJ-NP-Z2-9]{8}$/', $session['code']), 'login code shape is 8 uppercase alnum');
    $ticket = $session['ticket'];
    $sid_hash = hash('sha256', $ticket);
    $session_data = get_transient('git_weauth_sid_' . $sid_hash);
    git_weauth_test_assert(is_array($session_data) && $session_data['status'] === 'pending', 'session transient pending');
    git_weauth_test_assert(get_transient('git_weauth_code_' . git_weauth_code_hash($session['code'])) === $sid_hash, 'code transient maps to session hash');
    $_COOKIE[git_weauth_session_cookie_name()] = $ticket;
    $current = git_weauth_current_session();
    git_weauth_test_assert($current && $current['hash'] === $sid_hash, 'session cookie resolves current session');
    unset($_COOKIE[git_weauth_session_cookie_name()]);

    // Invalid callbacks leave pending session unchanged.
    $bad_sig_res = git_weauth_test_send_callback('wrong_token', git_weauth_test_xml($fixture_openid, $session['code'], '2000000000000001'));
    git_weauth_test_assert($bad_sig_res['status'] === 403, 'POST callback rejects invalid signature');
    git_weauth_test_assert((get_transient('git_weauth_sid_' . $sid_hash)['status'] ?? '') === 'pending', 'invalid signature leaves session pending');
    $stale_ts = (string) (time() - 1000);
    $stale_res = git_weauth_test_send_callback($token, git_weauth_test_xml($fixture_openid, $session['code'], '2000000000000002'), $stale_ts, 'stale_nonce');
    git_weauth_test_assert($stale_res['status'] === 403, 'stale timestamp callback rejected');
    $malformed_res = git_weauth_test_send_callback($token, '<xml><broken>');
    git_weauth_test_assert($malformed_res['status'] === 200, 'malformed XML handled without fatal');
    $users_before_blank = count(get_users(array('fields' => 'ID')));
    $blank_res = git_weauth_test_send_callback($token, git_weauth_test_xml('', $session['code'], '2000000000000003'));
    git_weauth_test_assert(count(get_users(array('fields' => 'ID'))) === $users_before_blank, 'blank openid creates no user');
    $wrong_code_res = git_weauth_test_send_callback($token, git_weauth_test_xml($fixture_openid, 'ZZZZ9999', '2000000000000004'));
    git_weauth_test_assert(git_weauth_test_nonceless_session_count($fixture_openid) === 0, 'wrong code creates no user');
    git_weauth_test_assert((get_transient('git_weauth_sid_' . $sid_hash)['status'] ?? '') === 'pending', 'wrong code leaves session pending');

    // Tampered query openid and replayed signatures are rejected.
    $tamper_session = git_weauth_issue_login_session();
    $tamper_hash = hash('sha256', $tamper_session['ticket']);
    $tamper_res = git_weauth_test_send_callback($token, git_weauth_test_xml($fixture_openid, $tamper_session['code'], '2000000000000005'), null, null, array('openid' => 'other_openid'));
    git_weauth_test_assert((get_transient('git_weauth_sid_' . $tamper_hash)['status'] ?? '') === 'pending', 'query openid mismatch leaves session pending');

    // Valid callback creates a user and marks session verified.
    $msg_id_one = '3000000000000001';
    $valid_query = git_weauth_test_sign_query($token);
    $valid_res = git_weauth_test_http('/weauth-callback/?' . http_build_query($valid_query), null, array('Content-Type: text/xml; charset=UTF-8'), git_weauth_test_xml($fixture_openid, $session['code'], $msg_id_one));
    git_weauth_test_assert($valid_res['status'] === 200 && strpos($valid_res['body'], '登录成功') !== false, 'valid callback replies success XML');
    $verified = get_transient('git_weauth_sid_' . $sid_hash);
    git_weauth_test_assert(is_array($verified) && $verified['status'] === 'verified' && !empty($verified['user_id']), 'valid callback marks session verified');
    git_weauth_test_assert(get_transient('git_weauth_code_' . git_weauth_code_hash($session['code'])) === false, 'used login code is consumed');
    $openid_users = get_users(array('meta_key' => 'wx_openid', 'meta_value' => $fixture_openid));
    git_weauth_test_assert(count($openid_users) === 1, 'one user created for openid');
    $wechat_user = $openid_users[0];
    $created_user_ids[] = (int) $wechat_user->ID;
    git_weauth_test_assert(strpos($wechat_user->user_login, 'wx_') === 0, 'generated WeChat username');
    git_weauth_test_assert(strpos($wechat_user->display_name, '微信用户_') === 0, 'generated WeChat display name');
    git_weauth_test_assert((int) get_user_meta($wechat_user->ID, 'git_email_verified', true) === 0, 'new WeChat user starts unverified');
    git_weauth_test_assert(get_user_meta($wechat_user->ID, 'simple_local_avatar', true) === '', 'WeChat message login does not set avatar');
    git_weauth_test_assert(get_avatar($wechat_user->ID) !== '', 'default avatar renders for WeChat user');

    // Poll before and after verification.
    $nonce = wp_create_nonce('git_weauth_nonce');
    $cookie_header = 'Cookie: ' . git_weauth_session_cookie_name() . '=' . $ticket;
    unset($_COOKIE[git_weauth_session_cookie_name()]);
    git_pay_rate_reset('weauth_session', 0, '');
    $pending_session = git_weauth_issue_login_session();
    $pending_ticket = $pending_session['ticket'];
    $pending_cookie = 'Cookie: ' . git_weauth_session_cookie_name() . '=' . $pending_ticket;
    $poll0 = git_weauth_test_http('/wp-admin/admin-ajax.php', array('action' => 'weauth_check', 'nonce' => $nonce), array($pending_cookie));
    git_weauth_test_assert($poll0['status'] === 200 && trim($poll0['body']) === '0', 'poll returns 0 for pending session');
    $poll1 = git_weauth_test_http('/wp-admin/admin-ajax.php', array('action' => 'weauth_check', 'nonce' => $nonce), array($cookie_header));
    git_weauth_test_assert($poll1['status'] === 200 && trim($poll1['body']) === '1', 'poll returns 1 for verified session');
    $login1 = git_weauth_test_http('/wp-admin/admin-ajax.php', array('action' => 'weauth_oauth_login', 'nonce' => $nonce), array($cookie_header));
    git_weauth_test_assert($login1['status'] === 200 && trim($login1['body']) === '1', 'oauth login succeeds once');
    git_weauth_test_assert(stripos($login1['headers'], 'wordpress_logged_in_') !== false, 'oauth login sets auth cookie');
    $login2 = git_weauth_test_http('/wp-admin/admin-ajax.php', array('action' => 'weauth_oauth_login', 'nonce' => $nonce), array($cookie_header));
    git_weauth_test_assert($login2['status'] === 403 && trim($login2['body']) === '0', 'reused login ticket rejected');
    git_weauth_test_assert(stripos($login2['headers'], 'wordpress_logged_in_') === false, 'reused login ticket sets no auth cookie');
    $wrong_cookie = 'Cookie: ' . git_weauth_session_cookie_name() . '=' . str_repeat('a', 32);
    $wrong_login = git_weauth_test_http('/wp-admin/admin-ajax.php', array('action' => 'weauth_oauth_login', 'nonce' => $nonce), array($wrong_cookie));
    git_weauth_test_assert($wrong_login['status'] === 403, 'wrong session cookie rejected');
    $bad_nonce_login = git_weauth_test_http('/wp-admin/admin-ajax.php', array('action' => 'weauth_oauth_login', 'nonce' => 'badnonce'), array($cookie_header));
    git_weauth_test_assert($bad_nonce_login['status'] === 403, 'login nonce rejection');
    $old_get = git_weauth_test_http('/?user=' . rawurlencode(wp_json_encode(array('openid' => $fixture_openid, 'nickName' => 'x'))) . '&sk=abc');
    git_weauth_test_assert(stripos($old_get['headers'], 'wordpress_logged_in_') === false, 'old GET user sk callback sets no auth cookie');

    // Replay handling and openid reuse.
    $second = git_weauth_issue_login_session();
    $second_hash = hash('sha256', $second['ticket']);
    $replay_sig_res = git_weauth_test_http('/weauth-callback/?' . http_build_query($valid_query), null, array('Content-Type: text/xml; charset=UTF-8'), git_weauth_test_xml($fixture_openid, $second['code'], '3000000000000009'));
    git_weauth_test_assert((get_transient('git_weauth_sid_' . $second_hash)['status'] ?? '') === 'pending', 'replayed signed query leaves session pending');
    $replay_res = git_weauth_test_send_callback($token, git_weauth_test_xml($fixture_openid, $second['code'], $msg_id_one));
    git_weauth_test_assert((get_transient('git_weauth_sid_' . $second_hash)['status'] ?? '') === 'pending', 'replayed MsgId leaves session pending');
    $reuse_res = git_weauth_test_send_callback($token, git_weauth_test_xml($fixture_openid, $second['code'], '3000000000000002'));
    git_weauth_test_assert($reuse_res['status'] === 200, 'second login callback accepted');
    git_weauth_test_assert(git_weauth_test_nonceless_session_count($fixture_openid) === 1, 'same openid reuses one account');
    $reuse_verified = get_transient('git_weauth_sid_' . $second_hash);
    git_weauth_test_assert((int) $reuse_verified['user_id'] === (int) $wechat_user->ID, 'second login reuses existing user id');

    // Avatar normalization for legacy string data.
    $legacy_user = wp_insert_user(array(
        'user_login' => 'pr3avatar_' . substr(md5((string) time()), 0, 8),
        'user_pass' => wp_generate_password(20, false),
        'user_email' => 'pr3avatar_' . substr(md5((string) microtime(true)), 0, 8) . '@example.com',
        'role' => 'subscriber',
    ));
    git_weauth_test_assert(!is_wp_error($legacy_user), 'legacy avatar test user created');
    $created_user_ids[] = (int) $legacy_user;
    update_user_meta($legacy_user, 'simple_local_avatar', 'https://example.com/avatar.jpg');
    $avatar_html = get_avatar($legacy_user);
    git_weauth_test_assert(strpos($avatar_html, 'https://example.com/avatar.jpg') !== false, 'legacy string avatar renders');
    $normalized_avatar = get_user_meta($legacy_user, 'simple_local_avatar', true);
    git_weauth_test_assert(is_array($normalized_avatar) && $normalized_avatar['full'] === 'https://example.com/avatar.jpg', 'legacy string avatar normalized to array');

    // Email binding request, token expiry, confirm, duplicate, reuse, and rate limit.
    $email_suffix = substr(md5((string) microtime(true) . wp_generate_password(8, false)), 0, 10);
    $temp_email = 'pr3bind_' . $email_suffix . '@example.com';
    $original_email = 'pr3old_' . $email_suffix . '@example.com';
    $temp_email_user_id = wp_insert_user(array(
        'user_login' => 'pr3bind_' . $email_suffix,
        'user_pass' => wp_generate_password(20, false),
        'user_email' => $original_email,
        'role' => 'subscriber',
    ));
    git_weauth_test_assert(!is_wp_error($temp_email_user_id), 'email binding user created');
    $temp_email_user_id = (int) $temp_email_user_id;
    $created_user_ids[] = $temp_email_user_id;
    $user_rate_key = 'git_weauth_bind_user_' . md5((string) $temp_email_user_id);
    delete_transient($user_rate_key);
    git_pay_rate_reset('weauth_bind_ip', 0, '');
    git_pay_rate_reset('weauth_bind_user_noop', 0, '');

    $invalid_email_res = git_weauth_request_email_binding($temp_email_user_id, 'not-an-email');
    git_weauth_test_assert(empty($invalid_email_res['ok']) && $invalid_email_res['code'] === 'invalid_email', 'invalid binding email rejected');
    git_weauth_test_assert(get_user_by('id', $temp_email_user_id)->user_email === $original_email, 'invalid binding leaves email unchanged');

    $admin_email = get_user_by('id', 1)->user_email;
    $taken_res = git_weauth_request_email_binding($temp_email_user_id, $admin_email);
    git_weauth_test_assert(empty($taken_res['ok']) && $taken_res['code'] === 'email_taken', 'email owned by another account rejected');

    delete_transient($user_rate_key);
    git_pay_rate_reset('weauth_bind_ip', 0, '');
    $mail_log_file = '/var/www/mail/wordpress-mail.log';
    $mail_log_before = is_readable($mail_log_file) ? strlen((string) file_get_contents($mail_log_file)) : 0;
    $valid_bind = git_weauth_request_email_binding($temp_email_user_id, $temp_email);
    git_weauth_test_assert(!empty($valid_bind['ok']), 'valid email binding request succeeds');
    git_weauth_test_assert(get_user_by('id', $temp_email_user_id)->user_email === $original_email, 'binding request leaves user_email unchanged');
    $pending = get_user_meta($temp_email_user_id, '_git_weauth_email_pending', true);
    git_weauth_test_assert(is_array($pending) && $pending['email'] === $temp_email && $pending['expires'] > time() + 1700, 'pending email token stored with 30 minute expiry');
    $mail_log = substr((string) @file_get_contents($mail_log_file), $mail_log_before);
    git_weauth_test_assert(strpos($mail_log, $temp_email) !== false, 'binding mail sent to requested address');
    git_weauth_test_assert(preg_match('/weauth_bind_email=confirm.*?token=([0-9a-f]{64})/', $mail_log, $mail_matches) === 1, 'binding mail contains confirm link with token');
    $raw_token = $mail_matches[1];

    $expire_pending = $pending;
    $expire_pending['expires'] = time() - 10;
    update_user_meta($temp_email_user_id, '_git_weauth_email_pending', $expire_pending);
    $expired_res = git_weauth_confirm_email_link($temp_email_user_id, $raw_token);
    git_weauth_test_assert($expired_res === 'expired', 'expired email token rejected');
    git_weauth_test_assert(get_user_by('id', $temp_email_user_id)->user_email === $original_email, 'expired token leaves email unchanged');
    git_weauth_test_assert(get_user_meta($temp_email_user_id, '_git_weauth_email_pending', true) !== '', 'expired token does not clear pending meta');

    update_user_meta($temp_email_user_id, '_git_weauth_email_pending', $pending);
    $wrong_confirm = git_weauth_confirm_email_link($temp_email_user_id, str_repeat('0', 64));
    git_weauth_test_assert($wrong_confirm === 'invalid', 'wrong confirm token rejected');
    git_weauth_test_assert(get_user_by('id', $temp_email_user_id)->user_email === $original_email, 'wrong token leaves email unchanged');

    $confirmed = git_weauth_confirm_email_link($temp_email_user_id, $raw_token);
    git_weauth_test_assert($confirmed === 'verified', 'valid confirm token succeeds');
    git_weauth_test_assert(get_user_by('id', $temp_email_user_id)->user_email === $temp_email, 'confirm updates user_email');
    git_weauth_test_assert((int) get_user_meta($temp_email_user_id, 'git_email_verified', true) === 1, 'confirm sets git_email_verified');
    git_weauth_test_assert(get_user_meta($temp_email_user_id, '_git_weauth_email_pending', true) === '', 'confirm deletes pending token');

    $reuse_confirm = git_weauth_confirm_email_link($temp_email_user_id, $raw_token);
    git_weauth_test_assert($reuse_confirm === 'invalid', 'reused confirm token rejected');
    git_weauth_test_assert(get_user_by('id', $temp_email_user_id)->user_email === $temp_email, 'reused token leaves verified email');

    $duplicate_pending = array(
        'hash' => git_weauth_email_token_hash(str_repeat('1', 64)),
        'email' => $admin_email,
        'expires' => time() + 1800,
    );
    update_user_meta($temp_email_user_id, '_git_weauth_email_pending', $duplicate_pending);
    $duplicate_confirm = git_weauth_confirm_email_link($temp_email_user_id, str_repeat('1', 64));
    git_weauth_test_assert($duplicate_confirm === 'email_taken', 'confirm rejects email owned by another account');
    git_weauth_test_assert(get_user_by('id', $temp_email_user_id)->user_email === $temp_email, 'duplicate confirm leaves email unchanged');
    delete_user_meta($temp_email_user_id, '_git_weauth_email_pending');

    delete_transient($user_rate_key);
    git_pay_rate_reset('weauth_bind_ip', 0, '');
    $_SERVER['REMOTE_ADDR'] = '203.0.113.77';
    for ($i = 0; $i < 5; $i++) {
        $rate_res = git_weauth_request_email_binding($temp_email_user_id, 'bad-email');
        git_weauth_test_assert(empty($rate_res['ok']) && $rate_res['code'] === 'invalid_email', 'binding rate test request counted');
    }
    $limited = git_weauth_request_email_binding($temp_email_user_id, 'bad-email');
    git_weauth_test_assert(empty($limited['ok']) && $limited['code'] === 'rate_limited', 'per-user binding rate limit blocks sixth request');
} catch (Throwable $e) {
    $failure = $e->getMessage();
} finally {
    $_COOKIE = $original_cookie;
    wp_set_current_user($original_user);
    if ($original_remote === null) {
        unset($_SERVER['REMOTE_ADDR']);
    } else {
        $_SERVER['REMOTE_ADDR'] = $original_remote;
    }
    global $wpdb;
    if ($temp_email_user_id) {
        delete_transient('git_weauth_bind_user_' . md5((string) $temp_email_user_id));
    }
    git_pay_rate_reset('weauth_bind_ip', 0, '');
    git_pay_rate_reset('weauth_session', 0, '');
    git_pay_rate_reset('weauth_callback_invalid', 0, '');
    $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_git_weauth_%' OR option_name LIKE '_transient_timeout_git_weauth_%'");
    foreach (array_unique($created_user_ids) as $user_id) {
        if (get_user_by('id', $user_id)) {
            if (!function_exists('wp_delete_user')) {
                require_once ABSPATH . 'wp-admin/includes/user.php';
            }
            wp_delete_user($user_id);
        }
    }
    $wechat_users = get_users(array('meta_key' => 'wx_openid', 'meta_value' => $fixture_openid));
    foreach ($wechat_users as $wechat_user) {
        if (!function_exists('wp_delete_user')) {
            require_once ABSPATH . 'wp-admin/includes/user.php';
        }
        wp_delete_user($wechat_user->ID);
    }
}

if ($failure !== null) {
    fwrite(STDERR, "test-weauth failed: {$failure}\n");
    exit(1);
}
echo "test-weauth: ok\n";
