<?php
/**
 * Idempotent seed data for the local WordPress harness.
 */

if (get_option('git_seed_version') === '1') {
    return;
}

$subscriber = get_user_by('login', 'subscriber');
if (!$subscriber) {
    wp_insert_user(array(
        'user_login' => 'subscriber',
        'user_pass' => 'subpass',
        'user_email' => 'subscriber@example.com',
        'display_name' => 'Subscriber',
        'role' => 'subscriber',
    ));
}

$term = term_exists('测试分类', 'category');
if (!$term) {
    $term = wp_insert_term('测试分类', 'category');
}
$category_id = is_wp_error($term) ? 1 : (int) (is_array($term) ? $term['term_id'] : $term);

$titles = array('测试文章一', '测试文章二', '测试文章三');
$post_ids = array();
foreach ($titles as $index => $title) {
    $existing = get_posts(array(
        'post_type' => 'post',
        'post_status' => 'any',
        'title' => $title,
        'numberposts' => 1,
    ));

    if ($existing) {
        $post_ids[] = (int) $existing[0]->ID;
        continue;
    }

    $post_id = wp_insert_post(array(
        'post_title' => $title,
        'post_content' => '测试内容 alpha 搜索关键词 ' . ($index + 1) . '。',
        'post_status' => 'publish',
        'post_author' => 1,
        'post_category' => array($category_id),
    ));

    if (!is_wp_error($post_id)) {
        $post_ids[] = (int) $post_id;
    }
}

$page = get_page_by_path('about-test', OBJECT, 'page');
if (!$page) {
    wp_insert_post(array(
        'post_title' => '关于测试',
        'post_name' => 'about-test',
        'post_content' => '测试页面内容。',
        'post_status' => 'publish',
        'post_type' => 'page',
        'post_author' => 1,
    ));
}

if (!empty($post_ids)) {
    $comments = get_comments(array(
        'post_id' => $post_ids[0],
        'number' => 1,
        'count' => true,
    ));

    if (!$comments) {
        wp_insert_comment(array(
            'comment_post_ID' => $post_ids[0],
            'comment_author' => '测试访客',
            'comment_author_email' => 'visitor@example.com',
            'comment_content' => '这是一条测试评论。',
            'comment_approved' => 1,
        ));
    }
}

$text_widgets = get_option('widget_text', array());
if (!is_array($text_widgets)) {
    $text_widgets = array();
}
if (!isset($text_widgets[2])) {
    $text_widgets[2] = array(
        'title' => '侧栏测试',
        'text' => '侧栏测试内容',
        'filter' => true,
        'visual' => true,
    );
}
$text_widgets['_multiwidget'] = 1;
update_option('widget_text', $text_widgets);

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

update_option('git_seed_version', '1');
