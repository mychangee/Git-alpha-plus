<?php

//添加后台个人信息
function git_add_contact_fields($contactmethods) {
    $contactmethods['qq'] = 'QQ';
    $contactmethods['sina_weibo'] = '新浪微博';
    $contactmethods['baidu'] = '百度ID';
    $contactmethods['twitter'] = 'Twitter';
    $contactmethods['github'] = 'GitHub';
    unset($contactmethods['yim']);
    unset($contactmethods['aim']);
    unset($contactmethods['jabber']);
    return $contactmethods;
}
add_filter('user_contactmethods', 'git_add_contact_fields');

if (!defined('UM_DIR')) { /*判断是否按照UM插件*/
    //注册表单
    function git_show_extra_register_fields() {
?>
    <p>
    <label for="password">密码<br/>
    <input id="password" class="input" type="password" tabindex="30" size="25" value="" name="password" />
    </label>
    </p>
    <p>
    <label for="repeat_password">确认密码<br/>
    <input id="repeat_password" class="input" type="password" tabindex="40" size="25" value="" name="repeat_password" />
    </label>
    </p>
    <?php
    }
    add_action('register_form', 'git_show_extra_register_fields');
    /*
     * Check the form for errors
    */
    function git_check_extra_register_fields($login, $email, $errors) {
        $password = isset($_POST['password']) && is_string($_POST['password']) ? (string) wp_unslash($_POST['password']) : '';
        $repeat = isset($_POST['repeat_password']) && is_string($_POST['repeat_password']) ? (string) wp_unslash($_POST['repeat_password']) : '';
        if ($password !== $repeat) {
            $errors->add('passwords_not_matched', "<strong>错误提示</strong>: 两次填写密码不一致");
        }
        if (strlen($password) < 8) {
            $errors->add('password_too_short', "<strong>错误提示</strong>: 密码必须大于8个字符");
        }
    }
    add_action('register_post', 'git_check_extra_register_fields', 10, 3);
    /*
     * 提交用户密码进数据库
    */
    function git_register_extra_fields($user_id) {
        $userdata = array();
        $userdata['ID'] = $user_id;
        $password = isset($_POST['password']) && is_string($_POST['password']) ? (string) wp_unslash($_POST['password']) : '';
        $user_login = isset($_POST['user_login']) && is_string($_POST['user_login']) ? (string) wp_unslash($_POST['user_login']) : '';
        if ($password !== '') {
            $userdata['user_pass'] = $password;
        }
        $pattern = '/[一-龥]/u';
        if ($user_login !== '' && preg_match($pattern, $user_login)) {
            $userdata['user_nicename'] = $user_id;
        }
        if (count($userdata) > 1) {
            wp_update_user($userdata);
        }
    }
    add_action('user_register', 'git_register_extra_fields', 100);
}
//注册之后跳转
function git_registration_redirect_mark_request($user_login = '', $user_email = '', $errors = null) {
    if (git_get_option('git_register_redirect_ok')) {
        $GLOBALS['git_registration_redirect_pending'] = true;
    }
}
add_action('register_post', 'git_registration_redirect_mark_request', 10, 3);

function git_registration_redirect_capture_user($user_id) {
    if (!empty($GLOBALS['git_registration_redirect_pending'])) {
        $GLOBALS['git_registration_redirect_user_id'] = (int) $user_id;
    }
}
add_action('user_register', 'git_registration_redirect_capture_user', 5, 1);

function git_registration_redirect_target($user_id) {
    $choice = git_get_option('git_redirect_choise');
    if ($choice === 'git_redirect_author' && $user_id) {
        return get_author_posts_url($user_id);
    }
    if ($choice === 'git_redirect_profile') {
        return admin_url('profile.php');
    }
    if ($choice === 'git_redirect_customurl') {
        return wp_validate_redirect((string) git_get_option('git_register_redirect_url'), home_url('/'));
    }
    return home_url('/');
}

function git_registration_redirect_filter($location, $status = 302) {
    if (!git_get_option('git_register_redirect_ok')) {
        return $location;
    }
    if (empty($GLOBALS['git_registration_redirect_pending']) || empty($GLOBALS['git_registration_redirect_user_id'])) {
        return $location;
    }
    $query = array();
    $parts = wp_parse_url((string) $location);
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $query);
    }
    if (empty($query['checkemail']) || $query['checkemail'] !== 'registered') {
        return $location;
    }
    $user_id = (int) $GLOBALS['git_registration_redirect_user_id'];
    $GLOBALS['git_registration_redirect_pending'] = false;
    $GLOBALS['git_registration_redirect_user_id'] = 0;
    $target = git_registration_redirect_target($user_id);
    return $target ? $target : $location;
}
add_filter('wp_redirect', 'git_registration_redirect_filter', 10, 2);

