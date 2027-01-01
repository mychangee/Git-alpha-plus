<?php

if (phpversion() < 5.5) {
    wp_die('本主题不支持在PHP5.5以下版本运行，请升级PHP版本 ^_^');
}
/*定义一些常量*/
define('GIT_VER', wp_get_theme()->get('Version'));
define('GIT_URL', get_template_directory_uri());
add_action('after_setup_theme', 'deel_setup');
require ('admin/theme-options.php');
require ('admin/theme-widgets.php');
require ('admin/theme-metabox.php');
require ('include/func_load.php');
if (!defined('POINTS_CORE_DIR')) {
    require ('modules/points.php');
}
function deel_setup() {
    //添加主题特性
    add_theme_support('post-thumbnails');//缩略图设置
    add_theme_support('post-formats', array('aside')); //增加文章形式
    add_theme_support('custom-background', array(
        'default-image' => GIT_URL . '/assets/img/bg.png',
        'default-repeat' => 'repeat',
        'default-position-x' => 'left',
        'default-position-y' => 'top',
        'default-size' => 'auto',
        'default-attachment' => 'fixed'
    ));
    //移除WordPress 5.8的小工具区块编辑器
    remove_theme_support( 'widgets-block-editor' );
    add_editor_style('editor-style.css');
    //定义菜单
    if (function_exists('register_nav_menus')) {
        register_nav_menus(array(
            'nav' => '网站导航',
            'pagemenu' => '页面导航'
        ));
    }
}

//自定义ajax提醒
function git_err($ErrMsg) {
    header('HTTP/1.1 405 Method Not Allowed');
    //echo $ErrMsg;
    exit($ErrMsg);
}
//去除部分默认小工具
function unregister_d_widget() {
	unregister_widget('WP_Widget_Search');
	unregister_widget('WP_Widget_Recent_Comments');
	unregister_widget('WP_Widget_Tag_Cloud');
	unregister_widget('WP_Nav_Menu_Widget');
}
add_action('widgets_init', 'unregister_d_widget');
//添加后台左下角文字
function git_admin_footer_text($text){
    $text = '感谢使用<a target="_blank" href="https://gitcafe.net/" >Git主题 ' . GIT_VER . '</a>进行创作';
    return $text;
}
add_filter('admin_footer_text', 'git_admin_footer_text');

//显示数据库查询次数、查询时间及内存占用的代码
function git_performance($visible = false) {
    $stat = sprintf('%d 次查询 用时 %.3f 秒, 耗费了 %.2fMB 内存', get_num_queries() , timer_stop(0, 3) , memory_get_peak_usage() / 1024 / 1024);
    echo $visible ? $stat : "<!-- {$stat} -->";
}
add_action('wp_footer', 'git_performance', 20);

if (function_exists('register_sidebar')) {
    register_sidebar(array(
        'name' => '全站侧栏',
        'id' => 'widget_sitesidebar',
        'before_widget' => '<div class="widget %2$s">',
        'after_widget' => '</div>',
        'before_title' => '<div class="title"><h2>',
        'after_title' => '</h2></div>'
    ));
    register_sidebar(array(
        'name' => '首页侧栏',
        'id' => 'widget_sidebar',
        'before_widget' => '<div class="widget %2$s">',
        'after_widget' => '</div>',
        'before_title' => '<div class="title"><h2>',
        'after_title' => '</h2></div>'
    ));
    register_sidebar(array(
        'name' => '分类/标签/搜索页侧栏',
        'id' => 'widget_othersidebar',
        'before_widget' => '<div class="widget %2$s">',
        'after_widget' => '</div>',
        'before_title' => '<div class="title"><h2>',
        'after_title' => '</h2></div>'
    ));
    register_sidebar(array(
        'name' => '文章页侧栏',
        'id' => 'widget_postsidebar',
        'before_widget' => '<div class="widget %2$s">',
        'after_widget' => '</div>',
        'before_title' => '<div class="title"><h2>',
        'after_title' => '</h2></div>'
    ));
    register_sidebar(array(
        'name' => '页面侧栏',
        'id' => 'widget_pagesidebar',
        'before_widget' => '<div class="widget %2$s">',
        'after_widget' => '</div>',
        'before_title' => '<div class="title"><h2>',
        'after_title' => '</h2></div>'
    ));
}

//面包屑导航
function deel_breadcrumbs(){
    if (!is_single() || get_post_type() != 'post') {
        return false;
    }
    $categorys = get_the_category();
    if (empty($categorys) || is_wp_error($categorys)) {
        return false;
    }
    $category = $categorys[0];
    if (!$category || is_wp_error($category)) {
        return false;
    }
    $parents = get_category_parents($category->term_id, true, ' <small>></small> ');
    if (is_wp_error($parents)) {
        $parents = '';
    }
    return '<a title="返回首页" href="' . esc_url(home_url()) . '"><i class="fa fa-home"></i></a> <small>></small> ' . $parents . '<span class="muted">' . esc_html(get_the_title()) . '</span>';
}
// 本地第三方资源版本号
function git_vendor_asset_url($relative) {
    $relative = ltrim((string) $relative, '/');
    $file = get_template_directory() . '/' . $relative;
    $version = file_exists($file) ? (string) filemtime($file) : GIT_VER;
    return add_query_arg('ver', $version, GIT_URL . '/' . $relative);
}

function git_vendor_script_config($handle) {
    $configs = array(
        'qrious' => array('assets/vendor/qrious/4.0.2/qrious.min.js', array(), false),
        'sweetalert' => array('assets/vendor/sweetalert/2.0.0/sweetalert.min.js', array(), false),
        'jquery-snowfall' => array('assets/vendor/jquery-snowfall/1.7.4/snowfall.min.js', array(), false),
        'git-share' => array('assets/vendor/share/share.js', array(), true),
        'git-html5shiv' => array('assets/vendor/html5shiv/3.7.3/html5shiv.min.js', array(), false),
    );
    return isset($configs[$handle]) ? $configs[$handle] : null;
}

function git_register_vendor_script($handle) {
    $config = git_vendor_script_config($handle);
    if (!$config || wp_script_is($handle, 'registered')) {
        return;
    }
    list($relative, $deps, $in_footer) = $config;
    wp_register_script($handle, git_vendor_asset_url($relative), $deps, null, $in_footer);
}

function git_enqueue_vendor_script($handle) {
    git_register_vendor_script($handle);
    wp_enqueue_script($handle);
}

// 取消原有jQuery，加载自定义jQuery
function footerScript() {
    if (!is_admin()) {
        wp_deregister_script('jquery');
        if (git_get_option('git_jqcdn') == 'git_jqcdn_upai') {
            wp_register_script('jquery', git_vendor_asset_url('assets/vendor/jquery/1.8.3/jquery.min.js'), false, null, true); //底部加载,速度快,兼容差
        } else {
            wp_register_script('jquery', git_vendor_asset_url('assets/js/jquery.min.js'), false, null, false); //头部加载,速度慢,兼容好
        }
        wp_enqueue_script('jquery');
        wp_register_script('default', GIT_URL . '/assets/js/app.js', false, '1.0', true); //底部加载
        wp_enqueue_script('default');
        wp_register_style('style', GIT_URL . '/style.css', false, '1.0');
        wp_enqueue_style('style');

        git_register_vendor_script('qrious');
        git_register_vendor_script('sweetalert');
        git_register_vendor_script('jquery-snowfall');
        git_register_vendor_script('git-share');
        git_enqueue_vendor_script('git-html5shiv');
        if (is_single() && git_get_option('git_qr_b') && !git_is_mobile()) {
            wp_enqueue_script('qrious');
        }
        if (is_page_template('pages/chongzhi.php')) {
            wp_enqueue_script('qrious');
            wp_enqueue_script('sweetalert');
        }
        if (git_get_option('git_snow_b')) {
            wp_enqueue_script('jquery-snowfall');
        }
    }
}
add_action('wp_enqueue_scripts', 'footerScript');

/*
* 来自：https://wp-kama.ru/function/get_comment_reply_link
*/
function git_replace_comment_reply_link($link, $args, $comment, $post) {
	if (get_option('comment_registration') && !is_user_logged_in()) {
		$link = sprintf(
		                '<a rel="nofollow" class="comment-reply-login" href="%s">%s</a>',
		                esc_url(wp_login_url(get_permalink())),
		                $args['login_text']
		            );
	} else {
		$onclick = sprintf(
		                'return addComment.moveForm( "%1$s-%2$s", "%2$s", "%3$s", "%4$s" )',
		                $args['add_below'],
		                $comment->comment_ID,
		                $args['respond_id'],
		                $post->ID
		            );
		$link = sprintf(
		                "<a rel='nofollow' class='comment-reply-link' href='%s' onclick='%s' aria-label='%s'>%s</a>",
		                esc_url(add_query_arg('replytocom', $comment->comment_ID, get_permalink($post->ID))) . "#" . $args['respond_id'],
		                $onclick,
		                esc_attr(sprintf($args['reply_to_text'], $comment->comment_author)),
		                $args['reply_text']
		            );
	}
	return $link;
}
add_filter('comment_reply_link', 'git_replace_comment_reply_link', 10, 4);


if (!function_exists('deel_paging')) {
    function deel_paging(){
        $p = 4;
        if (is_singular()) {
            return;
        }
        global $wp_query, $paged;
        $max_page = $wp_query->max_num_pages;
        if ($max_page == 1) {
            return;
        }
        echo '<div class="pagination"><ul>';
        if (empty($paged)) {
            $paged = 1;
        }
        // echo '<span class="pages">Page: ' . $paged . ' of ' . $max_page . ' </span> ';
        echo '<li class="prev-page">';
        previous_posts_link('上一页');
        echo '</li>';
        if ($paged > $p + 1) {
            p_link(1, '<li>第一页</li>');
        }
        if ($paged > $p + 2) {
            echo "<li><span>&middot;&middot;&middot;</span></li>";
        }
        for ($i = $paged - $p; $i <= $paged + $p; $i++) {
            if ($i > 0 && $i <= $max_page) {
                $i == $paged ? print "<li class=\"active\"><span>{$i}</span></li>" : p_link($i);
            }
        }
        if ($paged < $max_page - $p - 1) {
            echo "<li><span> ... </span></li>";
        }
        //if ( $paged < $max_page - $p ) p_link( $max_page, '&raquo;' );
        echo '<li class="next-page">';
        next_posts_link('下一页');
        echo '</li>';
        // echo '<li><span>共 '.$max_page.' 页</span></li>';
        echo '</ul></div>';
    }
    function p_link($i, $title = '')
    {
        if ($title == '') {
            $title = "第 {$i} 页";
        }
        echo "<li><a href='", esc_html(get_pagenum_link($i)), "'>{$i}</a></li>";
    }
}
function deel_strimwidth($str, $start, $width, $trimmarker) {
    $output = preg_replace('/^(?:[\x00-\x7F]|[\xC0-\xFF][\x80-\xBF]+){0,' . $start . '}((?:[\x00-\x7F]|[\xC0-\xFF][\x80-\xBF]+){0,' . $width . '}).*/s', '\1', $str);
    return $output . $trimmarker;
}

if (!function_exists('deel_views')) {
    function deel_record_visitors(){
        if (is_singular()) {
            global $post;
            $post_ID = $post->ID;
            if ($post_ID) {
                $post_views = (int) get_post_meta($post_ID, 'views', true);
                if (!update_post_meta($post_ID, 'views', $post_views + 1)) {
                    add_post_meta($post_ID, 'views', 1, true);
                }
            }
        }
    }
    add_action('wp_head', 'deel_record_visitors');
    function deel_views($after = '')
    {
        global $post;
        $post_ID = $post->ID;
        $views = (int) get_post_meta($post_ID, 'views', true);
        echo $views, $after;
    }
}
//页面伪静态
if (git_get_option('git_pagehtml_b')) {
    function html_page_permalink(){
        global $wp_rewrite;
        if (!strpos($wp_rewrite->get_page_permastruct(), '.html')) {
            $wp_rewrite->page_structure = $wp_rewrite->page_structure . '.html';
        }
    }
    add_action('init', 'html_page_permalink', -1);

function git_search_url_rewrite() {
    if ( is_search() && ! empty( $_GET['s'] ) && !is_admin()) {
        wp_redirect( home_url( "/search/" ) . urlencode( get_query_var( 's' ) ) );
        exit();
    }
}
add_action( 'template_redirect', 'git_search_url_rewrite' );

}
//baidu分享
$dHasShare = false;
function deel_share() {
    if (!git_get_option('git_bdshare_b')) return false;
    echo '<span class="action action-share bdsharebuttonbox"><i class="fa fa-share-alt"></i>分享 (<span class="bds_count" data-cmd="count" title="累计分享0次">0</span>)<div class="action-popover"><div class="popover top in"><div class="arrow"></div><div class="popover-content"><a href="#" class="sinaweibo fa fa-weibo" data-cmd="tsina" title="分享到新浪微博"></a><a href="#" class="bds_qzone fa fa-star" data-cmd="qzone" title="分享到QQ空间"></a><a href="#" class="qq fa fa-qq" data-cmd="sqq" title="分享到QQ好友"></a><a href="#" class="bds_renren fa fa-renren" data-cmd="renren" title="分享到人人网"></a><a href="#" class="bds_weixin fa fa-weixin" data-cmd="weixin" title="分享到微信"></a><a href="#" class="bds_more fa fa-ellipsis-h" data-cmd="more"></a></div></div></div></span>';
    global $dHasShare;
    $dHasShare = true;
}

//搜索表单
function git_searchform() {
?>
<form method="get" class="searchform themeform" action="<?php echo get_option('home'); ?>">
   <div><input type="text" class="search" placeholder="<?php echo git_get_option('git_search_placeholder'); ?>" name="s" x-webkit-speech /></div>
</form>
</div>
</div>
<?php
}

//最新发布加new 单位'小时'
function deel_post_new($timer = '48') {
    $t = (strtotime(date("Y-m-d H:i:s")) - strtotime($post->post_date)) / 3600;
    if ($t < $timer) echo "<i>new</i>";
}
//修改评论表情调用路径
function deel_smilies_src($img_src, $img, $siteurl) {
    return GIT_URL . '/assets/img/smilies/' . $img;
}
add_filter('smilies_src', 'deel_smilies_src', 1, 10);
//自动勾选
function deel_add_checkbox() {
    echo '<label for="comment_mail_notify" class="checkbox inline" style="padding-top:0;"><input name="comment_mail_notify" id="comment_mail_notify" value="comment_mail_notify" checked="checked" type="checkbox">评论通知</label>';
}
add_action('comment_form', 'deel_add_checkbox');
//时间显示方式‘xx以前’
function time_ago($type = 'commennt', $day = 7) {
    $d = $type == 'post' ? 'get_post_time' : 'get_comment_time';
    if (time() - $d('U') > 60 * 60 * 24 * $day) return;
    echo ' (', human_time_diff($d('U') , strtotime(current_time('mysql', 0))) , '前)';
}
function timeago($ptime) {
    $ptime = strtotime($ptime);
    $etime = time() - $ptime;
    if ($etime < 1) return '刚刚';
    $interval = array(
        12 * 30 * 24 * 60 * 60 => '年前 (' . date('Y-m-d', $ptime) . ')',
        30 * 24 * 60 * 60 => '个月前 (' . date('m-d', $ptime) . ')',
        7 * 24 * 60 * 60 => '周前 (' . date('m-d', $ptime) . ')',
        24 * 60 * 60 => '天前',
        60 * 60 => '小时前',
        60 => '分钟前',
        1 => '秒前'
    );
    foreach ($interval as $secs => $str) {
        $d = $etime / $secs;
        if ($d >= 1) {
            $r = round($d);
            return $r . $str;
        }
    };
}
//评论样式
function deel_comment_list($comment, $args, $depth) {
    echo '<li ';
    comment_class();
    echo ' id="comment-' . get_comment_ID() . '">';
    //头像
    echo '<div class="c-avatar">';
    echo str_replace(' src=', ' data-original=', get_avatar($comment->comment_author_email, $size = '54', deel_avatar_default()));
    //内容
    echo '<div class="c-main" id="div-comment-' . get_comment_ID() . '">';
    echo str_replace(' src=', ' data-original=', convert_smilies(get_comment_text()));
    if ($comment->comment_approved == '0') {
        echo '<span class="c-approved">您的评论正在排队审核中，请稍后！</span><br />';
    }
    //信息
    echo '<div class="c-meta">';
    if ($comment->user_id !== '0') {
        echo '<span class="c-author"><a target="_blank" href="' . get_author_posts_url($comment->user_id) . '">' . get_comment_author() . '</a></span>';
    } else {
        echo '<span class="c-author">' . get_comment_author_link() . '</span>';
    }
    if ($comment->user_id == '1') {
        echo '<a title="博主认证" class="vip"></a>';
    } elseif (git_get_option('git_vip')) {
        echo get_author_class($comment->comment_author_email, $comment->user_id);
    }
    echo get_comment_time('Y-m-d H:i ');
    echo time_ago();
    if ($comment->comment_approved !== '0') {
        echo comment_reply_link(array_merge($args, array(
            'add_below' => 'div-comment',
            'depth' => $depth,
            'max_depth' => $args['max_depth']
        )));
        echo edit_comment_link('(编辑)', ' - ', '');
        if (git_get_option('git_ua_b')) echo '<span style="color: #ff6600;"> ' . user_agent($comment->comment_agent) . '</span>';
    }
    echo '</div>';
    echo '</div></div>';
}

