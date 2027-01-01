<?php

//新文章同步到新浪微博
function post_to_sina_weibo($post_ID) {
    if (get_post_meta($post_ID, 'git_weibo_sync', true) == 1) return;
    $get_post_info = get_post($post_ID);
    $get_post_centent = get_post($post_ID)->post_content;
    $get_post_title = get_post($post_ID)->post_title;
    if ($get_post_info->post_status == 'publish' && $_POST['original_post_status'] != 'publish') {
        $appkey = git_get_option('git_wbapky_b');
        $username = git_get_option('git_wbuser_b');
        $userpassword = git_get_option('git_wbpasd_b');
        $request = new WP_Http;
        $keywords = "";
        $tags = wp_get_post_tags($post_ID);
        foreach ($tags as $tag) {
            $keywords = $keywords . '#' . $tag->name . "#";
        }
        $string1 = '【' . strip_tags($get_post_title) . '】：';
        $string2 = $keywords . ' [阅读全文]：' . get_permalink($post_ID);
        /* 微博字数控制，避免超标同步失败 */
        $wb_num = (138 - WeiboLength($string1 . $string2)) * 2;
        $status = $string1 . mb_strimwidth(strip_tags(apply_filters('the_content', $get_post_centent)) , 0, $wb_num, '...') . $string2;
        $api_url = 'https://api.weibo.com/2/statuses/update.json';
        $body = array(
            'status' => $status,
            'source' => $appkey
        );
        $headers = array(
            'Authorization' => 'Basic ' . base64_encode("$username:$userpassword")
        );
        $result = $request->post($api_url, array(
            'body' => $body,
            'headers' => $headers
        ));
        /* 若同步成功，则给新增自定义栏目git_weibo_sync，避免以后更新文章重复同步 */
        add_post_meta($post_ID, 'git_weibo_sync', 1, true);
    }
}
if (git_get_option('git_sinasync_b')) {
    add_action('publish_post', 'post_to_sina_weibo', 0);
}


/*
//获取微博字符长度函数
*/
function WeiboLength($str) {
    $arr = arr_split_zh($str); //先将字符串分割到数组中
    foreach ($arr as $v) {
        $temp = ord($v); //转换为ASCII码
        if ($temp > 0 && $temp < 127) {
            $len = $len + 0.5;
        } else {
            $len++;
        }
    }
    return ceil($len); //加一取整

}
/*
//拆分字符串函数,只支持 gb2312编码
//参考：http://u-czh.iteye.com/blog/1565858
*/
function arr_split_zh($tempaddtext) {
    $tempaddtext = iconv("UTF-8", "GBK//IGNORE", $tempaddtext);
    $cind = 0;
    $arr_cont = array();
    for ($i = 0; $i < strlen($tempaddtext); $i++) {
        if (strlen(substr($tempaddtext, $cind, 1)) > 0) {
            if (ord(substr($tempaddtext, $cind, 1)) < 0xA1) { //如果为英文则取1个字节
                array_push($arr_cont, substr($tempaddtext, $cind, 1));
                $cind++;
            } else {
                array_push($arr_cont, substr($tempaddtext, $cind, 2));
                $cind+= 2;
            }
        }
    }
    foreach ($arr_cont as & $row) {
        $row = iconv("gb2312", "UTF-8", $row);
    }
    return $arr_cont;
}