function git_registration_allowed_redirect_hosts($hosts) {
    $custom = (string) git_get_option('git_register_redirect_url');
    $host = wp_parse_url($custom, PHP_URL_HOST);
    if (is_string($host) && $host !== '') {
        $hosts[] = $host;
    }
    return array_values(array_unique($hosts));
}
add_filter('allowed_redirect_hosts', 'git_registration_allowed_redirect_hosts');

//支持中文名注册，来自肚兜
function git_sanitize_user($username, $raw_username, $strict) {
    $username = wp_strip_all_tags($raw_username);
    $username = remove_accents($username);
    $username = preg_replace('|%([a-fA-F0-9][a-fA-F0-9])|', '', $username);
    $username = preg_replace('/&.+?;/', '', $username); // Kill entities
    if ($strict) {
        $username = preg_replace('|[^a-z\p{Han}0-9 _.\-@]|iu', '', $username);
    }
    $username = trim($username);
    $username = preg_replace('|\s+|', ' ', $username);
    return $username;
}
add_filter('sanitize_user', 'git_sanitize_user', 10, 3);

//修复 WordPress 找回密码提示“抱歉，该key似乎无效”
function git_reset_password_message($message, $key) {
    $login_input = isset($_POST['user_login']) && is_string($_POST['user_login']) ? trim((string) wp_unslash($_POST['user_login'])) : '';
    if ($login_input === '') {
        return $message;
    }
    if (strpos($login_input, '@')) {
        $user_data = get_user_by('email', $login_input);
    } else {
        $user_data = get_user_by('login', $login_input);
    }
    if (!$user_data) {
        return $message;
    }
    $user_login = $user_data->user_login;
    $msg = "有人要求重设如下帐号的密码：\r\n\r\n";
    $msg.= network_site_url() . "\r\n\r\n";
    $msg.= sprintf('用户名：%s', $user_login) . "\r\n\r\n";
    $msg.= "若这不是您本人要求的，请忽略本邮件，一切如常。\r\n\r\n";
    $msg.= "要重置您的密码，请打开下面的链接：\r\n\r\n";
    $msg.= wp_login_url() . "?action=rp&key=$key&login=" . rawurlencode($user_login);
    return $msg;
}
add_filter('retrieve_password_message', 'git_reset_password_message', null, 2);

//仅显示作者自己的文章
function mypo_query_useronly($wp_query) {
    $request_uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
    if (strpos($request_uri, '/wp-admin/edit.php') !== false) {
        if (!current_user_can('manage_options')) {
            $wp_query->set('author', get_current_user_id());
        }
    }
}
add_filter('parse_query', 'mypo_query_useronly');
//在文章编辑页面的[添加媒体]只显示用户自己上传的文件
function only_my_upload_media($wp_query_obj) {
    global $pagenow;
    if (!is_a(wp_get_current_user(), 'WP_User')) return;
    $request_action = isset($_REQUEST['action']) && is_string($_REQUEST['action']) ? (string) wp_unslash($_REQUEST['action']) : '';
    if ('admin-ajax.php' != $pagenow || $request_action != 'query-attachments') return;
    if (!current_user_can('manage_options') && !current_user_can('manage_media_library')) $wp_query_obj->set('author', get_current_user_id());
    return;
}
add_action('pre_get_posts', 'only_my_upload_media');
//在[媒体库]只显示用户上传的文件
function only_my_media_library($wp_query) {
    $request_uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
    if (strpos($request_uri, '/wp-admin/upload.php') !== false) {
        if (!current_user_can('manage_options') && !current_user_can('manage_media_library')) {
            $wp_query->set('author', get_current_user_id());
        }
    }
}
add_filter('parse_query', 'only_my_media_library');

