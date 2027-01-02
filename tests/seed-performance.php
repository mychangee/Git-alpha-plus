<?php
/**
 * Idempotent PR5 performance fixtures.
 */

global $wpdb;

function git_pr5_seed_user($login, $email, $role, $display_name) {
    $user = get_user_by('login', $login);
    if ($user) {
        return (int) $user->ID;
    }
    $id = wp_insert_user(array(
        'user_login' => $login,
        'user_pass' => 'Pr5Pass123!',
        'user_email' => $email,
        'display_name' => $display_name,
        'role' => $role,
    ));
    return is_wp_error($id) ? 0 : (int) $id;
}

function git_pr5_seed_post($title, $content, $author_id, $tag_names = array()) {
    $existing = get_posts(array(
        'post_type' => 'post',
        'post_status' => 'any',
        'title' => $title,
        'numberposts' => 1,
    ));
    $data = array(
        'post_title' => $title,
        'post_content' => $content,
        'post_status' => 'publish',
        'post_type' => 'post',
        'post_author' => (int) $author_id,
    );
    if ($existing) {
        $data['ID'] = (int) $existing[0]->ID;
        wp_update_post($data);
        $post_id = (int) $existing[0]->ID;
    } else {
        $post_id = wp_insert_post($data);
    }
    if (is_wp_error($post_id) || !$post_id) {
        return 0;
    }
    if (!empty($tag_names)) {
        wp_set_post_tags($post_id, $tag_names, false);
    }
    return (int) $post_id;
}

function git_pr5_seed_comment($post_id, $author, $email, $content, $user_id = 0) {
    global $wpdb;
    $existing = $wpdb->get_var($wpdb->prepare(
        "SELECT comment_ID FROM {$wpdb->comments} WHERE comment_post_ID = %d AND comment_author_email = %s AND comment_content = %s LIMIT 1",
        (int) $post_id,
        $email,
        $content
    ));
    if ($existing) {
        return (int) $existing;
    }
    $id = wp_insert_comment(array(
        'comment_post_ID' => (int) $post_id,
        'comment_author' => $author,
        'comment_author_email' => $email,
        'comment_content' => $content,
        'comment_approved' => 1,
        'user_id' => (int) $user_id,
    ));
    return $id ? (int) $id : 0;
}

$author_a = git_pr5_seed_user('pr5_author_a', 'pr5_author_a@example.com', 'author', 'PR5 Author A');
$author_b = git_pr5_seed_user('pr5_author_b', 'pr5_author_b@example.com', 'author', 'PR5 Author B');

$seed_users = array();
for ($i = 1; $i <= 18; $i++) {
    $login = sprintf('pr5_user_%02d', $i);
    $email = $login . '@example.com';
    $uid = git_pr5_seed_user($login, $email, 'subscriber', 'PR5 User ' . $i);
    if ($uid) {
        $seed_users[] = $uid;
    }
}

$post_a = git_pr5_seed_post(
    'PR5 作者 A 文章',
    "这是 PR5 作者 A 的文章，包含 PR5标签 自动内链测试和 alpha 搜索词。",
    $author_a,
    array('PR5标签')
);
$post_b = git_pr5_seed_post(
    'PR5 作者 B 文章',
    "这是 PR5 作者 B 的文章，包含 PR5标签 自动内链测试和 beta 搜索词。",
    $author_b,
    array('PR5标签')
);

if ($post_a) {
    git_pr5_seed_comment($post_a, 'PR5 Alpha', 'pr5_alpha@example.com', 'PR5 alpha comment one', 0);
    git_pr5_seed_comment($post_a, 'PR5 Alpha', 'pr5_alpha@example.com', 'PR5 alpha comment two', 0);
}
if ($post_b) {
    git_pr5_seed_comment($post_b, 'PR5 Beta', 'pr5_beta@example.com', 'PR5 beta comment one', 0);
}

if (class_exists('Points_Class')) {
    Points_Class::activate();
}
if (class_exists('Points_Database')) {
    $table = Points_Database::points_get_table('users');
    $all_users = array_merge(array($author_a, $author_b), $seed_users);
    $index = 1;
    foreach ($all_users as $uid) {
        if (!$uid) {
            continue;
        }
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT point_id FROM {$table} WHERE user_id = %d AND description = %s AND status = %s LIMIT 1",
            $uid,
            'pr5_seed_points',
            POINTS_STATUS_ACCEPTED
        ));
        if (!$existing && class_exists('Points')) {
            Points::set_points($index * 10, $uid, array(
                'description' => 'pr5_seed_points',
                'status' => POINTS_STATUS_ACCEPTED,
            ));
        }
        $index++;
    }
}