//添加编辑器快捷按钮
function my_quicktags() {
    global $pagenow;
    if ($pagenow == 'post-new.php' || $pagenow == 'post.php') {
        wp_enqueue_script('my_quicktags', GIT_URL . '/assets/js/my_quicktags.js', array(
            'quicktags'
        ) , '1.0', true);
    }
};
add_action('admin_print_scripts', 'my_quicktags');
//过滤外文评论
if (git_get_option('git_spam_lang')) {
    function refused_spam_comments($commentdata){
        if (is_user_logged_in()) {
            return $commentdata;
        }
        $pattern = '/[一-龥]/u';
        $jpattern = '/[ぁ-ん]+|[ァ-ヴ]+/u';
        if (!preg_match($pattern, $commentdata['comment_content'])) {
            git_err('写点汉字吧，博主外语很捉急！You should type some Chinese word!');
        }
        if (preg_match($jpattern, $commentdata['comment_content'])) {
            git_err('日文滚粗！Japanese Get out！日本语出て行け！ You should type some Chinese word！');
        }
        return $commentdata;
    }
    add_filter('preprocess_comment', 'refused_spam_comments');
}
//屏蔽关键词，email，url，ip
if (git_get_option('git_spam_keywords')) {
    function Googlofuckspam($commentdata){
        if (is_user_logged_in()) {
            return $commentdata;
        }
        if (wp_blacklist_check($commentdata['comment_author'], $commentdata['comment_author_email'], $commentdata['comment_author_url'], $commentdata['comment_content'], $commentdata['comment_author_IP'], $commentdata['comment_agent'])) {
            header("Content-type: text/html; charset=utf-8");
            git_err('不好意思，您的评论违反本站评论规则');
        } else {
            return $commentdata;
        }
    }
    add_filter('preprocess_comment', 'Googlofuckspam');
}
//屏蔽长连接评论
if (git_get_option('git_spam_long') && !is_user_logged_in()) {
    function lang_url_spamcheck($approved, $commentdata)
    {
        return strlen($commentdata['comment_author_url']) > 50 ? 'spam' : $approved;
    }
    add_filter('pre_comment_approved', 'lang_url_spamcheck', 99, 2);
}
//屏蔽昵称，评论内容带链接的评论
if (git_get_option('git_spam_url')) {
    function Googlolink($commentdata){
        if (is_user_logged_in()) {
            return $commentdata;
        }
        $links = '/http:\\/\\/|https:\\/\\/|www\\./u';
        if (preg_match($links, $commentdata['comment_author']) || preg_match($links, $commentdata['comment_content'])) {
            git_err('在昵称和评论里面是不准发链接滴.');
        }
        return $commentdata;
    }
    add_filter('preprocess_comment', 'Googlolink');
}
//点赞
add_action('wp_ajax_nopriv_bigfa_like', 'bigfa_like');
add_action('wp_ajax_bigfa_like', 'bigfa_like');
function bigfa_like() {
    global $wpdb, $post;
    $id = filter_var($_POST["um_id"], FILTER_SANITIZE_NUMBER_INT);
    $action = $_POST["um_action"];
    if ($action == 'ding') {
        $bigfa_raters = get_post_meta($id, 'bigfa_ding', true);
        $expire = time() + 99999999;
        $domain = ($_SERVER['HTTP_HOST'] != 'localhost') ? $_SERVER['HTTP_HOST'] : false; // make cookies work with localhost
        setcookie('bigfa_ding_' . $id, $id, $expire, '/', $domain, false);
        if (!$bigfa_raters || !is_numeric($bigfa_raters)) {
            update_post_meta($id, 'bigfa_ding', 1);
        } else {
            update_post_meta($id, 'bigfa_ding', ($bigfa_raters + 1));
        }
        echo get_post_meta($id, 'bigfa_ding', true);
    }
    die;
}

if (!defined('GIT_PAY_ORDER_TTL')) {
    define('GIT_PAY_ORDER_TTL', 1800);
}
if (!defined('GIT_PAY_TOKEN_TTL')) {
    define('GIT_PAY_TOKEN_TTL', 600);
}

function git_pay_orders_table() {
    global $wpdb;
    return $wpdb->prefix . 'git_pay_orders';
}

function git_pay_now() {
    return gmdate('Y-m-d H:i:s');
}

function git_pay_orders_table_exists() {
    global $wpdb;
    $table = git_pay_orders_table();
    return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) === $table;
}

function git_pay_orders_install() {
    if (get_option('git_pay_orders_db_version') === '1' && git_pay_orders_table_exists()) {
        return;
    }
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    $table = git_pay_orders_table();
    $charset_collate = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE {$table} (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        order_id varchar(64) NOT NULL,
        order_type varchar(20) NOT NULL,
        post_id bigint(20) unsigned NULL,
        user_id bigint(20) unsigned NULL,
        amount int(11) NOT NULL DEFAULT 0,
        status varchar(20) NOT NULL DEFAULT 'pending',
        access_token_hash varchar(64) NULL,
        token_expires_at datetime NULL,
        legacy_code_hash varchar(64) NULL,
        expires_at datetime NULL,
        created_at datetime NOT NULL,
        updated_at datetime NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY order_id (order_id),
        UNIQUE KEY legacy_lookup (post_id, legacy_code_hash),
        KEY post_status (post_id, status),
        KEY user_status (user_id, status),
        KEY order_type_status (order_type, status)
    ) {$charset_collate};";
    dbDelta($sql);
    if (git_pay_orders_table_exists()) {
        update_option('git_pay_orders_db_version', '1');
        delete_transient('git_pay_orders_db_error');
    } else {
        set_transient('git_pay_orders_db_error', 'git_pay_orders table creation failed', HOUR_IN_SECONDS);
    }
}
add_action('after_setup_theme', 'git_pay_orders_install');

function git_pay_orders_admin_notice() {
    $error = get_transient('git_pay_orders_db_error');
    if ($error) {
        echo '<div class="notice notice-error"><p>' . esc_html($error) . '</p></div>';
    }
    if (!empty($_GET['post']) && ($warning = get_transient('git_pay_config_warning_' . absint($_GET['post'])))) {
        echo '<div class="notice notice-warning"><p>' . esc_html($warning) . '</p></div>';
    }
}
add_action('admin_notices', 'git_pay_orders_admin_notice');

function git_pay_orders_cleanup() {
    global $wpdb;
    if (!git_pay_orders_table_exists()) {
        return 0;
    }
    $table = git_pay_orders_table();
    $now = git_pay_now();
    $updated = $wpdb->query($wpdb->prepare(
        "UPDATE {$table} SET status = 'failed', updated_at = %s WHERE status = 'pending' AND expires_at IS NOT NULL AND expires_at < %s",
        $now,
        $now
    ));
    $count = $updated === false ? 0 : (int) $updated;
    update_option('git_pay_orders_last_cleanup', array(
        'count' => $count,
        'time' => $now,
    ), false);
    if ($count > 0) {
        error_log('Payjs order cleanup marked ' . $count . ' stale pending orders as failed');
    }
    return $count;
}
add_action('git_pay_orders_cleanup_hook', 'git_pay_orders_cleanup');

function git_pay_orders_schedule_cleanup() {
    if (!wp_next_scheduled('git_pay_orders_cleanup_hook')) {
        wp_schedule_event(time() + 300, 'hourly', 'git_pay_orders_cleanup_hook');
    }
}
add_action('after_setup_theme', 'git_pay_orders_schedule_cleanup', 20);

function git_order_id() {
    $table_exists = git_pay_orders_table_exists();
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $order_id = 'G' . bin2hex(random_bytes(12));
        if (!$table_exists || !git_pay_order_get($order_id)) {
            return $order_id;
        }
    }
    return 'G' . bin2hex(random_bytes(12));
}

function git_pay_order_get($order_id) {
    global $wpdb;
    if (!git_pay_orders_table_exists() || !is_string($order_id) || $order_id === '') {
        return null;
    }
    $table = git_pay_orders_table();
    return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE order_id = %s LIMIT 1", $order_id), ARRAY_A);
}

function git_pay_order_create($data) {
    global $wpdb;
    if (!git_pay_orders_table_exists()) {
        return false;
    }
    $now = git_pay_now();
    $row = array_merge(array(
        'order_id' => git_order_id(),
        'order_type' => 'paid_content',
        'post_id' => null,
        'user_id' => null,
        'amount' => 0,
        'status' => 'pending',
        'access_token_hash' => null,
        'token_expires_at' => null,
        'legacy_code_hash' => null,
        'expires_at' => gmdate('Y-m-d H:i:s', time() + GIT_PAY_ORDER_TTL),
        'created_at' => $now,
        'updated_at' => $now,
    ), $data);
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $result = $wpdb->insert(git_pay_orders_table(), $row);
        if ($result) {
            return $row['order_id'];
        }
        if (stripos((string) $wpdb->last_error, 'order_id') === false) {
            break;
        }
        $row['order_id'] = git_order_id();
    }
    return false;
}

function git_pay_order_update($order_id, $data) {
    global $wpdb;
    if (!git_pay_orders_table_exists()) {
        return false;
    }
    $data['updated_at'] = git_pay_now();
    return $wpdb->update(git_pay_orders_table(), $data, array('order_id' => $order_id));
}

function git_pay_order_set_token($order_id) {
    $token = bin2hex(random_bytes(16));
    $updated = git_pay_order_update($order_id, array(
        'access_token_hash' => hash('sha256', $token),
        'token_expires_at' => gmdate('Y-m-d H:i:s', time() + GIT_PAY_TOKEN_TTL),
    ));
    return $updated === false ? false : $token;
}

function git_pay_order_issue_token($order_id, $post_id) {
    $order = git_pay_order_get($order_id);
    if (!$order || $order['status'] !== 'paid') {
        return false;
    }
    if (!in_array($order['order_type'], array('paid_content', 'legacy'), true)) {
        return false;
    }
    if ((int) $order['post_id'] !== (int) $post_id) {
        return false;
    }
    return git_pay_order_set_token($order_id);
}

function git_pay_order_validate_token($order_id, $post_id, $token) {
    global $wpdb;
    $order = git_pay_order_get($order_id);
    if (!$order || $order['status'] !== 'paid') {
        return false;
    }
    if (!in_array($order['order_type'], array('paid_content', 'legacy'), true) || (int) $order['post_id'] !== (int) $post_id) {
        return false;
    }
    if (empty($order['access_token_hash']) || empty($order['token_expires_at']) || strtotime($order['token_expires_at']) < time()) {
        return false;
    }
    if (!is_string($token) || !hash_equals($order['access_token_hash'], hash('sha256', $token))) {
        return false;
    }
    $wpdb->update(git_pay_orders_table(), array(
        'access_token_hash' => null,
        'token_expires_at' => null,
        'updated_at' => git_pay_now(),
    ), array('order_id' => $order_id));
    return true;
}

function git_legacy_order_for_code($post_id, $code) {
    global $wpdb;
    if (!git_pay_orders_table_exists()) {
        return false;
    }
    $table = git_pay_orders_table();
    $code_hash = hash_hmac('sha256', $code, wp_salt('auth'));
    $order = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM {$table} WHERE post_id = %d AND order_type = 'legacy' AND legacy_code_hash = %s LIMIT 1",
        $post_id,
        $code_hash
    ), ARRAY_A);
    if ($order) {
        return $order;
    }
    $order_id = git_order_id();
    $created = git_pay_order_create(array(
        'order_id' => $order_id,
        'order_type' => 'legacy',
        'post_id' => $post_id,
        'amount' => 0,
        'status' => 'paid',
        'legacy_code_hash' => $code_hash,
        'expires_at' => null,
    ));
    if (!$created) {
        $order = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$table} WHERE post_id = %d AND order_type = 'legacy' AND legacy_code_hash = %s LIMIT 1",
            $post_id,
            $code_hash
        ), ARRAY_A);
        return $order ? $order : false;
    }
    return git_pay_order_get($created);
}

function git_pay_rate_bucket($action, $post_id = 0, $extra = '') {
    $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field($_SERVER['REMOTE_ADDR']) : '';
    return 'git_pay_rl_' . md5($action . '|' . (int) $post_id . '|' . $ip . '|' . (string) $extra);
}

function git_pay_rate_is_limited($action, $post_id = 0, $extra = '', $limit = 10) {
    $bucket = git_pay_rate_bucket($action, $post_id, $extra);
    return (int) get_transient($bucket) >= $limit;
}

function git_pay_rate_guard($action, $post_id = 0, $extra = '', $limit = 10) {
    if (git_pay_rate_is_limited($action, $post_id, $extra, $limit)) {
        wp_send_json_error(array('code' => 'rate_limited', 'message' => '尝试次数过多，请稍后再试。'), 429);
    }
}

function git_pay_rate_hit($action, $post_id = 0, $extra = '') {
    $bucket = git_pay_rate_bucket($action, $post_id, $extra);
    set_transient($bucket, (int) get_transient($bucket) + 1, 300);
}

function git_pay_rate_fail($action, $post_id = 0, $extra = '') {
    git_pay_rate_hit($action, $post_id, $extra);
}

function git_pay_rate_reset($action, $post_id = 0, $extra = '') {
    delete_transient(git_pay_rate_bucket($action, $post_id, $extra));
}

function git_pay_way_is_valid($way) {
    if (!is_string($way)) {
        return false;
    }
    return in_array($way, array('', '0', '1', 'wechat', 'alipay'), true);
}

function git_pay_verify_nonce($action = 'git_pay_nonce') {
    $nonce = isset($_REQUEST['nonce']) ? sanitize_text_field(wp_unslash($_REQUEST['nonce'])) : '';
    if (!wp_verify_nonce($nonce, $action)) {
        wp_send_json_error(array('code' => 'invalid_nonce', 'message' => '请求校验失败。'), 403);
    }
}

function git_count_shortcode_blocks($content, $tag) {
    return preg_match_all('/\[' . preg_quote($tag, '/') . '(?:\s|\])/i', (string) $content);
}

function git_get_shortcode_attr($content, $tag, $attr) {
    if (preg_match_all('/\[' . preg_quote($tag, '/') . '\b([^\]]*)\]/i', (string) $content, $matches)) {
        foreach ($matches[1] as $atts) {
            $parsed = shortcode_parse_atts($atts);
            if (is_array($parsed) && array_key_exists($attr, $parsed)) {
                return $parsed[$attr];
            }
        }
    }
    return null;
}