// 添加一个新的列 ID
function ssid_column($cols) {
    $cols['ssid'] = 'ID';
    return $cols;
}
add_action('manage_users_columns', 'ssid_column');
function ssid_return_value($value, $column_name, $id) {
    if ($column_name == 'ssid') $value = $id;
    return $value;
}
add_filter('manage_users_custom_column', 'ssid_return_value', 10, 3);
//用户列表显示积分
function git_admin_users_capture_query_args($args) {
    $GLOBALS['git_admin_users_query_args'] = $args;
    return $args;
}
add_filter('users_list_table_query_args', 'git_admin_users_capture_query_args');

function git_admin_users_stats_data($refresh = false) {
    static $loaded = false;
    static $point_map = array();
    static $comment_map = array();
    if ($loaded && !$refresh) {
        return array($point_map, $comment_map);
    }
    $loaded = true;
    $point_map = array();
    $comment_map = array();
    global $wpdb, $wp_list_table;
    $ids = array();
    if (is_object($wp_list_table) && !empty($wp_list_table->items) && is_array($wp_list_table->items)) {
        foreach ($wp_list_table->items as $item) {
            if (is_object($item) && isset($item->ID)) {
                $ids[] = (int) $item->ID;
            } elseif (is_numeric($item)) {
                $ids[] = (int) $item;
            }
        }
    }
    if (empty($ids) && !empty($GLOBALS['git_admin_users_query_args']) && is_array($GLOBALS['git_admin_users_query_args'])) {
        $users = get_users($GLOBALS['git_admin_users_query_args']);
        if (is_array($users)) {
            foreach ($users as $user) {
                if (is_object($user) && isset($user->ID)) {
                    $ids[] = (int) $user->ID;
                }
            }
        }
    }
    $ids = array_values(array_unique(array_filter($ids)));
    if (empty($ids)) {
        return array($point_map, $comment_map);
    }
    $placeholders = implode(',', array_fill(0, count($ids), '%d'));
    if (class_exists('Points_Database')) {
        $table = Points_Database::points_get_table('users');
        $args = array_merge(array(POINTS_STATUS_ACCEPTED), $ids);
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT user_id, SUM(points) AS total FROM {$table} WHERE status = %s AND user_id IN ({$placeholders}) GROUP BY user_id",
            $args
        ));
        foreach ((array) $rows as $row) {
            $point_map[(int) $row->user_id] = (int) $row->total;
        }
    }
    $comment_rows = $wpdb->get_results($wpdb->prepare(
        "SELECT user_id, COUNT(*) AS total FROM {$wpdb->comments} WHERE comment_approved = '1' AND user_id IN ({$placeholders}) GROUP BY user_id",
        $ids
    ));
    foreach ((array) $comment_rows as $row) {
        $comment_map[(int) $row->user_id] = (int) $row->total;
    }
    return array($point_map, $comment_map);
}