//百度收录提示
if (git_get_option('git_baidurecord_b') && function_exists('curl_init')) {
    function baidu_check($url, $post_id){
        $baidu_record = get_post_meta($post_id, 'baidu_record', true);
        if ($baidu_record != 1) {
            $url = 'http://www.baidu.com/s?wd=' . $url;
            $curl = curl_init();
            curl_setopt($curl, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
            curl_setopt($curl, CURLOPT_URL, $url);
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
            $rs = curl_exec($curl);
            curl_close($curl);
            if (!strpos($rs, '没有找到该URL，您可以直接访问') && !strpos($rs, '很抱歉，没有找到与')) {
                update_post_meta($post_id, 'baidu_record', 1) || add_post_meta($post_id, 'baidu_record', 1, true);
                return 1;
            } else {
                return 0;
            }
        } else {
            return 1;
        }
    }
    function baidu_record($post_id = null){
        $post_id = null === $post_id ? get_the_ID() : $post_id;
        if (baidu_check(get_permalink($post_id), $post_id) == 1) {
            echo '<a target="_blank" title="点击查看" rel="external nofollow" href="http://www.baidu.com/s?wd=' . get_the_title() . '">已收录</a>';
        } else {
            echo '<a style="color:red;" rel="external nofollow" title="点击提交，谢谢您！" target="_blank" href="http://zhanzhang.baidu.com/sitesubmit/index?sitename=' . get_permalink() . '">未收录</a>';
        }
    }
}

//七牛CDN
if (!is_admin() && git_get_option('git_qncdn_b')) {
    add_action('wp_loaded', 'Googlo_ob_start');
    function Googlo_ob_start() {
        ob_start('Googlo_qiniu_cdn_replace');
    }
    function Googlo_qiniu_cdn_replace($html) {
        $local_host = home_url(); //博客域名
        $qiniu_host = git_get_option('git_cdnurl_b'); //七牛域名
        $cdn_exts = git_get_option('git_cdnurl_format'); //扩展名（使用|分隔）
        $cdn_dirs = git_get_option('git_cdnurl_dir'); //目录（使用|分隔）
        $cdn_dirs = str_replace('-', '\-', $cdn_dirs);
        if ($cdn_dirs) {
            $regex = '/' . str_replace('/', '\/', $local_host) . '\/((' . $cdn_dirs . ')\/[^\s\?\\\'\"\;\>\<]{1,}.(' . $cdn_exts . '))([\"\\\'\s\?]{1})/';
            $html = preg_replace($regex, $qiniu_host . '/$1$4', $html);
        } else {
            $regex = '/' . str_replace('/', '\/', $local_host) . '\/([^\s\?\\\'\"\;\>\<]{1,}.(' . $cdn_exts . '))([\"\\\'\s\?]{1})/';
            $html = preg_replace($regex, $qiniu_host . '/$1$3', $html);
        }
        return $html;
    }
}

//CDN水印
if (git_get_option('git_cdn_water')) {
    function cdn_water($content){
        if (get_post_type() == 'post') {
            $pattern = "/<img(.*?)src=('|\")(.*?).(bmp|gif|jpeg|jpg|png)('|\")(.*?)>/i";
            $replacement = '<img$1src=$2$3.$4!water.jpg$5$6>';
            $content = preg_replace($pattern, $replacement, $content);
        }
        return $content;
    }
    add_filter('the_content', 'cdn_water');
}

//自动替换媒体库图片的域名
if (is_admin() && git_get_option('git_cdnurl_b') && git_get_option('git_adminqn_b')) {
    function attachment_replace($text) {
        $replace = array(
             home_url()  => git_get_option('git_cdnurl_b')
        );
        $text = str_replace(array_keys($replace) , $replace, $text);
        return $text;
    }
    add_filter('wp_get_attachment_url', 'attachment_replace');
}

//百度主动推送
if (git_get_option('git_sitemap_api')) {
    function Git_Baidu_Submit($post_ID) {
        if (get_post_meta($post_ID, 'git_baidu_submit', true) == 1) return;
        $url = get_permalink($post_ID);
        $api = git_get_option('git_sitemap_api');
        $request = new WP_Http;
        $result = $request->request($api, array(
            'method' => 'POST',
            'body' => $url,
            'headers' => 'Content-Type: text/plain'
        ));
        if ( is_array( $result ) && !is_wp_error($result) && $result['response']['code'] == '200' ) {
            error_log('baidu_submit_result：'.$result['body']);
            $result = json_decode($result['body'], true);
        }
        if (is_array($result) && array_key_exists('success', $result)) {
            add_post_meta($post_ID, 'git_baidu_submit', 1, true);
        }
    }
    add_action('publish_post', 'Git_Baidu_Submit', 0);
}

//强制微信登录
if(git_get_option('git_weauth_oauth') && git_get_option('git_weauth_oauth_force')){
add_filter( 'login_url', 'force_weauth_login_url', 10, 3 );
add_filter( 'register_url', 'force_weauth_register_url', 10, 3 );
}
function force_weauth_login_url( $login_url, $redirect, $force_reauth ){
    $login_url = git_page_url('weauth', home_url('/'));
    if ( ! empty( $redirect ) ) {
        $login_url = add_query_arg( 'redirect_to', urlencode( $redirect ), $login_url );
    }
    if ( $force_reauth ) {
        $login_url = add_query_arg( 'reauth', '1', $login_url );
    }
    return $login_url;
}
function force_weauth_register_url( $register_url ){
		$register_url = git_page_url('weauth', home_url('/'));
		return $register_url;
}

//在登录框添加额外的微信登录
if(git_get_option('git_weauth_oauth')){
function weixin_login_button() {
    echo '<p><a class="button button-large" href="'.esc_url(git_page_url('weauth', home_url('/'))).'">微信登录</a></p><br>';
}
add_action('login_form', 'weixin_login_button');

function weixin_login_middle() {
    return '<p><a class="lhb" href="'.esc_url(git_page_url('weauth', home_url('/'))).'">微信登录</a></p><br>';
};
add_filter( 'login_form_middle', 'weixin_login_middle', 10, 1 );

}

//评论微信推送
if (git_get_option('git_Server') && !is_admin()) {
    function sc_send($comment_id) {
        $text = '网站上有新的评论，请及时查看'; //微信推送信息标题
        $comment = get_comment($comment_id);
        $desp = '' . $comment->comment_content . '
***
<br>
* 评论人 ：' . get_comment_author($comment_id) . '
* 文章标题 ：' . get_the_title() . '
* 文章链接 ：' . get_the_permalink($comment->comment_post_ID) . '
	'; //微信推送内容正文
        $key = git_get_option('git_Server_key');
        $postdata = http_build_query(array(
            'text' => $text,
            'desp' => $desp
        ));
        $opts = array(
            'http' => array(
                'method' => 'POST',
                'header' => 'Content-type: application/x-www-form-urlencoded',
                'content' => $postdata
            )
        );
        $context = stream_context_create($opts);
        return $result = file_get_contents('http://sc.ftqq.com/' . $key . '.send', false, $context);
    }
    add_action('comment_post', 'sc_send', 19, 2);
}

//增加B站视频
wp_embed_unregister_handler('bili');
function wp_bili($matches, $attr, $url, $rawattr) {
    if (git_is_mobile()) {
        $height = 200;
    } else {
        $height = 480;
    }
    $iframe = '<iframe width=100% height=' . $height . 'px src="//www.bilibili.com/blackboard/player.html?aid=' . esc_attr($matches[1]) . '" scrolling="no" border="0" framespacing="0" frameborder="no"></iframe>';
    return apply_filters('iframe_bili', $iframe, $matches, $attr, $url, $ramattr);
}
wp_embed_register_handler('bili_iframe', '#https://www.bilibili.com/video/av(.*?)/#i', 'wp_bili');

//bing美图自定义登录页面背景
function custom_login_head() {
    if (git_get_option('git_loginbg')) {
        $imgurl = git_get_option('git_loginbg');
    } else {
        $imgurl = get_transient('Bing_img');
        if (false === $imgurl || !is_string($imgurl) || $imgurl === '') {
            $imgurl = '';
            $response = curl_post('https://cn.bing.com/HPImageArchive.aspx?format=js&idx=0&n=1', '', '', 5);
            if (is_array($response) && empty($response['code']) && isset($response['data']) && is_string($response['data'])) {
                $arr = json_decode($response['data']);
                if (isset($arr->images[0]->url) && is_string($arr->images[0]->url)) {
                    $imgurl = 'https://cn.bing.com' . $arr->images[0]->url;
                }
            }
            if ($imgurl !== '') {
                set_transient('Bing_img', $imgurl, 60 * 60 * 24);
            } else {
                $imgurl = GIT_URL . '/assets/img/header.jpg';
            }
        }
    }
    if (defined('UM_DIR')) {
        echo '<style type="text/css">#um_captcha{width:170px!important;}</style>';
    }
    echo '<style type="text/css">#reg_passmail{display:none!important}body{background: url(' . esc_url($imgurl) . ') center center no-repeat;-moz-background-size: cover;-o-background-size: cover;-webkit-background-size: cover;background-size: cover;background-attachment: fixed;}.login label,a {font-weight: bold;}.login-action-register #login{padding: 5% 0 0;}.login p {line-height: 1;}.login form {margin-top: 10px;padding: 16px 24px 16px;}h1 a { background-image:url(' . esc_url(home_url('/favicon.ico')) . ')!important;width:32px;height:32px;-webkit-border-radius:50px;-moz-border-radius:50px;border-radius:50px;}#registerform,#loginform {background-color:rgba(251,251,251,0.3)!important;}.login label,a{color:#000!important;}form label input{margin-top:10px!important;}@media screen and (max-width:600px){.login-action-register h1 {display: none;}.login-action-register #login{top:50%!important;}}</style>';
}
add_action('login_head', 'custom_login_head');

// add youku using iframe
function wp_iframe_handler_youku($matches, $attr, $url, $rawattr) {
    if (git_is_mobile()) {
        $height = 200;
    } else {
        $height = 485;
    }
    $iframe = '<iframe width=100% height=' . $height . 'px src="http://player.youku.com/embed/' . esc_attr($matches[1]) . '" frameborder=0 allowfullscreen></iframe>';
    return apply_filters('iframe_youku', $iframe, $matches, $attr, $url, $ramattr);
}
wp_embed_register_handler('youku_iframe', '#http://v.youku.com/v_show/id_(.*?).html#i', 'wp_iframe_handler_youku');
wp_embed_unregister_handler('youku');

////////////////weauth//////////////

function git_weauth_code_hash($code) {
    return hash_hmac('sha256', strtoupper((string) $code), wp_salt('auth'));
}

function git_weauth_normalize_code($content) {
    $code = preg_replace('/[^A-Za-z0-9]/', '', (string) $content);
    $code = strtoupper($code);
    return strlen($code) === 8 ? $code : '';
}

function git_weauth_session_cookie_name() {
    return 'git_weauth_sid';
}

function git_weauth_set_session_cookie($ticket, $ttl = 300) {
    setcookie(git_weauth_session_cookie_name(), $ticket, array(
        'expires' => time() + (int) $ttl,
        'path' => defined('COOKIEPATH') && COOKIEPATH ? COOKIEPATH : '/',
        'secure' => is_ssl(),
        'httponly' => true,
        'samesite' => 'Lax',
    ));
}

function git_weauth_clear_session_cookie() {
    setcookie(git_weauth_session_cookie_name(), '', array(
        'expires' => time() - 3600,
        'path' => defined('COOKIEPATH') && COOKIEPATH ? COOKIEPATH : '/',
        'secure' => is_ssl(),
        'httponly' => true,
        'samesite' => 'Lax',
    ));
}

function git_weauth_current_session() {
    $name = git_weauth_session_cookie_name();
    if (empty($_COOKIE[$name]) || !is_string($_COOKIE[$name])) {
        return null;
    }
    $ticket = (string) $_COOKIE[$name];
    if (!preg_match('/^[0-9a-f]{32}$/', $ticket)) {
        return null;
    }
    $hash = hash('sha256', $ticket);
    $data = get_transient('git_weauth_sid_' . $hash);
    if (!is_array($data)) {
        return null;
    }
    return array('ticket' => $ticket, 'hash' => $hash, 'data' => $data);
}

function git_weauth_session_rate_limited() {
    return git_pay_rate_is_limited('weauth_session', 0, '', 30);
}

function git_weauth_issue_login_session() {
    if (git_weauth_session_rate_limited()) {
        return array('error' => 'rate_limited');
    }
    $existing = git_weauth_current_session();
    if ($existing) {
        if (!empty($existing['data']['code_hash'])) {
            delete_transient('git_weauth_code_' . $existing['data']['code_hash']);
        }
        delete_transient('git_weauth_sid_' . $existing['hash']);
    }
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $bytes = random_bytes(8);
        $candidate = '';
        for ($i = 0; $i < 8; $i++) {
            $candidate .= $alphabet[ord($bytes[$i]) & 31];
        }
        if (!get_transient('git_weauth_code_' . git_weauth_code_hash($candidate))) {
            $code = $candidate;
            break;
        }
    }
    if ($code === '') {
        return array('error' => 'code_failed');
    }
    $ticket = bin2hex(random_bytes(16));
    $hash = hash('sha256', $ticket);
    $code_hash = git_weauth_code_hash($code);
    $ttl = 300;
    set_transient('git_weauth_sid_' . $hash, array(
        'status' => 'pending',
        'user_id' => 0,
        'created' => time(),
        'code_hash' => $code_hash,
    ), $ttl);
    set_transient('git_weauth_code_' . $code_hash, $hash, $ttl);
    git_weauth_set_session_cookie($ticket, $ttl);
    git_pay_rate_hit('weauth_session', 0, '');
    return array('code' => $code, 'ticket' => $ticket, 'expires_at' => time() + $ttl);
}