function git_sync_paid_post_meta($post_id) {
    $post = get_post($post_id);
    if (!$post) {
        return false;
    }
    $content = $post->post_content;
    $counts = array(
        'pax' => git_count_shortcode_blocks($content, 'pax'),
        'pay' => git_count_shortcode_blocks($content, 'pay'),
        'secret' => git_count_shortcode_blocks($content, 'secret'),
    );
    $warnings = array();
    foreach ($counts as $tag => $count) {
        if ($count > 1) {
            $warnings[] = '每篇文章只支持一个 [' . $tag . '] 短代码块。';
        }
    }
    if ($warnings) {
        set_transient('git_pay_config_warning_' . $post_id, implode(' ', $warnings), HOUR_IN_SECONDS);
    } else {
        delete_transient('git_pay_config_warning_' . $post_id);
    }
    if ($counts['pax'] === 1) {
        $money = git_get_shortcode_attr($content, 'pax', 'money');
        if (is_numeric($money) && (float) $money > 0) {
            update_post_meta($post_id, '_git_pax_price', (int) round((float) $money * 100));
        } else {
            delete_post_meta($post_id, '_git_pax_price');
        }
    } else {
        delete_post_meta($post_id, '_git_pax_price');
    }
    if ($counts['pay'] === 1) {
        $point = git_get_shortcode_attr($content, 'pay', 'point');
        if (is_numeric($point) && (int) $point > 0) {
            update_post_meta($post_id, '_git_pay_points', (int) $point);
        } else {
            delete_post_meta($post_id, '_git_pay_points');
        }
    } else {
        delete_post_meta($post_id, '_git_pay_points');
    }
    if ($counts['secret'] === 1) {
        $password = git_get_shortcode_attr($content, 'secret', 'pass');
        if (is_string($password) && $password !== '') {
            update_post_meta($post_id, '_git_pass_password_hash', wp_hash_password($password));
        }
    }
    return $counts;
}
add_action('save_post', function ($post_id, $post) {
    if (!$post || !in_array($post->post_type, array('post', 'page'), true)) {
        return;
    }
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
        return;
    }
    git_sync_paid_post_meta($post_id);
}, 20, 2);

function git_get_paid_price_cents($post_id) {
    $price = get_post_meta($post_id, '_git_pax_price', true);
    if ($price === '' || $price === null) {
        git_sync_paid_post_meta($post_id);
        $price = get_post_meta($post_id, '_git_pax_price', true);
    }
    return ($price === '' || $price === null) ? 0 : (int) $price;
}

function git_get_paid_points_price($post_id) {
    $price = get_post_meta($post_id, '_git_pay_points', true);
    if ($price === '' || $price === null) {
        git_sync_paid_post_meta($post_id);
        $price = get_post_meta($post_id, '_git_pay_points', true);
    }
    return ($price === '' || $price === null) ? 0 : (int) $price;
}

function git_get_paid_shortcode_count($post_id) {
    $post = get_post($post_id);
    if (!$post) {
        return array('pax' => 0, 'pay' => 0, 'secret' => 0);
    }
    $content = $post->post_content;
    return array(
        'pax' => git_count_shortcode_blocks($content, 'pax'),
        'pay' => git_count_shortcode_blocks($content, 'pay'),
        'secret' => git_count_shortcode_blocks($content, 'secret'),
    );
}

function git_get_paid_content_count($post_id) {
    global $wpdb;
    $count = 0;
    if (git_pay_orders_table_exists()) {
        $table = git_pay_orders_table();
        $count += (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table} WHERE post_id = %d AND order_type = 'paid_content' AND status = 'paid'",
            $post_id
        ));
    }
    $pay_log = get_post_meta($post_id, 'pay_log', true);
    if (is_string($pay_log) && $pay_log !== '') {
        $legacy = array_filter(array_map('trim', explode(',', $pay_log)), 'strlen');
        $count += count(array_unique($legacy));
    }
    return $count;
}

function git_get_post_password_hash($post_id) {
    return get_post_meta($post_id, '_git_pass_password_hash', true);
}

function git_verify_post_password($post_id, $password) {
    $counts = git_get_paid_shortcode_count($post_id);
    if ($counts['secret'] > 1) {
        return false;
    }
    $hash = git_get_post_password_hash($post_id);
    if (is_string($hash) && $hash !== '') {
        return wp_check_password($password, $hash);
    }
    $legacy = git_get_option('git_mp_code');
    return is_string($legacy) && $legacy !== '' && hash_equals($legacy, $password);
}

function git_pass_cookie_name($post_id) {
    return 'git_pass_' . substr(hash_hmac('sha256', (string) $post_id, wp_salt('auth')), 0, 16);
}

function git_base64url_encode($value) {
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}

function git_base64url_decode($value) {
    $value = strtr($value, '-_', '+/');
    return base64_decode($value, true);
}

function git_make_pass_cookie_value($post_id, $expiry = null) {
    $expiry = $expiry ? (int) $expiry : time() + 7 * DAY_IN_SECONDS;
    $payload = (int) $post_id . '|' . $expiry;
    $signature = hash_hmac('sha256', $payload, wp_salt('auth'));
    return git_base64url_encode($payload . '|' . $signature);
}

function git_verify_pass_cookie($post_id) {
    $name = git_pass_cookie_name($post_id);
    if (empty($_COOKIE[$name])) {
        return false;
    }
    $decoded = git_base64url_decode($_COOKIE[$name]);
    if ($decoded === false) {
        return false;
    }
    $parts = explode('|', $decoded);
    if (count($parts) !== 3) {
        return false;
    }
    list($cookie_post, $expiry, $signature) = $parts;
    if ((int) $cookie_post !== (int) $post_id || (int) $expiry < time()) {
        return false;
    }
    $expected = hash_hmac('sha256', (int) $cookie_post . '|' . (int) $expiry, wp_salt('auth'));
    return hash_equals($expected, $signature);
}

function git_set_pass_cookie($post_id) {
    $name = git_pass_cookie_name($post_id);
    $expiry = time() + 7 * DAY_IN_SECONDS;
    $value = git_make_pass_cookie_value($post_id, $expiry);
    setcookie($name, $value, array(
        'expires' => $expiry,
        'path' => defined('COOKIEPATH') && COOKIEPATH ? COOKIEPATH : '/',
        'secure' => is_ssl(),
        'httponly' => true,
        'samesite' => 'Lax',
    ));
}

function git_user_has_paid_post($user_id, $post_id) {
    global $wpdb;
    if (!$user_id || !$post_id) {
        return false;
    }
    $table = Points_Database::points_get_table('users');
    return (bool) $wpdb->get_var($wpdb->prepare(
        "SELECT point_id FROM {$table} WHERE user_id = %d AND description = %s AND status = 'accepted' LIMIT 1",
        $user_id,
        (string) $post_id
    ));
}

//密码可见ajax
function pass_view() {
    git_pay_verify_nonce('git_pass_view');
    $post_id = isset($_POST['id']) ? absint($_POST['id']) : 0;
    $password = isset($_POST['pass']) ? (string) wp_unslash($_POST['pass']) : '';
    if (!$post_id || $password === '') {
        wp_send_json_error(array('code' => 'invalid_input', 'message' => '请输入密码。'), 400);
    }
    git_pay_rate_guard('pass_view', $post_id);
    if (!git_verify_post_password($post_id, $password)) {
        git_pay_rate_fail('pass_view', $post_id);
        wp_send_json_error(array('code' => 'wrong_password', 'message' => '密码错误。'), 403);
    }
    git_set_pass_cookie($post_id);
    $pass_content = get_post_meta($post_id, 'pass_content', true);
    wp_send_json_success(array('content' => $pass_content));
}
add_action( 'wp_ajax_pass_view', 'pass_view' );
add_action( 'wp_ajax_nopriv_pass_view', 'pass_view' );

function git_weauth_email_token_hash($token) {
    return hash_hmac('sha256', (string) $token, wp_salt('auth'));
}

function git_weauth_bind_email_rate_limited($user_id) {
    $user_key = 'git_weauth_bind_user_' . md5((string) (int) $user_id);
    return (int) get_transient($user_key) >= 5 || git_pay_rate_is_limited('weauth_bind_ip', 0, '', 10);
}

function git_weauth_bind_email_rate_hit($user_id) {
    $user_key = 'git_weauth_bind_user_' . md5((string) (int) $user_id);
    set_transient($user_key, (int) get_transient($user_key) + 1, 900);
    git_pay_rate_hit('weauth_bind_ip', 0, '');
}

function git_weauth_request_email_binding($user_id, $raw_email) {
    $user_id = absint($user_id);
    if (!$user_id) {
        return array('ok' => false, 'status' => 403, 'code' => 'login_required', 'message' => '请先登录。');
    }
    if (git_weauth_bind_email_rate_limited($user_id)) {
        return array('ok' => false, 'status' => 429, 'code' => 'rate_limited', 'message' => '请求过于频繁，请稍后再试。');
    }
    git_weauth_bind_email_rate_hit($user_id);
    $email = sanitize_email((string) $raw_email);
    if ($email === '' || !is_email($email)) {
        return array('ok' => false, 'status' => 400, 'code' => 'invalid_email', 'message' => '邮箱格式错误。');
    }
    $owner = email_exists($email);
    if ($owner && (int) $owner !== $user_id) {
        return array('ok' => false, 'status' => 409, 'code' => 'email_taken', 'message' => '该邮箱已被其他账号使用。');
    }
    $token = bin2hex(random_bytes(32));
    $pending = array(
        'hash' => git_weauth_email_token_hash($token),
        'email' => $email,
        'expires' => time() + 1800,
    );
    update_user_meta($user_id, '_git_weauth_email_pending', $pending);
    $page_id = git_page_id('weauth');
    $base_url = $page_id ? get_permalink((int) $page_id) : home_url('/');
    $confirm_url = add_query_arg(array(
        'weauth_bind_email' => 'confirm',
        'uid' => $user_id,
        'token' => $token,
    ), $base_url);
    $subject = '请验证您的邮箱';
    $message = "您好，\n\n请点击下面的链接完成邮箱验证，链接 30 分钟内有效：\n" . $confirm_url . "\n\n如果这不是您本人的操作，请忽略此邮件。";
    $sent = wp_mail($email, $subject, $message, "Content-Type:text/plain;charset=UTF-8\n");
    if (!$sent) {
        delete_user_meta($user_id, '_git_weauth_email_pending');
        return array('ok' => false, 'status' => 500, 'code' => 'mail_failed', 'message' => '验证邮件发送失败，请稍后重试。');
    }
    return array(
        'ok' => true,
        'status' => 200,
        'email' => $email,
        'message' => '验证邮件已发送，请查收并点击邮件中的链接。',
    );
}

function weauth_bind_email_request() {
    git_pay_verify_nonce('git_weauth_nonce');
    if (!is_user_logged_in()) {
        wp_send_json_error(array('code' => 'login_required', 'message' => '请先登录。'), 403);
    }
    $email = isset($_POST['email']) ? wp_unslash($_POST['email']) : '';
    $result = git_weauth_request_email_binding(get_current_user_id(), $email);
    if (empty($result['ok'])) {
        wp_send_json_error(array('code' => $result['code'], 'message' => $result['message']), $result['status']);
    }
    wp_send_json_success(array(
        'message' => $result['message'],
        'email' => $result['email'],
    ));
}
add_action('wp_ajax_weauth_bind_email_request', 'weauth_bind_email_request');

function git_weauth_confirm_email_link($user_id, $token) {
    $user_id = absint($user_id);
    $token = is_string($token) ? trim($token) : '';
    if (!$user_id || $token === '') {
        return 'invalid';
    }
    $pending = get_user_meta($user_id, '_git_weauth_email_pending', true);
    if (!is_array($pending) || empty($pending['hash']) || empty($pending['email']) || empty($pending['expires'])) {
        return 'invalid';
    }
    if ((int) $pending['expires'] < time()) {
        return 'expired';
    }
    if (!hash_equals((string) $pending['hash'], git_weauth_email_token_hash($token))) {
        return 'invalid';
    }
    $email = sanitize_email($pending['email']);
    if ($email === '' || !is_email($email)) {
        return 'invalid';
    }
    $owner = email_exists($email);
    if ($owner && (int) $owner !== $user_id) {
        return 'email_taken';
    }
    $updated = wp_update_user(array('ID' => $user_id, 'user_email' => $email));
    if (is_wp_error($updated)) {
        return 'error';
    }
    update_user_meta($user_id, 'git_email_verified', 1);
    delete_user_meta($user_id, '_git_weauth_email_pending');
    return 'verified';
}

function weauth_oauth_login() {
    git_pay_verify_nonce('git_weauth_nonce');
    $session = git_weauth_current_session();
    if (!$session || ($session['data']['status'] ?? '') !== 'verified' || empty($session['data']['user_id'])) {
        status_header(403);
        exit('0');
    }
    $user_id = (int) $session['data']['user_id'];
    $user = get_user_by('id', $user_id);
    if (!$user) {
        status_header(403);
        exit('0');
    }
    if (!empty($session['data']['code_hash'])) {
        delete_transient('git_weauth_code_' . $session['data']['code_hash']);
    }
    delete_transient('git_weauth_sid_' . $session['hash']);
    git_weauth_clear_session_cookie();
    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id, true);
    exit('1');
}
add_action( 'wp_ajax_weauth_oauth_login', 'weauth_oauth_login' );
add_action( 'wp_ajax_nopriv_weauth_oauth_login', 'weauth_oauth_login' );

function git_weauth_admin_notice() {
    if (!current_user_can('manage_options') || !git_get_option('git_weauth_oauth')) {
        return;
    }
    if (!git_get_option('git_weauth_mp_token') || !git_get_option('git_mp_qr')) {
        echo '<div class="notice notice-warning"><p>微信登录已启用，但公众号消息 Token 或公众号二维码尚未配置。</p></div>';
    }
}
add_action('admin_notices', 'git_weauth_admin_notice');

function git_pay_purchase_post_with_points($user_id, $post_id) {
    $user_id = absint($user_id);
    $post_id = absint($post_id);
    if (!$user_id) {
        return array('ok' => false, 'status' => 403, 'code' => 'login_required', 'message' => '请先登录。');
    }
    if (!$post_id || get_post_type($post_id) !== 'post') {
        return array('ok' => false, 'status' => 400, 'code' => 'invalid_post', 'message' => '文章不存在。');
    }
    $counts = git_get_paid_shortcode_count($post_id);
    if ($counts['pay'] !== 1) {
        return array('ok' => false, 'status' => 400, 'code' => 'invalid_config', 'message' => '付费短代码配置异常。');
    }
    $price = git_get_paid_points_price($post_id);
    if ($price <= 0) {
        return array('ok' => false, 'status' => 400, 'code' => 'invalid_price', 'message' => '价格配置异常。');
    }

    global $wpdb;
    $wpdb->query('START TRANSACTION');
    $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->users} WHERE ID = %d FOR UPDATE", $user_id));
    $already = git_user_has_paid_post($user_id, $post_id);
    $balance = (int) Points::get_user_total_points($user_id, POINTS_STATUS_ACCEPTED);
    if (!$already) {
        if ($balance < $price) {
            $wpdb->query('ROLLBACK');
            return array(
                'ok' => false,
                'status' => 402,
                'code' => 'insufficient_points',
                'message' => '金币不足，请先充值。',
                'balance' => $balance,
                'price' => $price,
            );
        }
        $inserted = Points::set_points(-$price, $user_id, array(
            'description' => (string) $post_id,
            'status' => POINTS_STATUS_ACCEPTED,
        ));
        if (!$inserted) {
            $wpdb->query('ROLLBACK');
            return array('ok' => false, 'status' => 500, 'code' => 'deduct_failed', 'message' => '扣费失败，请稍后重试。');
        }
        $balance -= $price;
    }
    $wpdb->query('COMMIT');
    $content = get_post_meta($post_id, 'pay_content', true);
    return array(
        'ok' => true,
        'status' => 200,
        'content' => $content,
        'price' => $price,
        'balance' => $balance,
        'already_purchased' => $already,
    );
}

//付费可见
function pay_buy() {
    git_pay_verify_nonce();
    if (!is_user_logged_in()) {
        wp_send_json_error(array('code' => 'login_required', 'message' => '请先登录。'), 403);
    }
    $post_id = isset($_POST['id']) ? absint($_POST['id']) : 0;
    $result = git_pay_purchase_post_with_points(get_current_user_id(), $post_id);
    if (empty($result['ok'])) {
        $payload = array('code' => $result['code'], 'message' => $result['message']);
        if (isset($result['balance'])) {
            $payload['balance'] = $result['balance'];
            $payload['price'] = $result['price'];
        }
        wp_send_json_error($payload, $result['status']);
    }
    wp_send_json_success(array(
        'content' => $result['content'],
        'price' => $result['price'],
        'balance' => $result['balance'],
    ));
}
add_action( 'wp_ajax_pay_buy', 'pay_buy' );