add_filter('manage_users_columns', 'my_users_columns');
function my_users_columns($columns) {
    $columns['points'] = '金币';
    return $columns;
}
function output_my_users_columns($value, $column_name, $user_id) {
    if ($column_name == 'points') {
        list($point_map, $comment_map) = git_admin_users_stats_data();
        $jinbi = isset($point_map[(int) $user_id]) ? $point_map[(int) $user_id] : 0;
        if ($jinbi != "") {
            return $jinbi;
        } else {
            return '穷逼一个';
        }
    }
    return $value;
}
add_action('manage_users_custom_column', 'output_my_users_columns', 10, 3);
//本地头像
function git_user_avatar($column_headers) {
    $column_headers['local_avatar'] = '本地头像';
    return $column_headers;
}
add_filter('manage_users_columns', 'git_user_avatar');
function git_ripms_user_avatar($value, $column_name, $user_id) {
    if ($column_name == 'local_avatar') {
        $localavatar = get_user_meta($user_id, 'simple_local_avatar', true);
        if (empty($localavatar)) {
            $ret = '未设置';
            return $ret;
        } else {
            $ret = '已设置';
            return $ret;
        }
    }
    return $value;
}
add_action('manage_users_custom_column', 'git_ripms_user_avatar', 10, 3);
//用户增加评论数量
function git_users_comments($columns) {
    $columns['comments'] = '评论';
    return $columns;
}
add_filter('manage_users_columns', 'git_users_comments');
function git_show_users_comments($value, $column_name, $user_id) {
    if ($column_name == 'comments') {
        list($point_map, $comment_map) = git_admin_users_stats_data();
        $comments_counts = isset($comment_map[(int) $user_id]) ? $comment_map[(int) $user_id] : 0;
        if ($comments_counts != "") {
            return $comments_counts;
        } else {
            return '暂未评论';
        }
    }
    return $value;
}
add_action('manage_users_custom_column', 'git_show_users_comments', 10, 3);
// 添加一个字段保存IP地址
function git_log_ip($user_id) {
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    if ($ip !== '') {
        update_user_meta($user_id, 'signup_ip', $ip);
    }
}
add_action('user_register', 'git_log_ip');
// 添加“IP地址”这个栏目
function git_signup_ip($column_headers) {
    $column_headers['signup_ip'] = 'IP地址';
    return $column_headers;
}
add_filter('manage_users_columns', 'git_signup_ip');
function git_ripms_columns($value, $column_name, $user_id) {
    if ($column_name == 'signup_ip') {
        $ip = get_user_meta($user_id, 'signup_ip', true);
        if ($ip != "") {
            $ret = $ip;
            return $ret;
        } else {
            $ret = '没有记录';
            return $ret;
        }
    }
    return $value;
}
add_action('manage_users_custom_column', 'git_ripms_columns', 10, 3);
// 创建一个新字段存储用户登录时间
function git_insert_last_login($login) {
    $user = get_user_by('login', $login);
    if ($user) {
        update_user_meta($user->ID, 'last_login', current_time('mysql'));
    }
}
add_action('wp_login', 'git_insert_last_login');
// 添加一个新栏目“上次登录”
function git_add_last_login_column($columns) {
    $columns['last_login'] = '上次登录';
    unset($columns['name']);
    return $columns;
}
add_filter('manage_users_columns', 'git_add_last_login_column');
// 显示登录时间到新增栏目
function git_add_last_login_column_value($value, $column_name, $user_id) {
    if ($column_name == 'last_login') {
        $login = get_user_meta($user_id, 'last_login', true);
        if ($login != "") {
            $ret = $login;
            return $ret;
        } else {
            $ret = '暂未登录';
            return $ret;
        }
    }
    return $value;
}
add_action('manage_users_custom_column', 'git_add_last_login_column_value', 10, 3);

//后台登录和注册数学验证码
    function git_captcha_transient_key($challenge_id) {
        return 'git_captcha_' . hash('sha256', (string) $challenge_id);
    }

    function git_captcha_signature($challenge_id, $form_type) {
        return hash_hmac('sha256', $challenge_id . '|' . $form_type, wp_salt('auth'));
    }

    function git_captcha_reset() {
        global $wpdb;
        $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like('_transient_git_captcha_') . '%', $wpdb->esc_like('_transient_timeout_git_captcha_') . '%'));
        git_pay_rate_reset('captcha_fail', 0, '');
    }

    function git_render_captcha_fields($form_type) {
        if (!git_get_option('git_admin_captcha')) return;
        $num1 = random_int(0, 20);
        $num2 = random_int(0, 20);
        $challenge_id = bin2hex(random_bytes(16));
        set_transient(git_captcha_transient_key($challenge_id), array(
            'answer' => $num1 + $num2,
            'form' => $form_type,
            'expires' => time() + 600,
        ), 600);
        $signature = git_captcha_signature($challenge_id, $form_type);
        echo "<p><label for='sum'> {$num1} + {$num2} = ?<br />" .
            "<input type='text' name='sum' class='input' value='' size='25' tabindex='4'>" .
            "<input type='hidden' name='challenge_id' value='" . esc_attr($challenge_id) . "'>" .
            "<input type='hidden' name='challenge_sig' value='" . esc_attr($signature) . "'>" .
            "</label></p>";
    }

    function git_add_login_fields() {
        git_render_captcha_fields('login');
    }
    add_action('login_form', 'git_add_login_fields');

    function git_add_register_fields() {
        git_render_captcha_fields('register');
    }
    add_action('register_form', 'git_add_register_fields');

    function git_validate_captcha($form_type) {
        if (!git_get_option('git_admin_captcha')) return true;
        if (strtoupper(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '') !== 'POST') {
            return true;
        }
        if (git_pay_rate_is_limited('captcha_fail', 0, '', 20)) {
            return new WP_Error('captcha_rate_limited', '验证码尝试次数过多，请稍后再试。');
        }
        $challenge_id = isset($_POST['challenge_id']) && is_string($_POST['challenge_id']) ? sanitize_text_field(wp_unslash($_POST['challenge_id'])) : '';
        $challenge_sig = isset($_POST['challenge_sig']) && is_string($_POST['challenge_sig']) ? sanitize_text_field(wp_unslash($_POST['challenge_sig'])) : '';
        $sum = isset($_POST['sum']) && is_string($_POST['sum']) ? trim((string) wp_unslash($_POST['sum'])) : '';
        if ($challenge_id === '' || $challenge_sig === '' || !hash_equals(git_captcha_signature($challenge_id, $form_type), $challenge_sig)) {
            git_pay_rate_hit('captcha_fail', 0, '');
            return new WP_Error('captcha_invalid', '验证码校验失败，请返回重试。');
        }
        $key = git_captcha_transient_key($challenge_id);
        $data = get_transient($key);
        delete_transient($key);
        if (!is_array($data) || ($data['form'] ?? '') !== $form_type || (int) ($data['expires'] ?? 0) < time()) {
            git_pay_rate_hit('captcha_fail', 0, '');
            return new WP_Error('captcha_expired', '验证码已过期，请刷新页面重试。');
        }
        if ($sum === '' || !preg_match('/^\d+$/', $sum) || (int) $sum !== (int) $data['answer']) {
            git_pay_rate_hit('captcha_fail', 0, '');
            return new WP_Error('captcha_wrong', '验证码错误，请重试。');
        }
        return true;
    }

    function git_login_captcha_validate() {
        if (!git_get_option('git_admin_captcha')) return;
        if (strtoupper(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '') !== 'POST') {
            return;
        }
        $result = git_validate_captcha('login');
        if (is_wp_error($result)) {
            wp_die(esc_html($result->get_error_message()), '登录失败', array('response' => 403));
        }
    }
    add_action('login_form_login', 'git_login_captcha_validate');

    function git_register_captcha_validate($user_login, $user_email, $errors) {
        if (!git_get_option('git_admin_captcha')) return;
        $result = git_validate_captcha('register');
        if (is_wp_error($result) && is_object($errors) && method_exists($errors, 'add')) {
            $errors->add($result->get_error_code(), $result->get_error_message());
        }
    }
    add_action('register_post', 'git_register_captcha_validate', 10, 3);