function git_weauth_check_signature($token, $timestamp, $nonce, $signature) {
    if (!is_string($token) || $token === '' || !is_string($timestamp) || $timestamp === '' || !is_string($nonce) || $nonce === '' || !is_string($signature) || $signature === '') {
        return false;
    }
    $parts = array($token, $timestamp, $nonce);
    sort($parts, SORT_STRING);
    $expected = sha1(implode('', $parts));
    return hash_equals($expected, strtolower($signature));
}

function git_weauth_reply_xml($to_user, $from_user, $content) {
    $safe = function ($value) {
        return str_replace(']]>', ']]]]><![CDATA[>', (string) $value);
    };
    return '<xml><ToUserName><![CDATA[' . $safe($to_user) . ']]></ToUserName><FromUserName><![CDATA[' . $safe($from_user) . ']]></FromUserName><CreateTime>' . time() . '</CreateTime><MsgType><![CDATA[text]]></MsgType><Content><![CDATA[' . $safe($content) . ']]></Content></xml>';
}

function git_weauth_ensure_user($openid) {
    $openid = trim((string) $openid);
    if ($openid === '' || strlen($openid) > 128) {
        return 0;
    }
    $users = get_users(array(
        'meta_key' => 'wx_openid',
        'meta_value' => $openid,
        'number' => 1,
    ));
    if (!is_wp_error($users) && count($users) > 0) {
        return (int) $users[0]->ID;
    }
    $hash = hash('sha256', $openid);
    $login = 'wx_' . substr($hash, 0, 32);
    $suffix = 1;
    while (username_exists($login)) {
        $login = 'wx_' . substr($hash, 0, 28) . '_' . $suffix;
        $suffix++;
        if ($suffix > 100) {
            return 0;
        }
    }
    $display = '微信用户_' . substr($hash, 0, 6);
    $had_register_hook = has_action('user_register', 'git_register_extra_fields');
    if ($had_register_hook !== false) {
        remove_action('user_register', 'git_register_extra_fields', 100);
    }
    $user_id = wp_insert_user(array(
        'user_login' => $login,
        'user_pass' => wp_generate_password(32, true, true),
        'user_email' => '',
        'display_name' => $display,
        'nickname' => $display,
        'role' => 'subscriber',
    ));
    if ($had_register_hook !== false) {
        add_action('user_register', 'git_register_extra_fields', 100);
    }
    if (is_wp_error($user_id)) {
        error_log('WeChat user creation failed: ' . $user_id->get_error_message());
        return 0;
    }
    update_user_meta($user_id, 'wx_openid', $openid);
    update_user_meta($user_id, 'git_email_verified', 0);
    return (int) $user_id;
}