/*免登陆购买开始*/

//获取加密内容
function getcontent() {
    git_pay_verify_nonce();
    $post_id = isset($_POST['id']) ? absint($_POST['id']) : 0;
    $order_id = isset($_POST['order_id']) ? sanitize_text_field(wp_unslash($_POST['order_id'])) : '';
    $token = isset($_POST['token']) ? sanitize_text_field(wp_unslash($_POST['token'])) : '';
    if (!$post_id || !$order_id || !$token) {
        wp_send_json_error(array('code' => 'invalid_request', 'message' => '请求参数不完整。'), 403);
    }
    if (!git_pay_order_validate_token($order_id, $post_id, $token)) {
        wp_send_json_error(array('code' => 'invalid_token', 'message' => '访问凭证无效或已过期。'), 403);
    }
    $pay_content = get_post_meta($post_id, 'git_pay_content', true);
    wp_send_json_success(array('content' => $pay_content));
}
add_action( 'wp_ajax_getcontent', 'getcontent' );

///提取码检测
function check_code() {
    git_pay_verify_nonce();
    $post_id = isset($_POST['id']) ? absint($_POST['id']) : 0;
    $code = isset($_POST['code']) ? trim((string) wp_unslash($_POST['code'])) : '';
    if (!$post_id || $code === '') {
        wp_send_json_error(array('code' => 'invalid_input', 'message' => '提取码不能为空。'), 400);
    }
    git_pay_rate_guard('check_code', $post_id);
    $pay_log = (string) get_post_meta($post_id, 'pay_log', true);
    $codes = array_filter(array_map('trim', explode(',', $pay_log)), 'strlen');
    $matched = false;
    foreach ($codes as $stored) {
        if (hash_equals($stored, $code)) {
            $matched = true;
            break;
        }
    }
    if (!$matched) {
        git_pay_rate_fail('check_code', $post_id);
        wp_send_json_error(array('code' => 'invalid_code', 'message' => '提取码不存在。'), 403);
    }
    $order = git_legacy_order_for_code($post_id, $code);
    if (!$order) {
        wp_send_json_error(array('code' => 'order_failed', 'message' => '无法创建订单。'), 500);
    }
    $token = git_pay_order_set_token($order['order_id']);
    if (!$token) {
        wp_send_json_error(array('code' => 'token_failed', 'message' => '无法签发凭证。'), 500);
    }
    wp_send_json_success(array(
        'order_id' => $order['order_id'],
        'token' => $token,
        'post_id' => $post_id,
    ));
}
add_action( 'wp_ajax_check_code', 'check_code' );
add_action( 'wp_ajax_nopriv_check_code', 'check_code' );

function git_payjs_instance() {
    if (!class_exists('Payjs')) {
        require_once get_template_directory() . '/modules/lib/Payjs.php';
    }
    try {
        return new Payjs(array(
            'mchid' => git_get_option('git_payjs_id'),
            'key' => git_get_option('git_payjs_secret'),
        ));
    } catch (InvalidArgumentException $e) {
        return new WP_Error('payjs_config', $e->getMessage());
    }
}

function git_payjs_call($payjs, $data) {
    if (is_wp_error($payjs)) {
        return $payjs;
    }
    if (git_is_mobile()) {
        $rst = $payjs->cashier($data);
        return is_string($rst) && $rst !== '' ? array('qr' => $rst, 'pay_url' => $rst) : false;
    }
    $rst = $payjs->native($data);
    if (!is_array($rst) || empty($rst['code_url'])) {
        return false;
    }
    return array('qr' => $rst['code_url'], 'pay_url' => $rst['code_url']);
}

function git_pay_create_paid_content_order($post_id, $way) {
    $post_id = absint($post_id);
    if (!$post_id || get_post_type($post_id) !== 'post') {
        return array('ok' => false, 'status' => 400, 'code' => 'invalid_post', 'message' => '文章不存在。');
    }
    if (!git_pay_way_is_valid($way)) {
        return array('ok' => false, 'status' => 400, 'code' => 'invalid_input', 'message' => '请求参数错误。');
    }
    $counts = git_get_paid_shortcode_count($post_id);
    if ($counts['pax'] !== 1) {
        return array('ok' => false, 'status' => 400, 'code' => 'invalid_config', 'message' => '付费短代码配置异常。');
    }
    $price = git_get_paid_price_cents($post_id);
    if ($price <= 0) {
        return array('ok' => false, 'status' => 400, 'code' => 'invalid_price', 'message' => '价格配置异常。');
    }
    $order_id = git_order_id();
    $created = git_pay_order_create(array(
        'order_id' => $order_id,
        'order_type' => 'paid_content',
        'post_id' => $post_id,
        'amount' => $price,
        'status' => 'pending',
        'expires_at' => gmdate('Y-m-d H:i:s', time() + GIT_PAY_ORDER_TTL),
    ));
    if (!$created) {
        return array('ok' => false, 'status' => 500, 'code' => 'order_failed', 'message' => '创建订单失败。');
    }
    return array(
        'ok' => true,
        'order_id' => $order_id,
        'amount' => $price,
        'way' => $way,
        'is_alipay' => ($way === '1' || $way === 'alipay'),
    );
}

function git_pay_process_verified_callback($data) {
    if (!is_array($data)) {
        error_log('Payjs callback rejected: payload is not an array');
        return 'failed';
    }
    $return_code = isset($data['return_code']) && is_scalar($data['return_code']) ? (int) $data['return_code'] : 0;
    if ($return_code !== 1) {
        error_log('Payjs callback rejected: invalid return code');
        return 'failed';
    }
    $order_id = isset($data['out_trade_no']) && is_scalar($data['out_trade_no']) ? sanitize_text_field((string) $data['out_trade_no']) : '';
    $total_fee = isset($data['total_fee']) && is_numeric($data['total_fee']) ? (int) $data['total_fee'] : -1;
    $attach = isset($data['attach']) && is_scalar($data['attach']) ? (string) $data['attach'] : '';
    if ($order_id === '') {
        error_log('Payjs callback rejected: missing order id');
        return 'failed';
    }

    global $wpdb;
    $table = git_pay_orders_table();
    $wpdb->query('START TRANSACTION');
    $order = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table} WHERE order_id = %s FOR UPDATE", $order_id), ARRAY_A);
    if (!$order || !in_array($order['order_type'], array('paid_content', 'recharge'), true)) {
        $wpdb->query('ROLLBACK');
        error_log('Payjs callback rejected: unknown order ' . $order_id);
        return 'failed';
    }
    if ((int) $order['amount'] !== $total_fee) {
        $wpdb->query('ROLLBACK');
        error_log('Payjs callback rejected: amount mismatch for ' . $order_id);
        return 'failed';
    }
    if ($order['order_type'] === 'recharge') {
        if ($attach === '' || (int) $attach !== (int) $order['user_id']) {
            $wpdb->query('ROLLBACK');
            error_log('Payjs callback rejected: user binding mismatch for ' . $order_id);
            return 'failed';
        }
    } elseif ($attach !== 'P' . $order['post_id']) {
        $wpdb->query('ROLLBACK');
        error_log('Payjs callback rejected: post binding mismatch for ' . $order_id);
        return 'failed';
    }
    if ($order['status'] === 'paid') {
        $wpdb->query('ROLLBACK');
        return 'success';
    }
    if (!in_array($order['status'], array('pending', 'failed'), true)) {
        $wpdb->query('ROLLBACK');
        error_log('Payjs callback rejected: unsupported status ' . $order['status']);
        return 'failed';
    }

    $updated = $wpdb->query($wpdb->prepare(
        "UPDATE {$table} SET status = 'paid', updated_at = %s WHERE order_id = %s AND status IN ('pending', 'failed')",
        git_pay_now(),
        $order_id
    ));
    if ($updated !== 1) {
        $wpdb->query('ROLLBACK');
        error_log('Payjs callback rejected: order update failed for ' . $order_id);
        return 'failed';
    }

    $user = null;
    $points = 0;
    if ($order['order_type'] === 'recharge') {
        $rate = (float) git_get_option('git_chongzhi_dh');
        $points = ($order['amount'] / 100) * $rate;
        $inserted = Points::set_points($points, $order['user_id'], array(
            'description' => $order_id,
            'status' => POINTS_STATUS_ACCEPTED,
        ));
        if (!$inserted) {
            $wpdb->query('ROLLBACK');
            error_log('Payjs callback points insert failed for ' . $order_id);
            return 'failed';
        }
        $user = get_user_by('id', $order['user_id']);
        if (!$user) {
            $wpdb->query('ROLLBACK');
            error_log('Payjs callback user missing for ' . $order_id);
            return 'failed';
        }
    }
    $wpdb->query('COMMIT');

    if (!empty($order['expires_at']) && strtotime($order['expires_at']) < time()) {
        error_log('Payjs late payment accepted for ' . $order_id);
    }
    if ($order['order_type'] === 'recharge' && $user) {
        $message = '<div style="font:14px/1.6 sans-serif;padding:20px;"><h2>充值到账通知</h2><p>尊敬的' . esc_html($user->display_name) . '，您好！</p><p>您的金币充值已成功到账：' . esc_html($points) . '</p></div>';
        wp_mail($user->user_email, 'Hi,' . $user->display_name . '，充值成功到账通知！', $message, "Content-Type:text/html;charset=UTF-8\n");
        wp_mail(get_bloginfo('admin_email'), '【收款成功】网站充值订单已完成', '充值订单:用户ID：' . $order['user_id'] . '/金额' . ($order['amount'] / 100) . '元');
    }
    return 'success';
}

//在线充值
function payjs_view() {
    git_pay_verify_nonce();
    $post_id = isset($_POST['id']) ? absint($_POST['id']) : 0;
    $way = isset($_POST['way']) ? sanitize_text_field(wp_unslash($_POST['way'])) : '';
    $order = git_pay_create_paid_content_order($post_id, $way);
    if (empty($order['ok'])) {
        wp_send_json_error(array('code' => $order['code'], 'message' => $order['message']), $order['status']);
    }
    $data = array(
        'body' => '在线付费查看',
        'attach' => 'P' . $post_id,
        'out_trade_no' => $order['order_id'],
        'total_fee' => $order['amount'],
        'notify_url' => GIT_URL . '/modules/push.php',
        'hide' => '1',
    );
    if ($order['is_alipay']) {
        $data['type'] = 'alipay';
    }
    $payjs = git_payjs_instance();
    if (is_wp_error($payjs)) {
        git_pay_order_update($order['order_id'], array('status' => 'failed'));
        wp_send_json_error(array('code' => 'payjs_config', 'message' => $payjs->get_error_message()), 500);
    }
    $result = git_payjs_call($payjs, $data);
    if (is_wp_error($result)) {
        git_pay_order_update($order['order_id'], array('status' => 'failed'));
        wp_send_json_error(array('code' => 'payjs_config', 'message' => $result->get_error_message()), 500);
    }
    if (!$result) {
        git_pay_order_update($order['order_id'], array('status' => 'failed'));
        wp_send_json_error(array('code' => 'payjs_failed', 'message' => '支付下单失败。'), 502);
    }
    wp_send_json_success(array(
        'order_id' => $order['order_id'],
        'amount' => $order['amount'] / 100,
        'qr' => $result['qr'],
        'pay_url' => $result['pay_url'],
        'way' => $order['is_alipay'] ? 'alipay' : 'wechat',
    ));
}
add_action( 'wp_ajax_payjs_view', 'payjs_view' );
add_action( 'wp_ajax_nopriv_payjs_view', 'payjs_view' );

function checkpayjs() {
    git_pay_verify_nonce();
    $post_id = isset($_POST['id']) ? absint($_POST['id']) : 0;
    $order_id = isset($_POST['orderid']) ? sanitize_text_field(wp_unslash($_POST['orderid'])) : '';
    if (!$post_id || !$order_id) {
        wp_send_json_error(array('code' => 'invalid_input', 'message' => '参数错误。'), 400);
    }
    git_pay_rate_guard('checkpayjs', $post_id, $order_id);
    $order = git_pay_order_get($order_id);
    if (!$order || $order['order_type'] !== 'paid_content' || (int) $order['post_id'] !== $post_id) {
        git_pay_rate_fail('checkpayjs', $post_id, $order_id);
        wp_send_json_error(array('code' => 'invalid_order', 'message' => '订单不存在。'), 403);
    }
    if ($order['status'] === 'paid') {
        wp_send_json_success(array('order_id' => $order_id, 'status' => 'paid'));
    }
    if ($order['status'] === 'pending' && !empty($order['expires_at']) && strtotime($order['expires_at']) < time()) {
        git_pay_rate_fail('checkpayjs', $post_id, $order_id);
        wp_send_json_error(array('code' => 'expired', 'message' => '订单已过期。'), 410);
    }
    git_pay_rate_fail('checkpayjs', $post_id, $order_id);
    wp_send_json_error(array('code' => 'unpaid', 'message' => '订单尚未支付。'), 402);
}
add_action( 'wp_ajax_checkpayjs', 'checkpayjs' );
add_action( 'wp_ajax_nopriv_checkpayjs', 'checkpayjs' );

function addcode() {
    git_pay_verify_nonce();
    $post_id = isset($_POST['id']) ? absint($_POST['id']) : 0;
    $order_id = isset($_POST['order_id']) ? sanitize_text_field(wp_unslash($_POST['order_id'])) : '';
    if (!$post_id || !$order_id) {
        wp_send_json_error(array('code' => 'invalid_input', 'message' => '参数错误。'), 400);
    }
    git_pay_rate_guard('addcode', $post_id, $order_id);
    $order = git_pay_order_get($order_id);
    if (!$order || !in_array($order['order_type'], array('paid_content', 'legacy'), true) || (int) $order['post_id'] !== $post_id || $order['status'] !== 'paid') {
        git_pay_rate_fail('addcode', $post_id, $order_id);
        wp_send_json_error(array('code' => 'invalid_order', 'message' => '订单无效或未支付。'), 403);
    }
    $token = git_pay_order_set_token($order_id);
    if (!$token) {
        wp_send_json_error(array('code' => 'token_failed', 'message' => '无法签发凭证。'), 500);
    }
    git_pay_rate_hit('addcode', $post_id, $order_id);
    wp_send_json_success(array(
        'order_id' => $order_id,
        'token' => $token,
        'expires_in' => GIT_PAY_TOKEN_TTL,
    ));
}
add_action( 'wp_ajax_addcode', 'addcode' );
add_action( 'wp_ajax_nopriv_addcode', 'addcode' );

/*免登陆购买结束*/