//限制每个IP的注册数量
    function git_registration_ip_key() {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : 'unknown';
        return 'git_regip_' . substr(hash_hmac('sha256', $ip, wp_salt('auth')), 0, 32);
    }

    function git_registration_ip_reset() {
        global $wpdb;
        $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like('git_regip_') . '%'));
    }

    function git_registration_ip_reserve($limit) {
        global $wpdb;
        $limit = (int) $limit;
        if ($limit < 1) {
            return true;
        }
        $key = git_registration_ip_key();
        $wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, '0', 'no')", $key));
        $updated = $wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value = CAST(option_value AS UNSIGNED) + 1 WHERE option_name = %s AND CAST(option_value AS UNSIGNED) < %d", $key, $limit));
        if ((int) $updated === 1) {
            $GLOBALS['git_registration_ip_key'] = $key;
            add_action('user_register', 'git_registration_ip_confirm', 1, 1);
            add_action('shutdown', 'git_registration_ip_release_pending');
            return true;
        }
        return false;
    }

    function git_registration_ip_confirm($user_id) {
        if (!empty($GLOBALS['git_registration_ip_key'])) {
            $GLOBALS['git_registration_ip_key'] = '';
        }
    }

    function git_registration_ip_release_pending() {
        if (empty($GLOBALS['git_registration_ip_key'])) {
            return;
        }
        global $wpdb;
        $key = (string) $GLOBALS['git_registration_ip_key'];
        $GLOBALS['git_registration_ip_key'] = '';
        $wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value = GREATEST(CAST(option_value AS UNSIGNED) - 1, 0) WHERE option_name = %s", $key));
    }

    function git_registration_ip_errors($errors) {
        if (!git_get_option('git_regist_ips')) return $errors;
        if ($errors->has_errors()) {
            return $errors;
        }
        $limit = (int) git_get_option('git_regist_ips_num');
        if ($limit > 0 && !git_registration_ip_reserve($limit)) {
            $errors->add('registration_ip_limit', '该IP注册用户超过上限，无法继续注册！');
        }
        return $errors;
    }
    add_filter('registration_errors', 'git_registration_ip_errors', 20, 1);