function git_weauth_handle_callback() {
    $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper((string) $_SERVER['REQUEST_METHOD']) : 'GET';
    $token = (string) git_get_option('git_weauth_mp_token');
    $signature = isset($_GET['signature']) && is_scalar($_GET['signature']) ? (string) wp_unslash($_GET['signature']) : '';
    $timestamp = isset($_GET['timestamp']) && is_scalar($_GET['timestamp']) ? (string) wp_unslash($_GET['timestamp']) : '';
    $nonce = isset($_GET['nonce']) && is_scalar($_GET['nonce']) ? (string) wp_unslash($_GET['nonce']) : '';
    $signature_valid = git_weauth_check_signature($token, $timestamp, $nonce, $signature);
    $time_ok = $timestamp !== '' && abs(time() - (int) $timestamp) <= 300;

    if (git_pay_rate_is_limited('weauth_callback_invalid', 0, '', 30)) {
        status_header(429);
        exit;
    }
    if (!$signature_valid || !$time_ok) {
        git_pay_rate_hit('weauth_callback_invalid', 0, '');
        status_header(403);
        exit;
    }
    if ($method === 'GET') {
        $echostr = isset($_GET['echostr']) && is_scalar($_GET['echostr']) ? (string) wp_unslash($_GET['echostr']) : '';
        if ($echostr !== '') {
            echo $echostr;
        }
        exit;
    }
    if ($method !== 'POST') {
        status_header(405);
        exit;
    }

    $raw = file_get_contents('php://input');
    if (!is_string($raw) || $raw === '' || strlen($raw) > 16384) {
        echo '';
        exit;
    }
    libxml_use_internal_errors(true);
    $xml = simplexml_load_string($raw, 'SimpleXMLElement', LIBXML_NONET);
    libxml_clear_errors();
    if (!$xml) {
        echo '';
        exit;
    }
    $msg_type = isset($xml->MsgType) ? trim((string) $xml->MsgType) : '';
    $openid = isset($xml->FromUserName) ? trim((string) $xml->FromUserName) : '';
    $content = isset($xml->Content) ? (string) $xml->Content : '';
    $msg_id = isset($xml->MsgId) ? trim((string) $xml->MsgId) : '';
    $to_user = isset($xml->ToUserName) ? trim((string) $xml->ToUserName) : '';
    $query_openid = isset($_GET['openid']) && is_scalar($_GET['openid']) ? trim((string) wp_unslash($_GET['openid'])) : '';
    if ($query_openid !== '' && !hash_equals($query_openid, $openid)) {
        echo '';
        exit;
    }
    $signed_replay_key = 'git_weauth_sig_' . hash_hmac('sha256', $signature . '|' . $timestamp . '|' . $nonce, wp_salt('auth'));
    if (get_transient($signed_replay_key)) {
        echo '';
        exit;
    }
    set_transient($signed_replay_key, 1, 600);
    if ($msg_id !== '') {
        $replay_key = 'git_weauth_msg_' . hash_hmac('sha256', $msg_id, wp_salt('auth'));
        if (get_transient($replay_key)) {
            echo '';
            exit;
        }
        set_transient($replay_key, 1, 600);
    }
    if ($msg_type !== 'text' || $openid === '') {
        echo '';
        exit;
    }
    $code = git_weauth_normalize_code($content);
    if ($code === '') {
        echo git_weauth_reply_xml($openid, $to_user, '验证码格式错误，请在网页刷新获取新的验证码。');
        exit;
    }
    $code_hash = git_weauth_code_hash($code);
    $sid_hash = get_transient('git_weauth_code_' . $code_hash);
    if (!is_string($sid_hash) || $sid_hash === '') {
        echo git_weauth_reply_xml($openid, $to_user, '验证码无效或已过期，请刷新网页重试。');
        exit;
    }
    $session = get_transient('git_weauth_sid_' . $sid_hash);
    if (!is_array($session) || ($session['status'] ?? '') !== 'pending') {
        delete_transient('git_weauth_code_' . $code_hash);
        echo git_weauth_reply_xml($openid, $to_user, '验证码无效或已过期，请刷新网页重试。');
        exit;
    }
    $user_id = git_weauth_ensure_user($openid);
    if (!$user_id) {
        echo git_weauth_reply_xml($openid, $to_user, '登录失败，请稍后重试。');
        exit;
    }
    $session['status'] = 'verified';
    $session['user_id'] = $user_id;
    set_transient('git_weauth_sid_' . $sid_hash, $session, 300);
    delete_transient('git_weauth_code_' . $code_hash);
    echo git_weauth_reply_xml($openid, $to_user, '登录成功，请返回网页继续。');
    exit;
}

function git_weauth_callback_init() {
    $request_path = parse_url(isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH);
    $callback_path = parse_url(home_url('/weauth-callback/'), PHP_URL_PATH);
    if (untrailingslashit((string) $request_path) === untrailingslashit((string) $callback_path)) {
        git_weauth_handle_callback();
    }
}
add_action('init', 'git_weauth_callback_init', 1);