//在线充值
function pay_chongzhi() {
    git_pay_verify_nonce();
    if (!is_user_logged_in()) {
        wp_send_json_error(array('code' => 'login_required', 'message' => '请先登录。'), 403);
    }
    $jine = isset($_POST['jine']) ? wp_unslash($_POST['jine']) : '';
    if (!is_numeric($jine)) {
        wp_send_json_error(array('code' => 'invalid_amount', 'message' => '金额格式错误。'), 400);
    }
    $amount = round((float) $jine, 2);
    if ($amount < 1 || $amount > 10000) {
        wp_send_json_error(array('code' => 'invalid_amount', 'message' => '充值金额需在 1 到 10000 元之间。'), 400);
    }
    $way = isset($_POST['way']) ? sanitize_text_field(wp_unslash($_POST['way'])) : '';
    if (!git_pay_way_is_valid($way)) {
        wp_send_json_error(array('code' => 'invalid_way', 'message' => '支付方式错误。'), 400);
    }
    $is_alipay = ($way === '1' || $way === 'alipay') && git_get_option('git_payjs_alipay');
    $amount_cents = (int) round($amount * 100);
    $order_id = git_order_id();
    $created = git_pay_order_create(array(
        'order_id' => $order_id,
        'order_type' => 'recharge',
        'user_id' => get_current_user_id(),
        'amount' => $amount_cents,
        'status' => 'pending',
        'expires_at' => gmdate('Y-m-d H:i:s', time() + GIT_PAY_ORDER_TTL),
    ));
    if (!$created) {
        wp_send_json_error(array('code' => 'order_failed', 'message' => '创建订单失败。'), 500);
    }
    $data = array(
        'body' => '积分充值',
        'attach' => get_current_user_id(),
        'out_trade_no' => $order_id,
        'total_fee' => $amount_cents,
        'notify_url' => GIT_URL . '/modules/push.php',
        'hide' => '1',
    );
    if ($is_alipay) {
        $data['type'] = 'alipay';
    }
    $payjs = git_payjs_instance();
    if (is_wp_error($payjs)) {
        git_pay_order_update($order_id, array('status' => 'failed'));
        wp_send_json_error(array('code' => 'payjs_config', 'message' => $payjs->get_error_message()), 500);
    }
    $result = git_payjs_call($payjs, $data);
    if (is_wp_error($result)) {
        git_pay_order_update($order_id, array('status' => 'failed'));
        wp_send_json_error(array('code' => 'payjs_config', 'message' => $result->get_error_message()), 500);
    }
    if (!$result) {
        git_pay_order_update($order_id, array('status' => 'failed'));
        wp_send_json_error(array('code' => 'payjs_failed', 'message' => '支付下单失败。'), 502);
    }
    wp_send_json_success(array(
        'order_id' => $order_id,
        'amount' => $amount,
        'way' => $is_alipay ? 'alipay' : 'wechat',
        'way_label' => $is_alipay ? '支付宝' : '微信',
        'qr' => $result['qr'],
        'pay_url' => $result['pay_url'],
    ));
}
add_action( 'wp_ajax_pay_chongzhi', 'pay_chongzhi' );

//检查付款情况
function payrest() {
    git_pay_verify_nonce();
    if (!is_user_logged_in()) {
        wp_send_json_error(array('code' => 'login_required', 'message' => '请先登录。'), 403);
    }
    $order_id = isset($_POST['check_trade_no']) ? sanitize_text_field(wp_unslash($_POST['check_trade_no'])) : '';
    $order = $order_id ? git_pay_order_get($order_id) : null;
    if (!$order || $order['order_type'] !== 'recharge' || (int) $order['user_id'] !== get_current_user_id()) {
        wp_send_json_error(array('code' => 'invalid_order', 'message' => '订单不存在。'), 403);
    }
    wp_send_json_success(array('paid' => $order['status'] === 'paid'));
}
add_action( 'wp_ajax_payrest', 'payrest' );

//检查登录状况
function weauth_check(){
    git_pay_verify_nonce('git_weauth_nonce');
    $session = git_weauth_current_session();
    if ($session && ($session['data']['status'] ?? '') === 'verified' && !empty($session['data']['user_id'])) {
        exit('1');
    }
    exit('0');
}
add_action( 'wp_ajax_weauth_check', 'weauth_check' );
add_action( 'wp_ajax_nopriv_weauth_check', 'weauth_check' );

//最热排行
function hot_posts_list() {
    if (git_get_option('git_hot_b') == 'git_hot_zd') {
        $result = get_posts(array(
            'post__in' => get_option('sticky_posts') ,
            'order' => 'DESC',
            'orderby' => 'comment_count',
            'posts_per_page' => '10'
        ));
    } elseif (git_get_option('git_hot_b') == 'git_hot_comment') {
        $result = get_posts("numberposts=5&orderby=comment_count&order=desc");
    }
    $output = '';
    if (empty($result)) {
        $output = '<li>暂无数据</li>';
    } else {
        $i = 1;
        foreach ($result as $topten) {
            $postid = $topten->ID;
            $title = $topten->post_title;
            $commentcount = $topten->comment_count;
                $output.= '<li><p><span class="post-comments">评论 (' . $commentcount . ')</span><span class="muted"><a href="javascript:;" data-action="ding" data-id="' . $postid . '" id="Addlike" class="action';
                if (isset($_COOKIE['bigfa_ding_' . $postid])) $output.= ' actived';
                $output.= '"><i class="fa fa-heart-o"></i><span class="count">';
                if (get_post_meta($postid, 'bigfa_ding', true)) {
                    $output.= get_post_meta($postid, 'bigfa_ding', true);
                } else {
                    $output.= '0';
                }
                $output.= '</span>赞</a></span></p><span class="label label-' . $i . '">' . $i . '</span><a href="' . get_permalink($postid) . '" title="' . $title . '">' . $title . '</a></li>';
                $i++;
        }
    }
    echo $output;
}
//在 WordPress 编辑器添加“下一页”按钮
function add_next_page_button($mce_buttons) {
    $pos = array_search('wp_more', $mce_buttons, true);
    if ($pos !== false) {
        $tmp_buttons = array_slice($mce_buttons, 0, $pos + 1);
        $tmp_buttons[] = 'wp_page';
        $mce_buttons = array_merge($tmp_buttons, array_slice($mce_buttons, $pos + 1));
    }
    return $mce_buttons;
}
add_filter('mce_buttons', 'add_next_page_button');
//判断手机广告
function git_is_mobile() {
    if (empty($_SERVER['HTTP_USER_AGENT'])) {
        return false;
    } elseif ((strpos($_SERVER['HTTP_USER_AGENT'], 'Mobile') !== false && strpos($_SERVER['HTTP_USER_AGENT'], 'iPad') === false) // many mobile devices (all iPh, etc.)
     || strpos($_SERVER['HTTP_USER_AGENT'], 'Android') !== false || strpos($_SERVER['HTTP_USER_AGENT'], 'NetType/') !== false || strpos($_SERVER['HTTP_USER_AGENT'], 'Kindle') !== false || strpos($_SERVER['HTTP_USER_AGENT'], 'MQQBrowser') !== false || strpos($_SERVER['HTTP_USER_AGENT'], 'Opera Mini') !== false || strpos($_SERVER['HTTP_USER_AGENT'], 'Opera Mobi') !== false || strpos($_SERVER['HTTP_USER_AGENT'], 'HUAWEI') !== false || strpos($_SERVER['HTTP_USER_AGENT'], 'TBS/') !== false || strpos($_SERVER['HTTP_USER_AGENT'], 'Mi') !== false || strpos($_SERVER['HTTP_USER_AGENT'], 'iPhone') !== false) {
        return true;
    } else {
        return false;
    }
}
//搜索结果排除所有页面
function search_filter_page($query) {
    if ($query->is_search && !$query->is_admin) {
        $query->set('post_type', 'post');
    }
    return $query;
}
add_filter('pre_get_posts', 'search_filter_page');
// 更改后台字体
function git_admin_style() {
    echo '<style type="text/css">
	.setting select.link-to option[value="post"],.setting select[data-setting="link"] option[value="post"]{display:none;}
	#wp-admin-bar-git_guide>.ab-item::before {content:"\f331";top:3px;}#wp-admin-bar-git_option>.ab-item::before{content:"\f507";top:3px;}.users #the-list tr:hover{background:rgba(132,219,162,.61)}#role {width:8%;}* { font-family: "Microsoft YaHei" !important; }.wp-admin img.rand_avatar {max-Width:50px !important;}i, .ab-icon, .mce-close, i.mce-i-aligncenter, i.mce-i-alignjustify, i.mce-i-alignleft, i.mce-i-alignright, i.mce-i-blockquote, i.mce-i-bold, i.mce-i-bullist, i.mce-i-charmap, i.mce-i-forecolor, i.mce-i-fullscreen, i.mce-i-help, i.mce-i-hr, i.mce-i-indent, i.mce-i-italic, i.mce-i-link, i.mce-i-ltr, i.mce-i-numlist, i.mce-i-outdent, i.mce-i-pastetext, i.mce-i-pasteword, i.mce-i-redo, i.mce-i-removeformat, i.mce-i-spellchecker, i.mce-i-strikethrough, i.mce-i-underline, i.mce-i-undo, i.mce-i-unlink, i.mce-i-wp-media-library, i.mce-i-wp_adv, i.mce-i-wp_fullscreen, i.mce-i-wp_help, i.mce-i-wp_more, i.mce-i-wp_page, .qt-fullscreen, .star-rating .star,.qt-dfw{ font-family: dashicons !important; }.mce-ico { font-family: tinymce, Arial}.fa { font-family: FontAwesome !important; }.genericon { font-family: "Genericons" !important; }.appearance_page_scte-theme-editor #wpbody *, .ace_editor * { font-family: Monaco, Menlo, "Ubuntu Mono", Consolas, source-code-pro, monospace !important; }
    </style>';
}
add_action('admin_head', 'git_admin_style');
//输出缩略图地址
function post_thumbnail_src() {
    global $post;
    if ($values = get_post_custom_values("git_thumb")) { //输出自定义域图片地址
        $values = get_post_custom_values("git_thumb");
        $post_thumbnail_src = $values[0];
    } elseif (has_post_thumbnail()) { //如果有特色缩略图，则输出缩略图地址
        $thumbnail_src = wp_get_attachment_image_src(get_post_thumbnail_id($post->ID) , 'full');
        $post_thumbnail_src = $thumbnail_src[0];
    } else {
        $post_thumbnail_src = '';
        ob_start();
        ob_end_clean();
        $output = preg_match_all('/<img.+src=[\'"]([^\'"]+)[\'"].*>/i', $post->post_content, $matches);
        @$post_thumbnail_src = $matches[1][0]; //获取该图片 src
        if (empty($post_thumbnail_src)) { //如果日志中没有图片，则显示随机图片
            $random = mt_rand(1, 12);
            echo GIT_URL;
            echo '/assets/img/pic/' . $random . '.jpg';
        }
    };
    echo $post_thumbnail_src;
}