$comment_index = 1;
foreach ($seed_users as $uid) {
    $post_id = $post_a ?: $post_b ?: 0;
    if (!$post_id) {
        break;
    }
    $user = get_user_by('id', $uid);
    if ($user) {
        git_pr5_seed_comment(
            $post_id,
            $user->display_name,
            $user->user_email,
            'PR5 seed user comment ' . $comment_index,
            $uid
        );
    }
    $comment_index++;
}

$options = get_option('git_options_setup', array());
if (!is_array($options)) {
    $options = array();
}
$options['git_sidebar_cache'] = '1';
$options['git_compress'] = '1';
$options['git_autolink_b'] = '1';
$options['git_autolink_1'] = '1';
$options['git_autolink_2'] = '2';
$options['git_baidurecord_b'] = '1';
$options['git_sinasync_b'] = '1';
$options['git_wbapky_b'] = 'test_source';
$options['git_wbuser_b'] = 'test_user';
$options['git_wbpasd_b'] = 'test_pass';
$options['git_sitemap_api'] = 'http://example.test/baidu-submit';
$options['git_Server'] = '1';
$options['git_Server_key'] = 'testkey';
$options['git_updates_b'] = '0';
$options['git_vip'] = '1';
$options['git_vip1'] = '2';
$options['git_vip2'] = '3';
$options['git_vip3'] = '4';
$options['git_vip4'] = '5';
$options['git_vip5'] = '6';
$options['git_vip6'] = '7';
$options['git_jqcdn'] = 'git_jqcdn_upai';
$options['git_qr_b'] = '0';
$options['git_snow_b'] = '0';
$options['git_bdshare_b'] = '1';
$options['git_loginbg'] = '';
update_option('git_options_setup', $options);
if (function_exists('git_update_options')) {
    git_update_options();
}

$widgets = get_option('widget_text', array());
if (!is_array($widgets)) {
    $widgets = array();
}
if (!isset($widgets[2])) {
    $widgets[2] = array(
        'title' => '侧栏测试',
        'text' => '侧栏测试内容',
        'filter' => true,
        'visual' => true,
    );
} else {
    $widgets[2]['title'] = '侧栏测试';
    $widgets[2]['text'] = '侧栏测试内容';
    unset($widgets[2]['wc_cache']);
}
$widgets['_multiwidget'] = 1;
update_option('widget_text', $widgets);

$sidebars = get_option('sidebars_widgets', array());
if (!is_array($sidebars)) {
    $sidebars = array();
}
$site_widgets = isset($sidebars['widget_sitesidebar']) && is_array($sidebars['widget_sitesidebar'])
    ? $sidebars['widget_sitesidebar']
    : array();
if (!in_array('text-2', $site_widgets, true)) {
    $site_widgets[] = 'text-2';
}
$sidebars['widget_sitesidebar'] = array_values(array_unique($site_widgets));
update_option('sidebars_widgets', $sidebars);

$stubs = array(
    'active' => false,
    'stubs' => array(
        array('url_contains' => 'api.weibo.com', 'delay' => 10, 'status' => 200, 'body' => '{}'),
        array('url_contains' => 'www.baidu.com/s?wd=', 'delay' => 10, 'status' => 200, 'body' => '已收录'),
        array('url_contains' => 'example.test/baidu-submit', 'delay' => 10, 'status' => 200, 'body_json' => array('success' => 1)),
        array('url_contains' => 'sc.ftqq.com', 'delay' => 10, 'status' => 200, 'body' => '{"errno":0}'),
        array('url_contains' => 'api.github.com/repos/mychangee/Git-alpha-plus/releases/latest', 'delay' => 10, 'status' => 200, 'body_json' => array('tag_name' => 'v99.0.0', 'html_url' => 'http://example.test/release', 'assets' => array(array('name' => 'Git-alpha-99.0.0.zip', 'browser_download_url' => 'http://example.test/theme.zip')))),
        array('url_contains' => 'cn.bing.com/HPImageArchive', 'delay' => 10, 'status' => 200, 'body_json' => array('images' => array(array('url' => '/th?id=pr5')))),
        array('url_contains' => 'example.test/external-link', 'delay' => 10, 'status' => 200, 'body' => '<html><head><title>PR5 External Link</title><meta name="description" content="PR5 external description"></head><body>ok</body></html>'),
    ),
);
@file_put_contents('/var/www/mail/wordpress-http-stubs.json', wp_json_encode($stubs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
@file_put_contents('/var/www/mail/wordpress-http-log.jsonl', '');
update_option('git_seed_performance_version', '1', false);
