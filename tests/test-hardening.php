<?php

function git_hardening_assert($condition, $message) {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function git_hardening_base_url() {
    return getenv('GIT_TEST_BASE_URL') ?: 'http://wordpress';
}

function git_hardening_http($path, $post = null, $headers = array()) {
    $ch = curl_init(git_hardening_base_url() . $path);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    $has_host = false;
    foreach ($headers as $header) {
        if (stripos($header, 'Host:') === 0) {
            $has_host = true;
        }
    }
    if (!$has_host) {
        $headers[] = 'Host: localhost:8080';
    }
    if ($headers) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    if ($post !== null) {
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
    return array(
        'status' => $status,
        'headers' => substr($raw, 0, $header_size),
        'body' => substr($raw, $header_size),
    );
}

function git_hardening_set_options($overrides) {
    $options = get_option('git_options_setup', array());
    if (!is_array($options)) {
        $options = array();
    }
    foreach ($overrides as $key => $value) {
        $options[$key] = $value;
    }
    update_option('git_options_setup', $options);
    git_update_options();
}

function git_hardening_parse_captcha($html) {
    $result = array('challenge_id' => '', 'challenge_sig' => '', 'sum' => '');
    if (preg_match("/name='challenge_id'\s+value='([^']+)'/", $html, $m)) {
        $result['challenge_id'] = $m[1];
    }
    if (preg_match("/name='challenge_sig'\s+value='([^']+)'/", $html, $m)) {
        $result['challenge_sig'] = $m[1];
    }
    if (preg_match('/([0-9]+)\s*\+\s*([0-9]+)\s*=\s*\?/', $html, $m)) {
        $result['sum'] = (string) ((int) $m[1] + (int) $m[2]);
    }
    return $result;
}

function git_hardening_user_id_by_login($login) {
    $user = get_user_by('login', $login);
    return $user ? (int) $user->ID : 0;
}

$original_options = get_option('git_options_setup', array());
$original_server = $_SERVER;
$original_post = $_POST;
$original_get = $_GET;
$original_current_user = get_current_user_id();
$temp_user_ids = array();
$temp_post_ids = array();
$temp_comment_ids = array();
$temp_term_ids = array();
$failure = null;

try {
    git_hardening_assert(function_exists('git_validate_captcha'), 'captcha helpers loaded');
    git_hardening_assert(function_exists('git_registration_ip_reset'), 'IP limit helpers loaded');
    git_hardening_assert(function_exists('git_register_extra_fields'), 'register extra fields loaded');

    // Captcha GET rendering, signed challenge validation, multiple tabs, and forged fields.
    git_hardening_set_options(array('git_admin_captcha' => '1', 'git_regist_ips' => '1', 'git_regist_ips_num' => '1'));
    git_captcha_reset();
    $_SERVER['REMOTE_ADDR'] = '203.0.113.20';
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_POST = array();
    $login_get = git_hardening_http('/wp-login.php');
    git_hardening_assert($login_get['status'] === 200, 'GET login page renders with captcha enabled');
    git_hardening_assert(strpos($login_get['body'], "name='challenge_id'") !== false, 'login page includes challenge id');
    $login_cap_a = git_hardening_parse_captcha($login_get['body']);
    git_hardening_assert($login_cap_a['challenge_id'] !== '' && $login_cap_a['challenge_sig'] !== '' && $login_cap_a['sum'] !== '', 'login captcha fields parsed');

    $register_get = git_hardening_http('/wp-login.php?action=register');
    git_hardening_assert($register_get['status'] === 200, 'GET registration page renders with captcha enabled');
    $register_cap = git_hardening_parse_captcha($register_get['body']);
    git_hardening_assert($register_cap['challenge_id'] !== '' && $register_cap['sum'] !== '', 'registration captcha fields parsed');
    git_hardening_assert($register_cap['challenge_id'] !== $login_cap_a['challenge_id'], 'login and register challenges are distinct');

    $login_get_b = git_hardening_http('/wp-login.php');
    $login_cap_b = git_hardening_parse_captcha($login_get_b['body']);
    git_hardening_assert($login_cap_b['challenge_id'] !== $login_cap_a['challenge_id'], 'multiple login tabs create distinct challenges');

    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = array(
        'challenge_id' => $login_cap_a['challenge_id'],
        'challenge_sig' => $login_cap_a['challenge_sig'],
        'sum' => $login_cap_a['sum'],
    );
    git_hardening_assert(git_validate_captcha('login') === true, 'server captcha answer accepted');
    git_hardening_assert(is_wp_error(git_validate_captcha('login')), 'captcha challenge is consumed once');
    $_POST = array(
        'challenge_id' => $login_cap_b['challenge_id'],
        'challenge_sig' => $login_cap_b['challenge_sig'],
        'sum' => $login_cap_b['sum'],
    );
    git_hardening_assert(git_validate_captcha('login') === true, 'second concurrent tab challenge accepted');
    $_POST = array(
        'challenge_id' => $register_cap['challenge_id'],
        'challenge_sig' => $register_cap['challenge_sig'],
        'sum' => $register_cap['sum'],
    );
    git_hardening_assert(git_validate_captcha('register') === true, 'register form challenge accepted');

    $wrong_get = git_hardening_http('/wp-login.php');
    $wrong_cap = git_hardening_parse_captcha($wrong_get['body']);
    $_POST = array(
        'challenge_id' => $wrong_cap['challenge_id'],
        'challenge_sig' => $wrong_cap['challenge_sig'],
        'sum' => '999',
    );
    $wrong_result = git_validate_captcha('login');
    git_hardening_assert(is_wp_error($wrong_result) && $wrong_result->get_error_code() === 'captcha_wrong', 'wrong captcha answer rejected');
    $_POST = array(
        'challenge_id' => $wrong_cap['challenge_id'],
        'challenge_sig' => $wrong_cap['challenge_sig'],
        'sum' => $wrong_cap['sum'],
    );
    git_hardening_assert(is_wp_error(git_validate_captcha('login')), 'wrong answer consumes challenge');

    $_POST = array(
        'challenge_id' => bin2hex(random_bytes(16)),
        'challenge_sig' => str_repeat('a', 64),
        'sum' => '4',
        'num1' => '1',
        'num2' => '1',
    );
    $forged_result = git_validate_captcha('login');
    git_hardening_assert(is_wp_error($forged_result) && $forged_result->get_error_code() === 'captcha_invalid', 'forged hidden fields rejected');

    $_POST = array('challenge_id' => bin2hex(random_bytes(16)), 'challenge_sig' => str_repeat('b', 64));
    $errors = new WP_Error();
    git_register_captcha_validate('u', 'u@example.com', $errors);
    git_hardening_assert($errors->has_errors() && $errors->get_error_code() === 'captcha_invalid', 'registration captcha adds WP_Error instead of wp_die');

    $login_reject = git_hardening_http('/wp-login.php', array(
        'log' => 'admin',
        'pwd' => 'wrong-password',
        'sum' => '999',
        'challenge_id' => bin2hex(random_bytes(16)),
        'challenge_sig' => str_repeat('c', 64),
    ));
    git_hardening_assert($login_reject['status'] === 403 || strpos($login_reject['body'], '验证码') !== false, 'POST login captcha rejection fails closed');

    git_captcha_reset();
    $_SERVER['REMOTE_ADDR'] = '203.0.113.21';
    for ($i = 0; $i < 20; $i++) {
        $_POST = array('challenge_id' => bin2hex(random_bytes(16)), 'challenge_sig' => str_repeat('d', 64));
        $fail = git_validate_captcha('login');
        git_hardening_assert(is_wp_error($fail), 'captcha failure counted');
    }
    $_POST = array('challenge_id' => bin2hex(random_bytes(16)), 'challenge_sig' => str_repeat('d', 64));
    $limited = git_validate_captcha('login');
    git_hardening_assert(is_wp_error($limited) && $limited->get_error_code() === 'captcha_rate_limited', 'captcha failure rate limit triggers');
    git_captcha_reset();

    // IP registration limit uses REMOTE_ADDR, ignores X-Forwarded-For, and releases on failure.
    git_registration_ip_reset();
    $_SERVER['REMOTE_ADDR'] = '203.0.113.30';
    $_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.1';
    $ip_errors = new WP_Error();
    $ip_errors = git_registration_ip_errors($ip_errors);
    git_hardening_assert(!$ip_errors->has_errors(), 'first IP registration allowed');
    git_registration_ip_confirm(1);
    $_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.2';
    $ip_errors2 = git_registration_ip_errors(new WP_Error());
    git_hardening_assert($ip_errors2->has_errors() && $ip_errors2->get_error_code() === 'registration_ip_limit', 'second registration from same REMOTE_ADDR blocked despite spoofed X-Forwarded-For');
    git_registration_ip_reset();
    $_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.3';
    $release_errors = git_registration_ip_errors(new WP_Error());
    git_hardening_assert(!$release_errors->has_errors(), 'reservation allowed before failure');
    git_registration_ip_release_pending();
    $after_release = git_registration_ip_errors(new WP_Error());
    git_hardening_assert(!$after_release->has_errors(), 'failed registration releases IP reservation');
    git_registration_ip_confirm(1);
    git_registration_ip_reset();
    $_SERVER['HTTP_X_FORWARDED_FOR'] = '';

    // git_page_id validation, callers, and SQL injection guards.
    $weauth_page_id = (int) git_page_id('weauth');
    git_hardening_assert($weauth_page_id > 0, 'git_page_id finds weauth page');
    git_hardening_assert(git_page_id('missing-hardening-page') === 0, 'git_page_id returns 0 for missing page');
    git_hardening_assert(git_page_id("weauth' OR 1=1 --") === 0, 'git_page_id rejects injected slug');
    git_hardening_assert(strpos(git_page_url('weauth'), 'weauth') !== false, 'git_page_url resolves existing page');
    git_hardening_assert(git_page_url('missing-hardening-page', 'https://fallback.example/') === 'https://fallback.example/', 'git_page_url fallback handles missing page');

    $sql_user_id = wp_insert_user(array(
        'user_login' => 'pr4sql_' . substr(md5((string) microtime(true)), 0, 8),
        'user_pass' => wp_generate_password(20, false),
        'user_email' => 'pr4sql_' . substr(md5((string) microtime(true) . wp_rand()), 0, 8) . '@example.com',
        'role' => 'subscriber',
    ));
    git_hardening_assert(!is_wp_error($sql_user_id), 'SQL test user created');
    $temp_user_ids[] = (int) $sql_user_id;
    Points::set_points(25, (int) $sql_user_id, array('description' => 'hardening_seed', 'status' => POINTS_STATUS_ACCEPTED));
    git_hardening_assert((int) Points::get_user_total_points((int) $sql_user_id, POINTS_STATUS_ACCEPTED) === 25, 'points total returns seeded value');
    git_hardening_assert((int) Points::get_user_total_points('0 OR 1=1', POINTS_STATUS_ACCEPTED) === 0, 'points total casts injection string safely');
    $injected_rows = Points::get_points_by_user('0 OR 1=1');
    git_hardening_assert(is_array($injected_rows) && count($injected_rows) === 0, 'points query rejects injection string');
    $bad_order_rows = Points::get_points_by_user((int) $sql_user_id, 10, 'point_id; DROP TABLE wp_posts', 'badorder');
    git_hardening_assert(is_array($bad_order_rows) && count($bad_order_rows) === 1, 'points order whitelist keeps query valid');
    git_hardening_assert(Points::get_point('0 OR 1=1') === null, 'points point lookup casts injection string safely');

    // Quote-containing widget title and single category output are escaped.
    $widget = new git_subscribe();
    ob_start();
    $widget->widget(array('before_widget' => '<div>', 'after_widget' => '</div>', 'before_title' => '<h3>', 'after_title' => '</h3>'), array('title' => '"><script>alert(1)</script>'));
    $widget_output = ob_get_clean();
    git_hardening_assert(strpos($widget_output, '<script>alert(1)</script>') === false, 'widget title script markup is escaped');
    git_hardening_assert(strpos($widget_output, '&lt;script&gt;') !== false, 'widget title is HTML escaped');

    $term = wp_insert_term('Hardening "Quote" <b>Bold</b>', 'category');
    git_hardening_assert(!is_wp_error($term), 'quote category created');
    $term_id = is_array($term) ? (int) $term['term_id'] : (int) $term;
    $temp_term_ids[] = $term_id;
    $single_post_id = wp_insert_post(array(
        'post_title' => 'Hardening single post',
        'post_content' => 'Hardening single body',
        'post_status' => 'publish',
        'post_type' => 'post',
        'post_category' => array($term_id),
    ));
    git_hardening_assert(!is_wp_error($single_post_id), 'single test post created');
    $temp_post_ids[] = (int) $single_post_id;
    $single_path = wp_parse_url(get_permalink((int) $single_post_id), PHP_URL_PATH);
    $single_html = git_hardening_http($single_path);
    git_hardening_assert($single_html['status'] === 200, 'single post renders for escaping check');
    git_hardening_assert(strpos($single_html['body'], '<b>Bold</b>') === false, 'single category markup is escaped');

    // Registration redirect branches, unrelated redirect pass-through, and cleanup state.
    git_hardening_set_options(array(
        'git_register_redirect_ok' => '1',
        'git_redirect_choise' => 'git_redirect_home',
        'git_register_redirect_url' => '',
    ));
    git_hardening_assert(git_registration_redirect_target(1) === home_url('/'), 'redirect home branch');
    git_hardening_set_options(array('git_redirect_choise' => 'git_redirect_author'));
    $target_author = git_registration_redirect_target(1);
    git_hardening_assert($target_author === get_author_posts_url(1), 'redirect author branch');
    git_hardening_set_options(array('git_redirect_choise' => 'git_redirect_profile'));
    git_hardening_assert(git_registration_redirect_target(1) === admin_url('profile.php'), 'redirect profile branch');
    git_hardening_set_options(array('git_redirect_choise' => 'git_redirect_customurl', 'git_register_redirect_url' => 'https://example.com/welcome'));
    git_hardening_assert(git_registration_redirect_target(1) === 'https://example.com/welcome', 'redirect custom url branch');
    git_hardening_set_options(array('git_register_redirect_url' => 'javascript:alert(1)'));
    git_hardening_assert(git_registration_redirect_target(1) === home_url('/'), 'invalid custom url falls back home');
    git_hardening_set_options(array('git_redirect_choise' => 'git_redirect_customurl', 'git_register_redirect_url' => 'https://example.com/welcome'));
    $GLOBALS['git_registration_redirect_pending'] = true;
    $GLOBALS['git_registration_redirect_user_id'] = 1;
    git_hardening_assert(git_registration_redirect_filter('https://example.com/other', 302) === 'https://example.com/other', 'unrelated redirect unchanged');
    $filtered = git_registration_redirect_filter('wp-login.php?checkemail=registered', 302);
    git_hardening_assert($filtered === 'https://example.com/welcome', 'registration success redirect rewritten');
    git_hardening_assert(empty($GLOBALS['git_registration_redirect_pending']) && empty($GLOBALS['git_registration_redirect_user_id']), 'redirect pending state cleared');
    git_hardening_assert(git_registration_redirect_filter('wp-login.php?checkemail=registered', 302) === 'wp-login.php?checkemail=registered', 'redirect filter applies once');
    git_hardening_set_options(array('git_register_redirect_ok' => '0'));

    // Custom registration password is preserved.
    $password_user_id = wp_insert_user(array(
        'user_login' => 'pr4pass_' . substr(md5((string) microtime(true)), 0, 8),
        'user_pass' => wp_generate_password(20, false),
        'user_email' => 'pr4pass_' . substr(md5((string) microtime(true) . wp_rand()), 0, 8) . '@example.com',
        'role' => 'subscriber',
    ));
    git_hardening_assert(!is_wp_error($password_user_id), 'password compatibility user created');
    $temp_user_ids[] = (int) $password_user_id;
    $_POST = array('password' => 'HardeningPass!234', 'user_login' => 'custom_login');
    git_register_extra_fields((int) $password_user_id);
    $password_user = get_user_by('id', (int) $password_user_id);
    git_hardening_assert(wp_check_password('HardeningPass!234', $password_user->user_pass, (int) $password_user_id), 'custom registration password allows login');
    $_POST = array();
    git_register_extra_fields((int) $password_user_id);
    $password_user2 = get_user_by('id', (int) $password_user_id);
    git_hardening_assert(wp_check_password('HardeningPass!234', $password_user2->user_pass, (int) $password_user_id), 'missing password fields do not overwrite password');

    // Comment mail notification migration and prepared flag update.
    global $wpdb;
    if (git_comment_mail_notify_has_column()) {
        $wpdb->query("ALTER TABLE {$wpdb->comments} DROP COLUMN comment_mail_notify");
    }
    delete_option('git_comment_mail_notify_db_version');
    git_comment_mail_notify_upgrade();
    git_hardening_assert(git_comment_mail_notify_has_column(), 'comment mail column migration adds column');
    git_hardening_assert(get_option('git_comment_mail_notify_db_version') === '1', 'comment mail migration version stored');
    $comment_post_id = wp_insert_post(array(
        'post_title' => 'Hardening comment post',
        'post_content' => 'Body',
        'post_status' => 'publish',
        'post_type' => 'post',
    ));
    git_hardening_assert(!is_wp_error($comment_post_id), 'comment test post created');
    $temp_post_ids[] = (int) $comment_post_id;
    $comment_id = wp_insert_comment(array(
        'comment_post_ID' => (int) $comment_post_id,
        'comment_author' => 'Hardening Commenter',
        'comment_author_email' => 'hardening-commenter@example.com',
        'comment_content' => 'Hardening comment body',
        'comment_approved' => 1,
    ));
    git_hardening_assert($comment_id > 0, 'comment created');
    $temp_comment_ids[] = (int) $comment_id;
    $_POST = array('comment_mail_notify' => 'comment_mail_notify');
    comment_mail_notify((int) $comment_id);
    $flag = $wpdb->get_var($wpdb->prepare("SELECT comment_mail_notify FROM {$wpdb->comments} WHERE comment_ID = %d", (int) $comment_id));
    git_hardening_assert((int) $flag === 1, 'comment mail notify flag updated with prepared query');
    $_POST = array();

    // Payjs non-https rejection and self-signed TLS rejection.
    if (!class_exists('Payjs')) {
        require_once get_template_directory() . '/modules/lib/Payjs.php';
    }
    $https_rejected = false;
    try {
        new Payjs(array('mchid' => 'test', 'key' => 'test', 'api_url' => 'http://insecure.example/'));
    } catch (InvalidArgumentException $e) {
        $https_rejected = true;
    }
    git_hardening_assert($https_rejected, 'Payjs rejects non-https api_url');

    $key = openssl_pkey_new(array('private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA));
    git_hardening_assert($key !== false, 'openssl test key generated');
    $csr = openssl_csr_new(array('commonName' => '127.0.0.1'), $key, array('digest_alg' => 'sha256'));
    $x509 = openssl_csr_sign($csr, null, $key, 1, array('digest_alg' => 'sha256'));
    openssl_x509_export($x509, $cert_pem);
    openssl_pkey_export($key, $key_pem);
    $stub_dir = sys_get_temp_dir() . '/pr4-tls-' . bin2hex(random_bytes(4));
    mkdir($stub_dir, 0700, true);
    $pem_file = $stub_dir . '/stub.pem';
    file_put_contents($pem_file, $cert_pem . $key_pem);
    $port_sock = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
    $port_name = stream_socket_get_name($port_sock, false);
    $tls_port = (int) substr(strrchr($port_name, ':'), 1);
    fclose($port_sock);
    $stub_file = $stub_dir . '/stub.php';
    $stub_code = '<?php $ctx = stream_context_create(array("ssl" => array("local_cert" => ' . var_export($pem_file, true) . ', "allow_self_signed" => true))); $server = @stream_socket_server("ssl://127.0.0.1:' . $tls_port . '", $errno, $errstr, STREAM_SERVER_BIND | STREAM_SERVER_LISTEN, $ctx); if ($server) { $client = @stream_socket_accept($server, 5); if ($client) { fwrite($client, "HTTP/1.1 200 OK\\r\\nContent-Type: application/json\\r\\nContent-Length: 2\\r\\nConnection: close\\r\\n\\r\\n{}"); fclose($client); } fclose($server); }';
    file_put_contents($stub_file, $stub_code);
    $stub_proc = proc_open(array(PHP_BINARY, $stub_file), array(0 => array('pipe', 'r'), 1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $stub_pipes);
    git_hardening_assert(is_resource($stub_proc), 'TLS stub process started');
    usleep(300000);
    $payjs_stub = new Payjs(array('mchid' => 'test', 'key' => 'test', 'api_url' => 'https://127.0.0.1:' . $tls_port . '/'));
    $payjs_result = $payjs_stub->native(array('out_trade_no' => 'H1', 'total_fee' => 1));
    git_hardening_assert($payjs_result === null, 'Payjs rejects self-signed HTTPS stub');
    proc_terminate($stub_proc);
    foreach ($stub_pipes as $pipe) {
        if (is_resource($pipe)) {
            fclose($pipe);
        }
    }
    proc_close($stub_proc);
    @unlink($stub_file);
    @unlink($pem_file);
    @rmdir($stub_dir);
} catch (Throwable $e) {
    $failure = $e->getMessage();
} finally {
    $_SERVER = $original_server;
    $_POST = $original_post;
    $_GET = $original_get;
    if ($original_current_user) {
        wp_set_current_user($original_current_user);
    } else {
        wp_set_current_user(0);
    }
    update_option('git_options_setup', $original_options);
    if (function_exists('git_update_options')) {
        git_update_options();
    }
    if (function_exists('git_captcha_reset')) {
        git_captcha_reset();
    }
    if (function_exists('git_registration_ip_reset')) {
        git_registration_ip_reset();
    }
    global $wpdb;
    if (isset($wpdb) && $wpdb) {
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_git_captcha_%' OR option_name LIKE '_transient_timeout_git_captcha_%' OR option_name LIKE '_transient_git_pay_rl_%' OR option_name LIKE '_transient_timeout_git_pay_rl_%'");
    }
    if (!function_exists('wp_delete_user')) {
        require_once ABSPATH . 'wp-admin/includes/user.php';
    }
    foreach ($temp_comment_ids as $comment_id) {
        wp_delete_comment($comment_id, true);
    }
    foreach ($temp_post_ids as $post_id) {
        wp_delete_post($post_id, true);
    }
    foreach ($temp_term_ids as $term_id) {
        wp_delete_term($term_id, 'category');
    }
    foreach ($temp_user_ids as $user_id) {
        if ($user_id) {
            $table = Points_Database::points_get_table('users');
            $wpdb->delete($table, array('user_id' => $user_id));
            wp_delete_user($user_id);
        }
    }
}

if ($failure !== null) {
    fwrite(STDERR, "test-hardening failed: {$failure}\n");
    exit(1);
}
echo "test-hardening: ok\n";