//cURL库
if (function_exists('curl_init')) {
    function curl_post($url, $postfields = '', $headers = '', $timeout = 20, $file = 0) {
        $ch = curl_init();
        $options = array(
            CURLOPT_URL => $url,
            CURLOPT_HEADER => false,
            CURLOPT_NOBODY => false,
            CURLOPT_POST => true,
            CURLOPT_MAXREDIRS => 20,
            CURLOPT_USERAGENT => 'User-Agent: Mozilla/5.0 (Windows NT 10.0; WOW64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/65.0.3325.181 Safari/537.36',
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(5, max(1, (int) $timeout)),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_SSL_VERIFYPEER => true
        );
        if (is_array($postfields) && $file == 0) {
            $options[CURLOPT_POSTFIELDS] = http_build_query($postfields);
        } else {
            $options[CURLOPT_POSTFIELDS] = $postfields;
        }
        curl_setopt_array($ch, $options);
        if (is_array($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }
        $result = curl_exec($ch);
        $code = curl_errno($ch);
        $msg = curl_error($ch);
        $info = curl_getinfo($ch);
        curl_close($ch);
        return array(
            'data' => $result,
            'code' => $code,
            'msg' => $msg,
            'info' => $info
        );
    }
}
//添加文章版权信息
function git_copyright($content) {
    if ((is_single() || is_feed()) && git_get_option('git_copyright_b')) {
        $copyright = str_replace(array(
            '{{title}}',
            '{{link}}'
        ) , array(
            get_the_title() ,
            get_permalink()
        ) , stripslashes(git_get_option('git_copyright_b')));
        $content.= '<hr /><div class="open-message">' . $copyright . '</div>';
    }
    return $content;
}
add_filter('the_content', 'git_copyright');
//fancybox图片灯箱效果
function fancybox($content) {
    $pattern = "/<a(.*?)href=('|\")([^>]*).(bmp|gif|jpeg|jpg|png|swf)('|\")(.*?)>(.*?)<\\/a>/i";
    $replacement = '<a$1href=$2$3.$4$5 rel="box" class="fancybox"$6>$7</a>';
    $content = preg_replace($pattern, $replacement, $content);
    return $content;
}
add_filter('the_content', 'fancybox');

//输出WordPress表情
function fa_get_wpsmiliestrans() {
    global $wpsmiliestrans;
    $wpsmilies = array_unique($wpsmiliestrans);
    $output = '';
    foreach ($wpsmilies as $alt => $src_path) {
        $output.= '<a class="add-smily" data-smilies="' . $alt . '"><img class="wp-smiley" style="height:24px;width:24px;" src="' . GIT_URL . '/assets/img/smilies/' . rtrim($src_path, "gif") . 'gif" /></a>';
    }
    return $output;
}
add_action('media_buttons_context', 'fa_smilies_custom_button');
function fa_smilies_custom_button($context) {
    $context = '';
    $context.= '<style>.smilies-wrap{background:#fff;border: 1px solid #ccc;box-shadow: 2px 2px 3px rgba(0, 0, 0, 0.24);padding: 10px;position: absolute;top: 60px;width: 375px;display:none}.smilies-wrap img{height:24px;width:24px;cursor:pointer;margin-bottom:5px} .is-active.smilies-wrap{display:block}</style> <a id="insert-media-button" style="position:relative" class="button insert-smilies add_smilies" title="添加表情" data-editor="content" href="javascript:;">^_^ 添加表情</a><div class="smilies-wrap">' . fa_get_wpsmiliestrans() . '</div><script>jQuery(document).ready(function(){jQuery(document).on("click", ".insert-smilies",function() { if(jQuery(".smilies-wrap").hasClass("is-active")){jQuery(".smilies-wrap").removeClass("is-active");}else{jQuery(".smilies-wrap").addClass("is-active");}});jQuery(document).on("click", ".add-smily",function() { send_to_editor(" " + jQuery(this).data("smilies") + " ");jQuery(".smilies-wrap").removeClass("is-active");return false;});});</script>';
    return $context;
}
//////// 后台评论列表获取表情按钮//////
function zfunc_smiley_button($custom = false, $before = '', $after = '') {
    if ($custom == true) $smiley_url = site_url() . '/wp-includes/images/smilies';
    else $customsmiley_url = GIT_URL . '/assets/img/smilies';
    echo $before;
?>
		<a href="javascript:grin(':?:')"><img src="<?php
    echo $customsmiley_url; ?>/icon_question.gif" alt="" /></a>
		<a href="javascript:grin(':razz:')"><img src="<?php
    echo $customsmiley_url; ?>/icon_razz.gif" alt="" /></a>
		<a href="javascript:grin(':sad:')"><img src="<?php
    echo $customsmiley_url; ?>/icon_sad.gif" alt="" /></a>
		<a href="javascript:grin(':evil:')"><img src="<?php
    echo $customsmiley_url; ?>/icon_evil.gif" alt="" /></a>
		<a href="javascript:grin(':!:')"><img src="<?php
    echo $customsmiley_url; ?>/icon_exclaim.gif" alt="" /></a>
		<a href="javascript:grin(':smile:')"><img src="<?php
    echo $customsmiley_url; ?>/icon_smile.gif" alt="" /></a>
		<a href="javascript:grin(':oops:')"><img src="<?php
    echo $customsmiley_url; ?>/icon_redface.gif" alt="" /></a>
		<a href="javascript:grin(':grin:')"><img src="<?php
    echo $customsmiley_url; ?>/icon_biggrin.gif" alt="" /></a>
		<a href="javascript:grin(':eek:')"><img src="<?php
    echo $customsmiley_url; ?>/icon_surprised.gif" alt="" /></a>
		<a href="javascript:grin(':shock:')"><img src="<?php
    echo $customsmiley_url; ?>/icon_eek.gif" alt="" /></a>
		<a href="javascript:grin(':???:')"><img src="<?php
    echo $customsmiley_url; ?>/icon_confused.gif" alt="" /></a>
		<a href="javascript:grin(':cool:')"><img src="<?php
    echo $customsmiley_url; ?>/icon_cool.gif" alt="" /></a>
		<a href="javascript:grin(':lol:')"><img src="<?php
    echo $customsmiley_url; ?>/icon_lol.gif" alt="" /></a>
		<a href="javascript:grin(':mad:')"><img src="<?php
    echo $customsmiley_url; ?>/icon_mad.gif" alt="" /></a>
		<a href="javascript:grin(':twisted:')"><img src="<?php
    echo $customsmiley_url; ?>/icon_twisted.gif" alt="" /></a>
		<a href="javascript:grin(':roll:')"><img src="<?php
    echo $customsmiley_url; ?>/icon_rolleyes.gif" alt="" /></a>
		<a href="javascript:grin(':wink:')"><img src="<?php
    echo $customsmiley_url; ?>/icon_wink.gif" alt="" /></a>
		<a href="javascript:grin(':idea:')"><img src="<?php
    echo $customsmiley_url; ?>/icon_idea.gif" alt="" /></a>
		<a href="javascript:grin(':arrow:')"><img src="<?php
    echo $customsmiley_url; ?>/icon_arrow.gif" alt="" /></a>
		<a href="javascript:grin(':neutral:')"><img src="<?php
    echo $customsmiley_url; ?>/icon_neutral.gif" alt="" /></a>
		<a href="javascript:grin(':cry:')"><img src="<?php
    echo $customsmiley_url; ?>/icon_cry.gif" alt="" /></a>
		<a href="javascript:grin(':mrgreen:')"><img src="<?php
    echo $customsmiley_url; ?>/icon_mrgreen.gif" alt="" /></a>
<?php
    echo $after;
}
//Ajax_data_zfunc_smiley_button
function Ajax_data_zfunc_smiley_button() {
    if (isset($_GET['action']) && $_GET['action'] == 'Ajax_data_zfunc_smiley_button') {
        nocache_headers();
        zfunc_smiley_button(false, '<br />');
        die();
    }
}
add_action('admin_init', 'Ajax_data_zfunc_smiley_button');

//后台回复评论支持表情插入
function zfunc_admin_enqueue_scripts($hook_suffix) {
    if ($hook_suffix == 'edit-comments.php') {
        wp_enqueue_script('zfunc-comment-reply', GIT_URL . '/assets/js/admin_reply.js', false, '1.0', true);
    }
}
add_action('admin_enqueue_scripts', 'zfunc_admin_enqueue_scripts');

//强制阻止WordPress代码转义
function git_esc_html($content) {
    $regex = '/(<pre\s+[^>]*?class\s*?=\s*?[",\'].*?prettyprint.*?[",\'].*?>)(.*?)(<\/pre>)/sim';
    return preg_replace_callback($regex, 'git_esc_callback', $content);
}
function git_esc_callback($matches) {
    $tag_open = $matches[1];
    $content = $matches[2];
    $tag_close = $matches[3];
    $content = esc_html($content);
    return $tag_open . $content . $tag_close;
}
add_filter('the_content', 'git_esc_html', 2);
add_filter('comment_text', 'git_esc_html', 2);
//强制兼容<pre>
function git_prettify_replace($text) {
    $replace = array(
        '<pre>' => '<pre class="prettyprint linenums" >'
    );
    $text = str_replace(array_keys($replace) , $replace, $text);
    return $text;
}
add_filter('the_content', 'git_prettify_replace');
//首页隐藏一些分类
function exclude_category_home($query) {
    if ($query->is_home) {
        $query->set('cat', git_get_option('git_blockcat')); //隐藏这两个分类
    }
    return $query;
}
add_filter('pre_get_posts', 'exclude_category_home');
function git_exclude_category_search($query) {
    if (!$query->is_admin && $query->is_search) {
        $query->set('cat', git_get_option('git_blockcat_search')); //隐藏这两个分类
    }
    return $query;
}
add_filter('pre_get_posts', 'git_exclude_category_search');
function git_exclude_category_rss($query) {
    if ($query->is_feed) {
        $query->set('cat', git_get_option('git_blockcat_rss')); //隐藏这两个分类
    }
    return $query;
}
add_filter('pre_get_posts', 'git_exclude_category_rss');

//后台日志阅读统计
add_filter('manage_posts_columns', 'postviews_admin_add_column');
function postviews_admin_add_column($columns) {
    $columns['views'] = '阅读';
    return $columns;
}
add_action('manage_posts_custom_column', 'postviews_admin_show', 10, 2);
function postviews_admin_show($column_name, $id) {
    if ($column_name != 'views') return;
    $post_views = get_post_meta($id, "views", true);
    echo $post_views;
}

//后台快捷键回复
function hui_admin_comment_ctrlenter() {
    echo '<script type="text/javascript">
        jQuery(document).ready(function($){
            $("textarea").keypress(function(e){
                if(e.ctrlKey&&e.which==13||e.which==10){
                    $("#replybtn").click();
                }
            });
        });
    </script>';
};
add_action('admin_footer', 'hui_admin_comment_ctrlenter');

//获取所有站点分类id
function Bing_category(){
    $cat_ids = get_transient('Bing_category');
    if (false === $cat_ids) {
        $categories = get_terms('category', 'hide_empty=0');
        $k = [];
        foreach ($categories as $categorie) {
            $k[] = $categorie->term_id;
        }
        $cat_ids = implode(",", $k);
        set_transient('Bing_category', $cat_ids, 60*60*24*5);//缓存5天
    }
    $cat_ids = explode(",", $cat_ids);
    foreach ($cat_ids as $catid) {
        $cat_name = get_cat_name($catid);
        $output = '<span>' . $cat_name . "=(<b>" . $catid . '</b>)</span>&nbsp;&nbsp;';
        echo $output;
    }
}


// PR5 异步任务基础层
function git_async_event_key($job, $object_id) {
    $job = sanitize_key((string) $job);
    $object_id = is_numeric($object_id) ? (string) (int) $object_id : sanitize_text_field((string) $object_id);
    return $job . ':' . $object_id;
}

function git_async_option_name($prefix, $event_key) {
    return $prefix . md5($event_key);
}

function git_async_get_state($job, $object_id) {
    $event_key = git_async_event_key($job, $object_id);
    $state = get_option(git_async_option_name('git_async_state_', $event_key), null);
    return is_array($state) ? $state : null;
}

function git_async_claim_lock($event_key, $state) {
    global $wpdb;
    $lock_name = git_async_option_name('git_async_lock_', $event_key);
    $lock_value = maybe_serialize(array('event_key' => $event_key, 'created' => time()));
    $inserted = $wpdb->query($wpdb->prepare(
        "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
        $lock_name,
        $lock_value
    ));
    if (!$inserted) {
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",
            $lock_name
        ));
        if ($existing) {
            $data = maybe_unserialize($existing);
            $created = (is_array($data) && isset($data['created'])) ? (int) $data['created'] : 0;
            if ($created > 0 && (time() - $created) > 15 * MINUTE_IN_SECONDS) {
                $deleted = $wpdb->query($wpdb->prepare(
                    "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s",
                    $lock_name,
                    $existing
                ));
                if ($deleted) {
                    $inserted = $wpdb->query($wpdb->prepare(
                        "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
                        $lock_name,
                        $lock_value
                    ));
                }
            }
        }
    }
    if (!$inserted) {
        return false;
    }
    update_option(git_async_option_name('git_async_state_', $event_key), $state, false);
    return true;
}

function git_async_earliest_pending_event() {
    $cron = _get_cron_array();
    if (!is_array($cron)) {
        return 0;
    }
    $earliest = 0;
    foreach ($cron as $timestamp => $hooks) {
        if (!is_array($hooks)) {
            continue;
        }
        if (isset($hooks['git_async_dispatch']) || isset($hooks['git_theme_update_cron'])) {
            $timestamp = (int) $timestamp;
            if ($earliest === 0 || $timestamp < $earliest) {
                $earliest = $timestamp;
            }
        }
    }
    return $earliest;
}

function git_async_record_cron_run() {
    update_option('git_async_last_cron_run', time(), false);
}

function git_async_cron_health_notice() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $earliest = git_async_earliest_pending_event();
    if (!$earliest || $earliest > time() - 15 * MINUTE_IN_SECONDS) {
        return;
    }
    $last_run = (int) get_option('git_async_last_cron_run', 0);
    if ($last_run >= $earliest) {
        return;
    }
    echo '<div class="notice notice-warning"><p>检测到异步任务已逾期。请启用 WP-Cron loopback，或配置系统 cron 定时执行 <code>wp cron event run --due-now</code>。</p></div>';
}
add_action('admin_notices', 'git_async_cron_health_notice');

function git_async_release_lock($event_key) {
    global $wpdb;
    $lock_name = git_async_option_name('git_async_lock_', $event_key);
    $wpdb->delete($wpdb->options, array('option_name' => $lock_name));
    delete_option(git_async_option_name('git_async_state_', $event_key));
}

function git_async_schedule($job, $object_id, $args = array()) {
    $event_key = git_async_event_key($job, $object_id);
    if (wp_next_scheduled('git_async_dispatch', array($job, $object_id, $args))) {
        return false;
    }
    $state = array(
        'event_key' => $event_key,
        'job' => sanitize_key((string) $job),
        'object_id' => $object_id,
        'args' => $args,
        'status' => 'pending',
        'attempts' => 0,
        'last_error' => '',
        'next_retry' => 0,
        'created' => time(),
    );
    if (!git_async_claim_lock($event_key, $state)) {
        return false;
    }
    $scheduled = wp_schedule_single_event(time(), 'git_async_dispatch', array($job, $object_id, $args));
    if (!$scheduled) {
        git_async_release_lock($event_key);
        return false;
    }
    return true;
}

function git_async_dispatch($job, $object_id, $args = array()) {
    if (!is_array($args)) {
        $args = array();
    }
    git_async_record_cron_run();
    $event_key = git_async_event_key($job, $object_id);
    $state_key = git_async_option_name('git_async_state_', $event_key);
    $state = get_option($state_key, null);
    if (!is_array($state)) {
        return;
    }
    $state['attempts'] = (int) (isset($state['attempts']) ? $state['attempts'] : 0) + 1;
    $state['status'] = 'running';
    update_option($state_key, $state, false);

    $result = git_async_run_job($job, $object_id, $args);
    if ($result === true) {
        git_async_release_lock($event_key);
        do_action('git_async_job_complete', $job, $object_id, $args);
        return;
    }

    $message = is_wp_error($result) ? $result->get_error_message() : 'unknown error';
    $state['last_error'] = (string) $message;
    if ($state['attempts'] <= 3) {
        $delay = min(15 * MINUTE_IN_SECONDS, 60 * pow(2, $state['attempts'] - 1));
        $state['status'] = 'pending';
        $state['next_retry'] = time() + $delay;
        update_option($state_key, $state, false);
        wp_schedule_single_event($state['next_retry'], 'git_async_dispatch', array($job, $object_id, $args));
    } else {
        $state['status'] = 'failed';
        update_option($state_key, $state, false);
        git_async_release_lock($event_key);
        update_option($state_key, $state, false);
    }
}
add_action('git_async_dispatch', 'git_async_dispatch', 10, 3);

function git_async_run_job($job, $object_id, $args) {
    switch (sanitize_key((string) $job)) {
        case 'weibo_sync':
            return git_async_run_weibo_sync((int) $object_id, $args);
        case 'baidu_submit':
            return git_async_run_baidu_submit((int) $object_id, $args);
        case 'baidu_record':
            return git_async_run_baidu_record((int) $object_id, $args);
        case 'serverchan':
            return git_async_run_serverchan((int) $object_id, $args);
        case 'bing_bg':
            return git_async_run_bing_bg($args);
        case 'external_link':
            return git_async_run_external_link((string) $object_id, $args);
        case 'theme_update_check':
            return git_async_run_theme_update_check($args);
    }
    return new WP_Error('git_async_unknown_job', 'Unknown async job');
}

function git_async_http_error($response, $fallback) {
    if (is_wp_error($response)) {
        return new WP_Error('git_async_http_error', $response->get_error_message());
    }
    $code = (int) wp_remote_retrieve_response_code($response);
    if ($code < 200 || $code >= 300) {
        return new WP_Error('git_async_http_status', $fallback . ' HTTP ' . $code);
    }
    return null;
}

function git_async_run_weibo_sync($post_id, $args) {
    if (get_post_meta($post_id, 'git_weibo_sync', true) == 1) {
        return true;
    }
    $post = get_post($post_id);
    if (!$post || $post->post_status !== 'publish') {
        return true;
    }
    $appkey = git_get_option('git_wbapky_b');
    $username = git_get_option('git_wbuser_b');
    $userpassword = git_get_option('git_wbpasd_b');
    $keywords = '';
    $tags = wp_get_post_tags($post_id);
    if (is_array($tags)) {
        foreach ($tags as $tag) {
            $keywords .= '#' . $tag->name . '#';
        }
    }
    $string1 = '【' . strip_tags($post->post_title) . '】：';
    $string2 = $keywords . ' [阅读全文]：' . get_permalink($post_id);
    $wb_num = (138 - WeiboLength($string1 . $string2)) * 2;
    $status = $string1 . mb_strimwidth(strip_tags(apply_filters('the_content', $post->post_content)), 0, max(0, $wb_num), '...') . $string2;
    $response = wp_remote_post('https://api.weibo.com/2/statuses/update.json', array(
        'timeout' => 5,
        'body' => array('status' => $status, 'source' => $appkey),
        'headers' => array('Authorization' => 'Basic ' . base64_encode($username . ':' . $userpassword)),
    ));
    $error = git_async_http_error($response, 'weibo');
    if ($error) {
        return $error;
    }
    add_post_meta($post_id, 'git_weibo_sync', 1, true);
    return true;
}

function git_async_run_baidu_submit($post_id, $args) {
    if (get_post_meta($post_id, 'git_baidu_submit', true) == 1) {
        return true;
    }
    $api = (string) git_get_option('git_sitemap_api');
    if ($api === '') {
        return true;
    }
    $response = wp_remote_post($api, array(
        'timeout' => 5,
        'method' => 'POST',
        'body' => get_permalink($post_id),
        'headers' => array('Content-Type' => 'text/plain'),
    ));
    $error = git_async_http_error($response, 'baidu_submit');
    if ($error) {
        return $error;
    }
    $body = wp_remote_retrieve_body($response);
    $decoded = json_decode($body, true);
    if (is_array($decoded) && array_key_exists('success', $decoded)) {
        add_post_meta($post_id, 'git_baidu_submit', 1, true);
        return true;
    }
    return new WP_Error('git_async_baidu_submit', 'baidu submit response missing success');
}

function git_async_run_baidu_record($post_id, $args) {
    if (metadata_exists('post', $post_id, 'baidu_record') && (int) get_post_meta($post_id, 'baidu_record', true) === 1) {
        return true;
    }
    $url = get_permalink($post_id);
    $response = wp_remote_get('http://www.baidu.com/s?wd=' . rawurlencode($url), array('timeout' => 5));
    $error = git_async_http_error($response, 'baidu_record');
    if ($error) {
        return $error;
    }
    $body = wp_remote_retrieve_body($response);
    $indexed = (strpos($body, '没有找到该URL，您可以直接访问') === false && strpos($body, '很抱歉，没有找到与') === false) ? 1 : 0;
    update_post_meta($post_id, 'baidu_record', $indexed);
    return true;
}

function git_async_run_serverchan($comment_id, $args) {
    $comment = get_comment($comment_id);
    if (!$comment) {
        return true;
    }
    $key = (string) git_get_option('git_Server_key');
    if ($key === '') {
        return true;
    }
    $text = '网站上有新的评论，请及时查看';
    $desp = '' . $comment->comment_content . "\n***\n<br>\n* 评论人 ：" . get_comment_author($comment_id) . "\n* 文章标题 ：" . get_the_title($comment->comment_post_ID) . "\n* 文章链接 ：" . get_permalink($comment->comment_post_ID) . "\n";
    $response = wp_remote_post('http://sc.ftqq.com/' . rawurlencode($key) . '.send', array(
        'timeout' => 5,
        'body' => array('text' => $text, 'desp' => $desp),
    ));
    $error = git_async_http_error($response, 'serverchan');
    if ($error) {
        return $error;
    }
    return true;
}

function git_async_run_bing_bg($args) {
    $response = wp_remote_get('https://cn.bing.com/HPImageArchive.aspx?format=js&idx=0&n=1', array('timeout' => 5));
    $error = git_async_http_error($response, 'bing');
    if ($error) {
        return $error;
    }
    $arr = json_decode(wp_remote_retrieve_body($response));
    if (!isset($arr->images[0]->url) || !is_string($arr->images[0]->url) || $arr->images[0]->url === '') {
        return new WP_Error('git_async_bing', 'invalid bing response');
    }
    set_transient('Bing_img', 'https://cn.bing.com' . $arr->images[0]->url, DAY_IN_SECONDS);
    return true;
}

function git_external_link_transient_key($url) {
    return 'git_extlink_' . md5((string) $url);
}

function git_parse_external_link_meta($html, $charset = '') {
    $html = (string) $html;
    $fallback_title = '我是标题我是标题我是标题我是标题我是标题我是标题我是标题';
    $title = '';
    $description = '';
    $encoding = strtoupper(trim((string) $charset));
    if ($encoding === '' && preg_match('/<meta[^>]+charset=["\']?\s*([a-zA-Z0-9_\-]+)/i', $html, $charset_match)) {
        $encoding = strtoupper($charset_match[1]);
    }
    if ($encoding !== '' && !in_array($encoding, array('UTF-8', 'UTF8'), true) && function_exists('mb_convert_encoding')) {
        $converted = @mb_convert_encoding($html, 'UTF-8', $encoding);
        if (is_string($converted) && $converted !== '') {
            $html = $converted;
        }
    }
    if (class_exists('DOMDocument')) {
        $previous = libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $loaded = @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if ($loaded) {
            $title_nodes = $dom->getElementsByTagName('title');
            if ($title_nodes->length > 0) {
                $title = trim($title_nodes->item(0)->textContent);
            }
            foreach ($dom->getElementsByTagName('meta') as $meta) {
                if (strtolower(trim($meta->getAttribute('name'))) === 'description') {
                    $description = trim($meta->getAttribute('content'));
                    if ($description !== '') {
                        break;
                    }
                }
            }
        }
    }
    if ($title === '' && preg_match('!<title[^>]*>(.*?)</title>!is', $html, $matches)) {
        $title = trim(html_entity_decode(strip_tags($matches[1]), ENT_QUOTES, 'UTF-8'));
    }
    if ($description === '') {
        if (preg_match("/<meta[^>]+name=[\"']description[\"'][^>]+content=[\"'](.*?)[\"']/is", $html, $matches)) {
            $description = trim(html_entity_decode($matches[1], ENT_QUOTES, 'UTF-8'));
        } elseif (preg_match("/<meta[^>]+content=[\"'](.*?)[\"'][^>]+name=[\"']description[\"']/is", $html, $matches)) {
            $description = trim(html_entity_decode($matches[1], ENT_QUOTES, 'UTF-8'));
        }
    }
    if ($title === '') {
        $title = $fallback_title;
    }
    return array('title' => $title, 'description' => $description);
}

function git_external_link_meta($url) {
    $key = git_external_link_transient_key($url);
    $cached = get_transient($key);
    if (is_array($cached) && isset($cached['title'])) {
        return $cached;
    }
    $fallback = array(
        'title' => '我是标题我是标题我是标题我是标题我是标题我是标题我是标题',
        'description' => '',
        'fetched_at' => 0,
    );
    git_async_schedule('external_link', substr(hash('sha256', (string) $url), 0, 32), array('url' => (string) $url));
    return $fallback;
}

function git_async_run_external_link($object_id, $args) {
    $url = isset($args['url']) ? (string) $args['url'] : '';
    if ($url === '') {
        return new WP_Error('git_async_url', 'missing url');
    }
    $response = wp_remote_get($url, array('timeout' => 5, 'redirection' => 3));
    $error = git_async_http_error($response, 'external_link');
    if ($error) {
        return $error;
    }
    $charset = '';
    $content_type = wp_remote_retrieve_header($response, 'content-type');
    if (is_string($content_type) && preg_match('/charset\s*=\s*([^\s;]+)/i', $content_type, $charset_match)) {
        $charset = trim($charset_match[1], "\"'\t\n\r\0\x0B");
    }
    $meta = git_parse_external_link_meta(wp_remote_retrieve_body($response), $charset);
    $meta['fetched_at'] = time();
    set_transient(git_external_link_transient_key($url), $meta, 12 * HOUR_IN_SECONDS);
    return true;
}

//主题自动更新服务
function git_theme_update_checker() {
    if (empty($GLOBALS['git_theme_update_checker']) && !git_get_option('git_updates_b')) {
        if (!class_exists('ThemeUpdateChecker')) {
            include get_template_directory() . '/modules/updates.php';
        }
        $GLOBALS['git_theme_update_checker'] = new ThemeUpdateChecker('Git-alpha', 'https://u.gitcafe.net/api/info.json');
    }
    return !empty($GLOBALS['git_theme_update_checker']) ? $GLOBALS['git_theme_update_checker'] : null;
}

function git_run_theme_update_check() {
    git_async_record_cron_run();
    $checker = git_theme_update_checker();
    if ($checker) {
        $checker->checkForUpdates();
    }
}

function git_schedule_theme_update_check() {
    if (git_get_option('git_updates_b')) {
        return;
    }
    if (!wp_next_scheduled('git_theme_update_cron')) {
        $last = (int) get_option('git_theme_update_last_check', 0);
        if ($last === 0 || (time() - $last) >= DAY_IN_SECONDS) {
            wp_schedule_single_event(time(), 'git_theme_update_cron');
        }
    }
}
add_action('git_theme_update_cron', 'git_run_theme_update_check');

function git_maybe_force_theme_update_check() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $force = false;
    if (isset($_GET['git_force_theme_update_check'])) {
        $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';
        $force = (bool) wp_verify_nonce($nonce, 'git_force_theme_update_check');
    }
    if (get_option('git_force_theme_update_check') === '1') {
        delete_option('git_force_theme_update_check');
        $force = true;
    }
    if ($force) {
        git_async_schedule('theme_update_check', 'update');
    } else {
        git_schedule_theme_update_check();
    }
}
add_action('admin_init', 'git_maybe_force_theme_update_check');

function git_async_run_theme_update_check($args) {
    git_run_theme_update_check();
    return true;
}

if (!git_get_option('git_updates_b')) {
    git_theme_update_checker();
}

//评论拒绝HTML代码
if (git_get_option('git_html_comment')) {
    function git_comment_post($incoming_comment){
        $incoming_comment['comment_content'] = htmlspecialchars($incoming_comment['comment_content']);
        $incoming_comment['comment_content'] = str_replace("'", '&apos;', $incoming_comment['comment_content']);
        return $incoming_comment;
    }
    function git_comment_display($comment_to_display){
        $comment_to_display = str_replace('&apos;', "'", $comment_to_display);
        return $comment_to_display;
    }
    add_filter('preprocess_comment', 'git_comment_post', '', 1);
    add_filter('comment_text', 'git_comment_display', '', 1);
    add_filter('comment_text_rss', 'git_comment_display', '', 1);
    add_filter('comment_excerpt', 'git_comment_display', '', 1);
}

//中文文件重命名
function git_upload_filter($file) {
    $time = date("YmdHis");
    $file['name'] = $time . "" . mt_rand(1, 100) . "." . pathinfo($file['name'], PATHINFO_EXTENSION);
    return $file;
}
add_filter('wp_handle_upload_prefilter', 'git_upload_filter');
//后台文章重新排序
function git_post_order_in_admin($wp_query) {
    if (is_admin()) {
        $wp_query->set('orderby', 'modified');
        $wp_query->set('order', 'DESC');
    }
}
add_filter('pre_get_posts', 'git_post_order_in_admin');

//UA信息
if (git_get_option('git_ua_b')) {
    function user_agent($ua){
        //开始解析操作系统
        $os = null;
        if (preg_match('/Windows NT 6.0/i', $ua)) {
            $os = 'Windows Vista';
        } elseif (preg_match('/Windows NT 6.1/i', $ua)) {
            $os = 'Windows 7';
        } elseif (preg_match('/Windows NT 6.2/i', $ua)) {
            $os = 'Windows 8';
        } elseif (preg_match('/Windows NT 6.3/i', $ua)) {
            $os = 'Windows 8.1';
        } elseif (preg_match('/Windows NT 10.0/i', $ua)) {
            $os = 'Windows 10';
        } elseif (preg_match('/Windows NT 5.1/i', $ua)) {
            $os = 'Windows XP';
        } elseif (preg_match('/Mac OS X/i', $ua)) {
            $os = 'Mac OS X';
        } elseif (preg_match('#Linux#i', $ua)) {
            $os = 'Linux ';
        } elseif (preg_match('#Windows Phone#i', $ua)) {
            $os = 'Windows Phone ';
        } elseif (preg_match('/Windows NT 5.2/i', $ua) && preg_match('/Win64/i', $ua)) {
            $os = 'Windows XP 64 bit';
        } elseif (preg_match('/Android ([0-9.]+)/i', $ua, $matches)) {
            $os = 'Android ' . $matches[1];
        } elseif (preg_match('/iPhone OS ([_0-9]+)/i', $ua, $matches)) {
            $os = 'iPhone ' . $matches[1];
        } else {
            $os = '未知操作系统';
        }
        if (preg_match('#(Camino|Chimera)[ /]([a-zA-Z0-9.]+)#i', $ua, $matches)) {
            $browser = 'Camino ' . $matches[2];
        } elseif (preg_match('#SE 2([a-zA-Z0-9.]+)#i', $ua, $matches)) {
            $browser = '搜狗浏览器 2' . $matches[1];
        } elseif (preg_match('#360([a-zA-Z0-9.]+)#i', $ua, $matches)) {
            $browser = '360浏览器 ' . $matches[1];
        } elseif (preg_match('#Maxthon( |\\/)([a-zA-Z0-9.]+)#i', $ua, $matches)) {
            $browser = 'Maxthon 浏览器' . $matches[2];
        } elseif (preg_match('#Chrome/([a-zA-Z0-9.]+)#i', $ua, $matches)) {
            $browser = 'Chrome ' . $matches[1];
        } elseif (preg_match('#XiaoMi/MiuiBrowser/([0-9.]+)#i', $ua, $matches)) {
            $browser = '小米浏览器 ' . $matches[1];
        } elseif (preg_match('#Safari/([a-zA-Z0-9.]+)#i', $ua, $matches)) {
            $browser = 'Safari浏览器 ' . $matches[1];
        } elseif (preg_match('#opera mini#i', $ua)) {
            preg_match('#Opera/([a-zA-Z0-9.]+)#i', $ua, $matches);
            $browser = 'Opera Mini ' . $matches[1];
        } elseif (preg_match('#Opera.([a-zA-Z0-9.]+)#i', $ua, $matches)) {
            $browser = 'Opera ' . $matches[1];
        } elseif (preg_match('#TencentTraveler ([a-zA-Z0-9.]+)#i', $ua, $matches)) {
            $browser = '腾讯TT浏览器 ' . $matches[1];
        } elseif (preg_match('#(UCWEB|UBrowser|UCBrowser)/([a-zA-Z0-9.]+)#i', $ua, $matches)) {
            $browser = 'UC浏览器 ' . $matches[1];
        } elseif (preg_match('#(QQ|TIM)/([a-zA-Z0-9.]+)#i', $ua, $matches)) {
            $browser = '手机QQ ' . $matches[1];
        } elseif (preg_match('#Vivaldi/([a-zA-Z0-9.]+)#i', $ua, $matches)) {
            $browser = 'Vivaldi浏览器 ' . $matches[1];
        } elseif (preg_match('#wp-(iphone|android)/([a-zA-Z0-9.]+)#i', $ua, $matches)) {
            $browser = 'WordPress客户端 ' . $matches[1];
        } elseif (preg_match('#MicroMessenger/([a-zA-Z0-9.]+)#i', $ua, $matches)) {
            $browser = '微信浏览器 ' . $matches[1];
        } elseif (preg_match('#Edge ([a-zA-Z0-9.]+)#i', $ua, $matches)) {
            $browser = '微软Edge浏览器 ' . $matches[1];
        } elseif (preg_match('#MSIE ([a-zA-Z0-9.]+)#i', $ua, $matches)) {
            $browser = 'Internet Explorer ' . $matches[1];
        } elseif (preg_match('#(Firefox|Phoenix|SeaMonkey|Firebird|BonEcho|GranParadiso|Minefield|Iceweasel)/([a-zA-Z0-9.]+)#i', $ua, $matches)) {
            $browser = 'Firefox浏览器 ' . $matches[2];
        } else {
            $browser = '未知浏览器';
        }
        return $os . "  |  " . $browser;
    }
}
//添加碎语功能
function git_shuoshuo() {
    $labels = array(
        'name' => '说说',
        'singular_name' => '说说',
        'add_new' => '发表说说',
        'add_new_item' => '发表说说',
        'edit_item' => '编辑说说',
        'new_item' => '新说说',
        'view_item' => '查看说说',
        'search_items' => '搜索说说',
        'not_found' => '暂无说说',
        'not_found_in_trash' => '没有已遗弃的说说',
        'menu_name' => '说说'
    );
    $args = array(
        'labels' => $labels,
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'capability_type' => 'post',
        'menu_icon' => 'dashicons-megaphone',
        'menu_position' => 4,
        'supports' => array(
            'editor',
            'title',
            'author'
        )
    );
    register_post_type('shuoshuo', $args);
}
add_action('init', 'git_shuoshuo');

//添加产品功能
if (!defined('UM_DIR') || !defined('WC_PLUGIN_FILE')) { /*如果安装um/Woo的话，就禁用这个功能*/
    function git_product() {
        $labels = array(
            'name' => '产品',
            'singular_name' => '产品',
            'menu_name' => '产品',
            'name_admin_bar' => '产品',
            'archives' => '产品分类',
            'parent_item_colon' => '父分类',
            'all_items' => '所有产品',
            'add_new_item' => '添加新的产品',
            'add_new' => '添加新产品',
            'new_item' => '新产品',
            'edit_item' => '编辑产品',
            'update_item' => '更新产品',
            'view_item' => '查看产品',
            'search_items' => '搜索产品',
            'not_found' => '没有产品',
            'not_found_in_trash' => '回收站内没有产品',
            'featured_image' => '特色图片',
            'set_featured_image' => '设置特色图片',
            'remove_featured_image' => '移除特色图片',
            'use_featured_image' => '设为特色图片',
            'insert_into_item' => '插入产品',
            'uploaded_to_this_item' => '上传',
            'items_list' => '产品列表',
            'items_list_navigation' => '产品列表导航',
            'filter_items_list' => '筛选产品列表',
        );
        $rewrite = array(
            'slug' => 'product',
            'with_front' => true,
            'pages' => true,
            'feeds' => true,
        );
        $args = array(
            'label' => '产品',
            'description' => '产品功能',
            'labels' => $labels,
            'supports' => array(
                'title',
                'editor',
                'excerpt',
                'author',
                'thumbnail',
                'comments',
                'custom-fields',
            ) ,
            'hierarchical' => false,
            'public' => true,
            'menu_position' => 7,
            'menu_icon' => 'dashicons-cart',
            'show_in_admin_bar' => true,
            'show_in_nav_menus' => true,
            'can_export' => true,
            'has_archive' => 'product',
            'exclude_from_search' => true,
            'publicly_queryable' => true,
            'rewrite' => $rewrite,
            'capability_type' => 'page',
        );
        register_post_type('product', $args);
    }
    add_action('init', 'git_product', 0);
    //产品的固定连接格式
    function custom_product_link($link, $post = 0) {
        if ($post->post_type == 'product') {
            return home_url('product/' . $post->ID . '.html');
        } else {
            return $link;
        }
    }
    add_filter('post_type_link', 'custom_product_link', 1, 3);
    function custom_product_rewrites_init() {
        add_rewrite_rule('product/([0-9]+)?.html$', 'index.php?post_type=product&p=$matches[1]', 'top');
    }
    add_action('init', 'custom_product_rewrites_init');
}

//压缩html代码
function wp_compress_html_main($buffer){
    if ( substr( ltrim( $buffer ), 0, 5) == '<?xml' ) return $buffer;
    $initial = strlen($buffer);
    if ($initial < 4096) return $buffer;
    $buffer = explode("<!--wp-compress-html-->", $buffer);
    $count = count($buffer);
    $buffer_out = '';
    for ($i = 0; $i < $count; $i++) {
        if (stristr($buffer[$i], '<!--wp-compress-html no compression-->')) {
            $buffer[$i] = str_replace("<!--wp-compress-html no compression-->", " ", $buffer[$i]);
        } else {
            $buffer[$i] = str_replace("\t", " ", $buffer[$i]);
            $buffer[$i] = str_replace("\n\n", "\n", $buffer[$i]);
            $buffer[$i] = str_replace("\n", "", $buffer[$i]);
            $buffer[$i] = str_replace("\r", "", $buffer[$i]);
            while (stristr($buffer[$i], '  ')) {
                $buffer[$i] = str_replace("  ", " ", $buffer[$i]);
            }
        }
        $buffer_out .= $buffer[$i];
    }
    $final = strlen($buffer_out);
    $savings = $initial !== 0 ? round(($initial - $final) / $initial * 100, 2) : 0;
    $buffer_out .= "\n<!--压缩前的大小: {$initial} bytes; 压缩后的大小: {$final} bytes; 节约：{$savings}% -->";
    return $buffer_out;
}
function wp_compress_html(){
    if (is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST) || is_feed()) {
        return;
    }
    ob_start('wp_compress_html_main');
}
function git_unCompress($content)
{
    if (preg_match_all('/(crayon-|<?xml|script|textarea|<\\/pre>)/i', $content, $matches)) {
        $content = '<!--wp-compress-html--><!--wp-compress-html no compression-->' . $content;
        $content .= '<!--wp-compress-html no compression--><!--wp-compress-html-->';
    }
    return $content;
}
if (git_get_option('git_compress')) {
    add_action('get_header', 'wp_compress_html');
    add_filter('the_content', 'git_unCompress');
}
//增强编辑器开始
function git_editor_buttons($buttons) {
    $buttons[] = 'fontselect';
    $buttons[] = 'fontsizeselect';
    $buttons[] = 'backcolor';
    return $buttons;
}
add_filter('mce_buttons_3', 'git_editor_buttons');
//获取访客VIP样式
if (git_get_option('git_vip')):
    function get_author_class($comment_author_email, $user_id) {
        $normalized_email = strtolower(trim((string) $comment_author_email));
        $cache_key = 'author_count_' . md5($normalized_email);
        $author_count = get_transient($cache_key);
        if(false === $author_count){
        global $wpdb;
        $author_count = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $wpdb->comments WHERE comment_author_email = %s",
            $normalized_email
        ));
        set_transient($cache_key, $author_count, 60*60*2);//缓存2小时
        }
        if ($author_count >= 1 && $author_count < git_get_option('git_vip1')) echo '<a class="vip1" title="评论达人 LV.1"></a>';
        else if ($author_count >= git_get_option('git_vip1') && $author_count < git_get_option('git_vip2')) echo '<a class="vip2" title="评论达人 LV.2"></a>';
        else if ($author_count >= git_get_option('git_vip2') && $author_count < git_get_option('git_vip3')) echo '<a class="vip3" title="评论达人 LV.3"></a>';
        else if ($author_count >= git_get_option('git_vip3') && $author_count < git_get_option('git_vip4')) echo '<a class="vip4" title="评论达人 LV.4"></a>';
        else if ($author_count >= git_get_option('git_vip4') && $author_count < git_get_option('git_vip5')) echo '<a class="vip5" title="评论达人 LV.5"></a>';
        else if ($author_count >= git_get_option('git_vip5') && $author_count < git_get_option('git_vip6')) echo '<a class="vip6" title="评论达人 LV.6"></a>';
        else if ($author_count >= git_get_option('git_vip6')) echo '<a class="vip7" title="评论达人 LV.7"></a>';
    }
endif;

//管理后台添加按钮
function git_custom_adminbar_menu($wp_admin_bar) {
    if (!is_user_logged_in()) {
        return;
    }
    if (!is_super_admin() || !is_admin_bar_showing()) {
        return;
    }
    $wp_admin_bar->add_menu(array(
        'id' => 'git_option',
        'title' => '主题选项', /* 设置链接名 */
        'href' => 'admin.php?page=git-theme-options'
    ));
    $wp_admin_bar->add_menu(array(
        'id' => 'git_guide',
        'title' => 'Git主题使用文档', /* 设置链接名 */
        'href' => 'http://gitcafe.net/archives/3275.html', /* 设置链接地址 */
        'meta' => array(
            'target' => '_blank'
        )
    ));
}
add_action('admin_bar_menu', 'git_custom_adminbar_menu', 100);

// 评论添加@，来自：http://www.ludou.org/wordpress-comment-reply-add-at.html
function git_comment_add_at($comment_text, $comment = '') {
    if ($comment->comment_parent > 0) {
        $comment_text = '@<a href="#comment-' . $comment->comment_parent . '">' . get_comment_author($comment->comment_parent) . '</a> ' . $comment_text;
    }
    return $comment_text;
}
add_filter('comment_text', 'git_comment_add_at', 20, 2);
//导航单页函数
function get_the_link_items($id = null) {
    $bookmarks = get_bookmarks('orderby=date&category=' . $id);
    $output = '';
    if (!empty($bookmarks)) {
        $output.= '<div class="link_items fontSmooth">';
        foreach ($bookmarks as $bookmark) {
            $output.= '<div class="link_item"><a class="link_item_inner apollo_' . $bookmark->link_rating . '" rel="nofollow" href="' . $bookmark->link_url . '" title="' . $bookmark->link_description . '" target="_blank" ><span class="sitename sitecolor_' . mt_rand(1, 14) . '">' . $bookmark->link_name . '</span></a></div>';
        }
        $output.= '</div>';
    }
    return $output;
}
function get_link_items() {
    $linkcats = get_terms('link_category', 'orderby=count&hide_empty=1&exclude=' . git_get_option('git_linkpage_cat'));
    if (!empty($linkcats)) {
        foreach ($linkcats as $linkcat) {
            $result.= '<h2 class="link_title">' . $linkcat->name . '</h2>';
            if ($linkcat->description) $result.= '<div class="link_description">' . $linkcat->description . '</div>';
            $result.= get_the_link_items($linkcat->term_id);
        }
    } else {
        $result = get_the_link_items();
    }
    return $result;
}

//保护后台登录
//救命啊！ps.很好，搜索这段代码很可能意味着你把自己后台给锁了，将下面保护后台登录这段代码删除即可
//开始删除
if (git_get_option('git_admin')) {
    function git_login_protection()
    {
        $key = (string) git_get_option('git_admin_q');
        $expected = (string) git_get_option('git_admin_a');
        $provided = ($key !== '' && isset($_GET[$key]) && is_string($_GET[$key])) ? (string) wp_unslash($_GET[$key]) : '';
        if ($provided === '' || $expected === '' || !hash_equals($expected, $provided)) {
            wp_die('您的访问密码错误，请使用加密链接登录，如果不明白怎么回事，请直接到主题function文件搜索【救命】');
        }
    }
    add_action('login_enqueue_scripts', 'git_login_protection');
}
//删除到这里结束

//获取页面id，并且不可重用
function git_page_id( $pagephp ) {
    global $wpdb;
    $template = 'pages/' . sanitize_text_field((string) $pagephp) . '.php';
    $page_id = $wpdb->get_var($wpdb->prepare(
        "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s LIMIT 1",
        '_wp_page_template',
        $template
    ));
    return $page_id ? (int) $page_id : 0;
}

function git_page_url( $pagephp, $fallback = '' ) {
    $page_id = git_page_id($pagephp);
    if ($page_id) {
        $url = get_permalink($page_id);
        if ($url) {
            return $url;
        }
    }
    return $fallback !== '' ? $fallback : home_url('/');
}

// 内链图片src
function link_the_thumbnail_src(){
    global $post;
    ob_start();
    ob_end_clean();
    $content = $post->post_content;
    preg_match('/src="(.*?)"/i', $content, $matches, PREG_OFFSET_CAPTURE, 0);
    $post_thumbnail_src = $matches[1][0];
    if (empty($post_thumbnail_src)) {
        $post_thumbnail_src = GIT_URL . '/assets/img/pic/' . mt_rand(1, 12) . '.jpg';
    }
    return $post_thumbnail_src;
}

//文章目录,来自露兜,云落修改
if (git_get_option('git_article_list')) {
    function article_index($content) {
        $matches = array();
        $ul_li = '';
        $r = "/<h2>([^<]+)<\/h2>/im";
        if (is_single() && preg_match_all($r, $content, $matches)) {
            foreach ($matches[1] as $num => $title) {
                $title = trim(strip_tags($title));
                $content = str_replace($matches[0][$num], '<h2 id="title-' . $num . '">' . $title . '</h2>', $content);
                $ul_li.= '<li><a href="#title-' . $num . '">' . $title . "</a></li>\n";
            }
            $content = '<div id="article-index">
                            <strong>文章目录<a class="hidetoc">[隐藏]</a></strong>
                            <ul id="index-ul">' . $ul_li . '</ul>
                        </div>' . $content;
        }
        return $content;
    }
    add_filter('the_content', 'article_index');
}

//评论地址更换
function git_comment_author( $query_vars ) {
	if ( array_key_exists( 'author_name', $query_vars ) ) {
		global $wpdb;
		$author_id = $wpdb->get_var( $wpdb->prepare( "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key='first_name' AND meta_value = %s", $query_vars['author_name'] ) );
		if ( $author_id ) {
			$query_vars['author'] = $author_id;
			unset( $query_vars['author_name'] );
		}
	}
	return $query_vars;
}
add_filter( 'request', 'git_comment_author' );

function git_comment_author_link( $link, $author_id, $author_nicename ) {
	$my_name = get_user_meta( $author_id, 'first_name', true );
	if ( $my_name ) {
		$link = str_replace( $author_nicename, $my_name, $link );
	}
	return $link;
}
add_filter( 'author_link', 'git_comment_author_link', 10, 3 );

//默认头像
function deel_avatar_default() {
    return GIT_URL . '/assets/img/default.png';
}
//懒加载
if (git_get_option('git_lazyload')) {
    function lazyload($content){
        if (!is_feed() || !is_robots()) {
            $content = preg_replace('/<img(.+)src=[\'"]([^\'"]+)[\'"](.*)>/i', "<img\$1data-original=\"\$2\" \$3>\n<noscript>\$0</noscript>", $content);
        }
        return $content;
    }
    add_filter('the_content', 'lazyload');
}

//只搜索文章标题
function git_search_by_title($search, $wp_query) {
    if (!empty($search) && !empty($wp_query->query_vars['search_terms'])) {
        global $wpdb;
        $q = $wp_query->query_vars;
        $n = !empty($q['exact']) ? '' : '%';
        $search = array();
        foreach ((array)$q['search_terms'] as $term) {
            $search[] = $wpdb->prepare("{$wpdb->posts}.post_title LIKE %s", $n . $wpdb->esc_like($term) . $n);
        }
        if (!is_user_logged_in()) {
            $search[] = "{$wpdb->posts}.post_password = ''";
        }
        $search = ' AND ' . implode(' AND ', $search);
    }
    return $search;
}
add_filter('posts_search', 'git_search_by_title', 10, 2);

//HTML5 桌面通知
function Notification_js() {
    if (git_get_option('git_notification_days') && git_get_option('git_notification_title') && git_get_option('git_notification_body') && git_get_option('git_notification_icon') && git_get_option('git_notification_cookie')) {
?>
    <script type="text/javascript">
    if (window.Notification) {
	function setCookie(name, value) {
		var exp = new Date();
		exp.setTime(exp.getTime() + <?php echo git_get_option('git_notification_days'); ?> * 24 * 60 * 60 * 1000);
		document.cookie = name + "=" + escape(value) + ";expires=" + exp.toGMTString() + ";path=/";
	}
	function getCookie(name) {
		var arr = document.cookie.match(new RegExp("(^| )" + name + "=([^;]*)(;|$)"));
		if (arr != null) return unescape(arr[2]);
		return null
	}
	var popNotice = function() {
			if (Notification.permission == "granted") {
                setTimeout(function() {
                var n = new Notification("<?php
        echo git_get_option('git_notification_title'); ?>", {
                    body: "<?php
        echo git_get_option('git_notification_body'); ?>",
                    icon: "<?php
        echo git_get_option('git_notification_icon'); ?>"
                });
				n.onclick = function() {
					window.location.href="<?php
        echo git_get_option('git_notification_link'); ?>";
					n.close()
				};
				n.onclose = function() {
					setCookie("git_Notification", "<?php
        echo git_get_option('git_notification_cookie'); ?>")
				}
                }, 2 * 1000)
			}
		};
	if (getCookie("git_Notification") == "<?php
        echo git_get_option('git_notification_cookie'); ?>") {
		console.log("您已关闭桌面弹窗提醒，有效期为<?php
        echo git_get_option('git_notification_days'); ?>天！")
	} else {
		if (Notification.permission == "granted") {
			popNotice()
		} else if (Notification.permission != "denied") {
			Notification.requestPermission(function(permission) {
				popNotice()
			})
		}
	}
} else {
	console.log("您的浏览器不支持Web Notification")
}
</script>
    <?php
    }
}
add_action('get_footer', 'Notification_js');

//标签增加另外选项
class Git_Tax_Image{
    function __construct(){
		add_action( 'post_tag_add_form_fields', array( $this, 'add_tax_image_field' ) );
		add_action( 'post_tag_edit_form_fields', array( $this, 'edit_tax_image_field' ) );
		add_action( 'edited_post_tag', array( $this, 'save_tax_meta' ), 10, 2 );
		add_action( 'create_post_tag', array( $this, 'save_tax_meta' ), 10, 2 );
    } // __construct
    public function add_tax_image_field(){
    ?>
        <div class="form-field">
            <label for="term_meta[tax_image]">标签封面</label>
            <input type="text" name="term_meta[tax_image]" id="term_meta[tax_image]" value="" />
            <p class="description">输入标签封面图片URL</p>
        </div><!-- /.form-field -->
        <div class="form-field">
            <label for="term_meta[tax_title]">标签标题</label>
            <input type="text" name="term_meta[tax_title]" id="term_meta[tax_title]" value="" />
            <p class="description">输入标签标题</p>
        </div>

    <?php
    } // add_tax_image_field
    public function edit_tax_image_field( $term ){
        $term_id = $term->term_id;
        $term_meta = get_option( "ludou_taxonomy_$term_id" );
        if (!is_array($term_meta)) {
            $term_meta = array();
        }
        $image = isset($term_meta['tax_image']) ? $term_meta['tax_image'] : '';
        $keywords = isset($term_meta['tax_title']) ? $term_meta['tax_title'] : '';

    ?>
        <tr class="form-field">
            <th scope="row">
                <label for="term_meta[tax_image]">标签封面</label>
                <td>
                    <input type="text" name="term_meta[tax_image]" id="term_meta[tax_image]" value="<?php echo esc_url( $image ); ?>" />
                    <p class="description">输入标签封面图片URL</p>
                </td>
            </th>
        </tr><!-- /.form-field -->
        <tr class="form-field">
            <th scope="row">
                <label for="term_meta[tax_title]">标签标题</label>
                <td>
                    <input type="text" name="term_meta[tax_title]" id="term_meta[tax_title]" value="<?php echo esc_attr( $keywords ); ?>" />
                    <p class="description">输入标签标题</p>
                </td>
            </th>
        </tr>
    <?php
    } // edit_tax_image_field
    public function save_tax_meta( $term_id ){

        if ( isset( $_POST['term_meta'] ) ) {
            $t_id = $term_id;
            $term_meta = array();
            $term_meta['tax_image'] = isset ( $_POST['term_meta']['tax_image'] ) ? esc_url( $_POST['term_meta']['tax_image'] ) : '';
            $term_meta['tax_title'] = isset ( $_POST['term_meta']['tax_title'] ) ? $_POST['term_meta']['tax_title'] : '';
            update_option( "ludou_taxonomy_$t_id", $term_meta );
        } // if isset( $_POST['term_meta'] )
    } // save_tax_meta

} // Git_Tax_Image

$wptt_tax_image = new Git_Tax_Image();
//WordPress函数代码结束,打算在本文件添加代码的建议参照这个方法：http://gitcafe.net/archives/4032.html


