<?php

function git_perf_assert($condition, $message) {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function git_perf_output($callback) {
    ob_start();
    try {
        $callback();
    } finally {
        $output = ob_get_clean();
    }
    return $output;
}

function git_perf_http_log_clear() {
    @file_put_contents('/var/www/mail/wordpress-http-log.jsonl', '');
}

function git_perf_http_log_lines() {
    $file = '/var/www/mail/wordpress-http-log.jsonl';
    if (!is_readable($file)) {
        return array();
    }
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    return is_array($lines) ? $lines : array();
}

function git_perf_stubs($stubs, $active = true) {
    $payload = array('active' => (bool) $active, 'stubs' => $stubs);
    file_put_contents('/var/www/mail/wordpress-http-stubs.json', wp_json_encode($payload));
}

function git_perf_clear_job($job, $object_id, $args = array()) {
    $event_key = git_async_event_key($job, $object_id);
    delete_option(git_async_option_name('git_async_lock_', $event_key));
    delete_option(git_async_option_name('git_async_state_', $event_key));
    wp_unschedule_hook('git_async_dispatch');
}

function git_perf_scheduled_events($job, $object_id, $args = array()) {
    $result = array();
    $cron = _get_cron_array();
    if (!is_array($cron)) {
        return $result;
    }
    foreach ($cron as $timestamp => $hooks) {
        if (!isset($hooks['git_async_dispatch'])) {
            continue;
        }
        foreach ($hooks['git_async_dispatch'] as $event) {
            if (isset($event['args'][0], $event['args'][1])
                && $event['args'][0] === $job
                && (string) $event['args'][1] === (string) $object_id) {
                $result[] = array('timestamp' => $timestamp, 'args' => $event['args']);
            }
        }
    }
    return $result;
}

$failure = null;
$original_options = get_option('git_options_setup', array());
$original_shared_stubs = is_readable('/var/www/mail/wordpress-http-stubs.json')
    ? file_get_contents('/var/www/mail/wordpress-http-stubs.json')
    : null;
$original_fallback_stubs = is_readable('/tmp/wordpress-http-stubs.json')
    ? file_get_contents('/tmp/wordpress-http-stubs.json')
    : null;
$original_user_id = get_current_user_id();
$original_post = isset($GLOBALS['post']) ? $GLOBALS['post'] : null;
$original_wp_list_table = isset($GLOBALS['wp_list_table']) ? $GLOBALS['wp_list_table'] : null;
$temp_post_ids = array();
$temp_comment_ids = array();
$temp_term_ids = array();
$temp_option_names = array();

try {
    // Stub reader honors shared active file and the legacy fallback path.
    git_perf_stubs(array(
        array('url_contains' => 'pr5-shared.invalid', 'status' => 200, 'body' => 'shared-stub'),
    ), true);
    $shared_response = apply_filters('pre_http_request', false, array('method' => 'GET', 'timeout' => 5), 'http://pr5-shared.invalid/test');
    git_perf_assert(is_array($shared_response) && $shared_response['body'] === 'shared-stub', 'shared active stub file intercepted request');
    git_perf_stubs(array(), false);
    $inactive_response = apply_filters('pre_http_request', false, array('method' => 'GET', 'timeout' => 5), 'http://pr5-shared.invalid/test');
    git_perf_assert($inactive_response === false, 'inactive shared stub file is ignored');

    @unlink('/tmp/wordpress-http-stubs.json');
    file_put_contents('/tmp/wordpress-http-stubs.json', wp_json_encode(array(
        array('url_contains' => 'pr5-fallback.invalid', 'status' => 200, 'body' => 'fallback-stub'),
    )));
    $fallback_response = apply_filters('pre_http_request', false, array('method' => 'GET', 'timeout' => 5), 'http://pr5-fallback.invalid/test');
    git_perf_assert(is_array($fallback_response) && $fallback_response['body'] === 'fallback-stub', 'legacy fallback stub path still works');
    @unlink('/tmp/wordpress-http-stubs.json');

    // Async event scheduling, atomic dedupe, success, and retry metadata.
    $temp_post_ids[] = wp_insert_post(array(
        'post_title' => 'PR5 unit async post',
        'post_content' => 'PR5 async content',
        'post_status' => 'publish',
        'post_author' => 1,
    ));
    $async_pid = end($temp_post_ids);
    git_perf_assert($async_pid > 0, 'temp async post created');
    git_perf_clear_job('weibo_sync', $async_pid, array());
    delete_post_meta($async_pid, 'git_weibo_sync');
    $scheduled_once = git_async_schedule('weibo_sync', $async_pid, array());
    $scheduled_twice = git_async_schedule('weibo_sync', $async_pid, array());
    git_perf_assert($scheduled_once === true && $scheduled_twice === false, 'async job schedules once and dedupes atomically');
    $state = git_async_get_state('weibo_sync', $async_pid);
    git_perf_assert(is_array($state) && $state['attempts'] === 0 && isset($state['event_key']), 'async state metadata recorded');
    git_perf_stubs(array(
        array('url_contains' => 'api.weibo.com', 'status' => 200, 'body' => '{}'),
    ), true);
    wp_clear_scheduled_hook('git_async_dispatch', array('weibo_sync', $async_pid, array()));
    git_perf_http_log_clear();
    git_async_dispatch('weibo_sync', $async_pid, array());
    git_perf_assert(get_post_meta($async_pid, 'git_weibo_sync', true) == 1, 'weibo async job completed and marked meta');
    git_perf_assert(git_async_get_state('weibo_sync', $async_pid) === null, 'async state cleared after success');
    git_perf_assert(count(git_perf_scheduled_events('weibo_sync', $async_pid, array())) === 0, 'async event cleared after success');
    $log = git_perf_http_log_lines();
    git_perf_assert(!empty($log) && strpos(end($log), 'api.weibo.com') !== false, 'weibo handler used WordPress HTTP API stub path');

    // Failed job records retry metadata and schedules a retry.
    $retry_pid = $temp_post_ids[0];
    wp_update_post(array('ID' => $retry_pid, 'post_status' => 'publish'));
    git_perf_clear_job('baidu_submit', $retry_pid, array());
    delete_post_meta($retry_pid, 'git_baidu_submit');
    git_perf_stubs(array(
        array('url_contains' => 'example.test/baidu-submit', 'status' => 500, 'body' => 'fail'),
    ), true);
    git_perf_assert(git_async_schedule('baidu_submit', $retry_pid, array()) === true, 'retry job scheduled');
    wp_clear_scheduled_hook('git_async_dispatch', array('baidu_submit', $retry_pid, array()));
    git_async_dispatch('baidu_submit', $retry_pid, array());
    $retry_state = git_async_get_state('baidu_submit', $retry_pid);
    git_perf_assert(is_array($retry_state) && $retry_state['attempts'] === 1 && $retry_state['last_error'] !== '' && $retry_state['next_retry'] > time(), 'failed async job records retry metadata');
    git_perf_assert(count(git_perf_scheduled_events('baidu_submit', $retry_pid, array())) === 1, 'failed async job schedules one retry event');
    for ($attempt = 2; $attempt <= 4; $attempt++) {
        wp_clear_scheduled_hook('git_async_dispatch', array('baidu_submit', $retry_pid, array()));
        git_async_dispatch('baidu_submit', $retry_pid, array());
    }
    $final_state = git_async_get_state('baidu_submit', $retry_pid);
    git_perf_assert(is_array($final_state) && $final_state['attempts'] === 4 && $final_state['status'] === 'failed', 'failed async job marks final failure after three retries');
    git_perf_assert(count(git_perf_scheduled_events('baidu_submit', $retry_pid, array())) === 0, 'failed async job does not schedule after final retry');
    global $wpdb;
    $final_lock_name = git_async_option_name('git_async_lock_', git_async_event_key('baidu_submit', $retry_pid));
    $final_lock_row = $wpdb->get_var($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name = %s", $final_lock_name));
    git_perf_assert($final_lock_row === null, 'final failure releases async lock');
    git_perf_clear_job('baidu_submit', $retry_pid, array());
    delete_post_meta($retry_pid, 'git_baidu_submit');

    // Stale lock is reclaimed when no event exists.
    $stale_url = 'http://example.test/external-link-stale';
    $stale_oid = substr(hash('sha256', $stale_url), 0, 32);
    $stale_key = git_async_event_key('external_link', $stale_oid);
    $stale_lock_name = git_async_option_name('git_async_lock_', $stale_key);
    wp_unschedule_hook('git_async_dispatch');
    delete_option(git_async_option_name('git_async_state_', $stale_key));
    $wpdb->query($wpdb->prepare(
        "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
        $stale_lock_name,
        maybe_serialize(array('event_key' => $stale_key, 'created' => time() - 16 * MINUTE_IN_SECONDS))
    ));
    $stale_scheduled = git_async_schedule('external_link', $stale_oid, array('url' => $stale_url));
    git_perf_assert($stale_scheduled === true, 'stale async lock is reclaimed');
    $stale_state = git_async_get_state('external_link', $stale_oid);
    $stale_created = is_array($stale_state) && isset($stale_state['created']) ? (int) $stale_state['created'] : 0;
    git_perf_assert($stale_created >= time() - 5, 'stale lock replacement records fresh timestamp');
    git_perf_clear_job('external_link', $stale_oid, array('url' => $stale_url));
    delete_transient(git_external_link_transient_key($stale_url));

    // Author count cache keys differ by email and SQL is prepared.
    wp_cache_flush();
    delete_transient('author_count_' . md5('pr5_alpha@example.com'));
    delete_transient('author_count_' . md5('pr5_beta@example.com'));
    $alpha_label = git_perf_output(function () { get_author_class('pr5_alpha@example.com', 0); });
    $beta_label = git_perf_output(function () { get_author_class('pr5_beta@example.com', 0); });
    git_perf_assert(strpos($alpha_label, 'vip2') !== false, 'alpha VIP count uses prepared query and threshold');
    git_perf_assert(strpos($beta_label, 'vip1') !== false, 'beta VIP count uses separate cache key');
    git_perf_assert(get_transient('author_count_' . md5('pr5_alpha@example.com')) !== false, 'alpha author count transient key created');
    git_perf_assert(get_transient('author_count_' . md5('pr5_beta@example.com')) !== false, 'beta author count transient key created');
    $injection_label = git_perf_output(function () { get_author_class("x' OR 1=1 --", 0); });
    git_perf_assert(strpos($injection_label, 'vip') === false, 'author count SQL injection input returns no VIP label');

    // Widget cache version changes on post and comment mutations.
    $version_before = (int) git_widget_cache_version();
    $widget_post_id = wp_insert_post(array(
        'post_title' => 'PR5 widget version post',
        'post_content' => 'widget version',
        'post_status' => 'publish',
        'post_author' => 1,
    ));
    $temp_post_ids[] = $widget_post_id;
    $version_after_post = (int) git_widget_cache_version();
    git_perf_assert($version_after_post > $version_before, 'widget cache version bumps on save_post');
    $comment_id = wp_insert_comment(array(
        'comment_post_ID' => $widget_post_id,
        'comment_author' => 'PR5 Widget',
        'comment_author_email' => 'pr5_widget@example.com',
        'comment_content' => 'PR5 widget comment',
        'comment_approved' => 0,
    ));
    $temp_comment_ids[] = $comment_id;
    do_action('comment_post', $comment_id, 0);
    $version_after_comment = (int) git_widget_cache_version();
    git_perf_assert($version_after_comment > $version_after_post, 'widget cache version bumps on comment_post');
    wp_set_comment_status($comment_id, 'approve');
    $version_after_status = (int) git_widget_cache_version();
    git_perf_assert($version_after_status > $version_after_comment, 'widget cache version bumps on comment status change');
    $widget_cache = new GIT_Widget_cache();
    $widget_args = array('widget_id' => 'pr5-widget');
    $key_a = $widget_cache->get_widget_key(array('title' => 'A'), $widget_args);
    git_bump_widget_cache_version();
    $key_b = $widget_cache->get_widget_key(array('title' => 'A'), $widget_args);
    git_perf_assert($key_a !== $key_b, 'widget cache key changes with cache version');

    // Batch admin user points and comment counts match per-user queries.
    $batch_users = get_users(array(
        'search' => 'pr5_user_0*',
        'search_columns' => array('user_login'),
        'orderby' => 'login',
        'order' => 'ASC',
        'number' => 5,
    ));
    git_perf_assert(count($batch_users) === 5, 'batch user fixtures available');
    $GLOBALS['wp_list_table'] = (object) array('items' => $batch_users);
    list($point_map, $comment_map) = git_admin_users_stats_data(true);
    foreach ($batch_users as $batch_user) {
        $uid = (int) $batch_user->ID;
        $expected_points = (int) Points::get_user_total_points($uid, POINTS_STATUS_ACCEPTED);
        $expected_comments = (int) get_comments(array('status' => '1', 'user_id' => $uid, 'count' => true));
        git_perf_assert(isset($point_map[$uid]) && $point_map[$uid] === $expected_points, 'batch points match per-user query for user ' . $uid);
        git_perf_assert(isset($comment_map[$uid]) && $comment_map[$uid] === $expected_comments, 'batch comments match per-user query for user ' . $uid);
        git_perf_assert(output_my_users_columns('', 'points', $uid) === $expected_points, 'points column uses batch map for user ' . $uid);
        git_perf_assert(git_show_users_comments('', 'comments', $uid) === $expected_comments, 'comments column uses batch map for user ' . $uid);
    }
    $GLOBALS['wp_list_table'] = $original_wp_list_table;

    // External shortcode caches metadata, renders fallback, schedules one fetch, and uses no sync HTTP.
    $external_url = 'http://example.test/external-link-unit';
    $external_oid = substr(hash('sha256', $external_url), 0, 32);
    $external_key = git_external_link_transient_key($external_url);
    delete_transient($external_key);
    git_perf_clear_job('external_link', $external_oid, array('url' => $external_url));
    $fallback_meta = git_external_link_meta($external_url);
    $fallback_meta2 = git_external_link_meta($external_url);
    git_perf_assert($fallback_meta['title'] === $fallback_meta2['title'], 'external shortcode fallback metadata stable');
    git_perf_assert(count(git_perf_scheduled_events('external_link', $external_oid, array('url' => $external_url))) === 1, 'external shortcode schedules one fetch');
    git_perf_stubs(array(
        array('url_contains' => 'example.test/external-link-unit', 'status' => 200, 'body' => '<html><head><title>PR5 Unit External</title><meta name="description" content="Unit desc"></head></html>'),
    ), true);
    git_perf_http_log_clear();
    git_async_dispatch('external_link', $external_oid, array('url' => $external_url));
    $cached_meta = git_external_link_meta($external_url);
    git_perf_assert($cached_meta['title'] === 'PR5 Unit External' && $cached_meta['description'] === 'Unit desc', 'external link async fetch stores metadata');
    $log_count_before = count(git_perf_http_log_lines());
    $shortcode_output = git_external_posts(array(), $external_url);
    $log_count_after = count(git_perf_http_log_lines());
    git_perf_assert(strpos($shortcode_output, 'PR5 Unit External') !== false && strpos($shortcode_output, 'Unit desc') !== false, 'external shortcode renders cached metadata');
    git_perf_assert($log_count_before === $log_count_after, 'external shortcode render performs no HTTP');
    delete_transient($external_key);
    git_perf_clear_job('external_link', $external_oid, array('url' => $external_url));

    // External metadata parser handles attribute order, entities, single quotes, charset, and empty input.
    $parsed_meta = git_parse_external_link_meta("<html><head><meta content='Desc &amp; more' name='description'><title>Title &amp; X</title></head></html>");
    git_perf_assert($parsed_meta['title'] === 'Title & X' && $parsed_meta['description'] === 'Desc & more', 'external parser handles reversed meta attributes and entities');
    $parsed_single = git_parse_external_link_meta("<title>Single &quot;Quote&quot;</title><meta name='description' content='Single desc'>");
    git_perf_assert($parsed_single['title'] === 'Single "Quote"' && $parsed_single['description'] === 'Single desc', 'external parser handles single quotes');
    $parsed_empty = git_parse_external_link_meta('');
    git_perf_assert(strpos($parsed_empty['title'], '我是标题') === 0 && $parsed_empty['description'] === '', 'external parser returns neutral fallback for empty input');
    if (function_exists('mb_convert_encoding')) {
        $gbk_html = mb_convert_encoding('<html><head><meta charset="gbk"><title>中文标题</title><meta name="description" content="中文描述"></head></html>', 'GBK', 'UTF-8');
        $parsed_gbk = git_parse_external_link_meta($gbk_html, 'gbk');
        git_perf_assert($parsed_gbk['title'] === '中文标题' && $parsed_gbk['description'] === '中文描述', 'external parser converts declared charset to UTF-8');
    }

    // Bing background cache miss schedules one event, invalid response preserves cache, valid response updates cache.
    $GLOBALS['git_async_cleanup_bing'] = true;
    git_perf_clear_job('bing_bg', 'bing', array());
    delete_transient('Bing_img');
    git_perf_output(function () { custom_login_head(); });
    $bing_events = git_perf_scheduled_events('bing_bg', 'bing', array());
    git_perf_assert(count($bing_events) === 1, 'Bing cache miss schedules one background event');
    git_perf_output(function () { custom_login_head(); });
    git_perf_assert(count(git_perf_scheduled_events('bing_bg', 'bing', array())) === 1, 'Bing repeated cache miss does not duplicate event');
    git_perf_stubs(array(
        array('url_contains' => 'cn.bing.com/HPImageArchive', 'status' => 200, 'body' => '{"bad":true}'),
    ), true);
    git_async_dispatch('bing_bg', 'bing', array());
    git_perf_assert(get_transient('Bing_img') === false, 'invalid Bing response leaves cache empty');
    set_transient('Bing_img', 'http://cached.example/bg.jpg', 3600);
    $bing_output = git_perf_output(function () { custom_login_head(); });
    git_perf_assert(strpos($bing_output, 'http://cached.example/bg.jpg') !== false, 'Bing cache hit renders cached background');
    git_perf_clear_job('bing_bg', 'bing', array());
    git_perf_stubs(array(
        array('url_contains' => 'cn.bing.com/HPImageArchive', 'status' => 200, 'body' => '{"images":[{"url":"/th?id=pr5-valid"}]}'),
    ), true);
    git_perf_assert(git_async_schedule('bing_bg', 'bing', array()) === true, 'Bing valid job rescheduled');
    git_async_dispatch('bing_bg', 'bing', array());
    git_perf_assert(get_transient('Bing_img') === 'https://cn.bing.com/th?id=pr5-valid', 'valid Bing response updates cache');
    delete_transient('Bing_img');
    git_perf_clear_job('bing_bg', 'bing', array());

    // Forced update check schedules async, records last check time, and hits stub.
    wp_set_current_user(1);
    git_perf_clear_job('theme_update_check', 'update', array());
    delete_option('git_theme_update_last_check');
    update_option('git_force_theme_update_check', '1', false);
    git_maybe_force_theme_update_check();
    git_perf_assert(get_option('git_force_theme_update_check', '') === '', 'forced update option consumed');
    git_perf_assert(count(git_perf_scheduled_events('theme_update_check', 'update', array())) === 1, 'forced update check schedules one event');
    git_perf_stubs(array(
        array(
            'url_contains' => 'api.github.com/repos/mychangee/Git-alpha-plus/releases/latest',
            'status' => 200,
            'body_json' => array(
                'tag_name' => 'v99.0.0',
                'html_url' => 'http://example.test/release',
                'assets' => array(array('name' => 'Git-alpha-99.0.0.zip', 'browser_download_url' => 'http://example.test/theme.zip')),
            ),
        ),
    ), true);
    git_perf_http_log_clear();
    git_async_dispatch('theme_update_check', 'update', array());
    $last_check = (int) get_option('git_theme_update_last_check', 0);
    git_perf_assert($last_check > 0, 'forced update check records last check timestamp');
    $update_log = git_perf_http_log_lines();
    $last_update_entry = !empty($update_log) ? json_decode(end($update_log), true) : null;
    git_perf_assert(is_array($last_update_entry) && strpos($last_update_entry['url'], 'api.github.com/repos/mychangee/Git-alpha-plus/releases/latest') !== false, 'forced update check hit metadata stub');
    $update_state = get_option('external_theme_updates-Git-alpha');
    git_perf_assert(is_object($update_state) && !empty($update_state->update) && $update_state->update->version === '99.0.0', 'GitHub release metadata parsed');
    git_perf_assert($update_state->update->download_url === 'http://example.test/theme.zip', 'GitHub release zip asset selected');
    git_perf_assert(has_filter('pre_set_site_transient_update_themes') === false, 'automatic pre_set update transient filter removed');
    git_perf_clear_job('theme_update_check', 'update', array());
    delete_option('git_force_theme_update_check');
    delete_option('external_theme_updates-Git-alpha');

    // Compression loop bound, output initialization, and size guard.
    git_perf_assert(wp_compress_html_main('') === '', 'compress handles empty buffer');
    $small = str_repeat('a', 100);
    git_perf_assert(wp_compress_html_main($small) === $small, 'compress skips buffers below size guard');
    $large = str_repeat("alpha\tbeta\n\n", 500);
    $compressed = wp_compress_html_main($large);
    git_perf_assert(strpos($compressed, '压缩前的大小') !== false, 'compress processes large buffer and appends marker');
    $marker_buffer = str_repeat('x', 4200) . '<!--wp-compress-html--><!--wp-compress-html no compression--><pre>' . str_repeat('y', 200) . '</pre><!--wp-compress-html no compression-->';
    $marker_output = wp_compress_html_main($marker_buffer);
    git_perf_assert(strpos($marker_output, '<pre>') !== false, 'compress preserves no-compression segments');

    // tag_link quotes regex metacharacters.
    wp_cache_flush();
    $tag_term = term_exists('PR5.A+B', 'post_tag');
    if (!$tag_term) {
        $tag_term = wp_insert_term('PR5.A+B', 'post_tag');
    }
    git_perf_assert(!is_wp_error($tag_term), 'regex meta tag fixture created');
    $tag_id = is_array($tag_term) ? (int) $tag_term['term_id'] : (int) $tag_term;
    $temp_term_ids[] = $tag_id;
    $tag_post_id = wp_insert_post(array(
        'post_title' => 'PR5 tag link post',
        'post_content' => 'PR5.A+B and PR5XAAB',
        'post_status' => 'publish',
        'post_author' => 1,
        'tags_input' => array('PR5.A+B'),
    ));
    $temp_post_ids[] = $tag_post_id;
    $GLOBALS['post'] = get_post($tag_post_id);
    setup_postdata($GLOBALS['post']);
    $linked = tag_link('PR5.A+B and PR5XAAB');
    git_perf_assert(strpos($linked, 'PR5.A+B</a>') !== false, 'tag_link links literal meta tag name');
    git_perf_assert(strpos($linked, '<a') !== false && strpos($linked, '>PR5XAAB<') === false, 'tag_link does not overmatch regex metacharacters');
    wp_reset_postdata();

    // Attachment defaults apply once through versioned upgrade.
    delete_option('git_attachment_defaults_version');
    update_option('image_default_align', 'left');
    git_attachment_display_settings();
    git_perf_assert(get_option('git_attachment_defaults_version') === '1', 'attachment upgrade version stored');
    git_perf_assert(get_option('image_default_align') === 'center' && get_option('image_default_link_type') === 'file' && get_option('image_default_size') === 'full', 'attachment defaults applied');
    update_option('image_default_align', 'left');
    git_attachment_display_settings();
    git_perf_assert(get_option('image_default_align') === 'left', 'attachment upgrade does not reapply after version set');
    update_option('image_default_align', 'center');

    // Local avatar, share output, removed curl helper, and vendored assets.
    git_perf_assert(!function_exists('get_Yunluo_Notice'), 'unused get_Yunluo_Notice removed');
    git_perf_assert(!function_exists('curl_post'), 'unused curl_post removed');
    $avatar_a = local_random_avatar('', 'user@example.com');
    $avatar_b = local_random_avatar('', 'user@example.com');
    git_perf_assert($avatar_a === $avatar_b && strpos($avatar_a, '/assets/vendor/avatars/avatar-') !== false && strpos($avatar_a, 'jsdelivr') === false, 'random avatar is local and deterministic');
    $mirror_avatar = get_ssl_avatar('', 'user@example.com', 96);
    git_perf_assert(strpos($mirror_avatar, '/assets/vendor/avatars/avatar-') !== false && strpos($mirror_avatar, 'cdn.v2ex.com') === false, 'avatar mirror fallback is local');
    $share_output = git_perf_output(function () { deel_share(); });
    git_perf_assert(strpos($share_output, 'bdsharebuttonbox') !== false && strpos($share_output, 'bds_count') === false, 'share output no longer shows a third-party count');
    git_perf_assert(is_object(git_theme_update_checker()), 'lightweight theme update checker loads');
    foreach (array(
        'assets/vendor/qrcode/1.4.4/qrcode.min.js',
        'assets/vendor/qrcode/qrious-compat.js',
        'assets/vendor/qrcode/1.4.4/LICENSE',
        'assets/vendor/sweetalert/2.0.0/sweetalert.min.js',
        'assets/vendor/jquery-snowfall/1.7.4/snowfall.min.js',
        'assets/vendor/html5shiv/3.7.3/html5shiv.min.js',
        'assets/vendor/jquery/3.7.1/jquery.min.js',
        'assets/vendor/jquery/3.7.1/LICENSE.txt',
        'assets/vendor/share/share.js',
        'assets/vendor/MANIFEST.md',
    ) as $asset) {
        git_perf_assert(file_exists(get_template_directory() . '/' . $asset), 'vendored asset exists: ' . $asset);
    }
    git_perf_assert(strpos(git_vendor_asset_url('assets/vendor/qrcode/1.4.4/qrcode.min.js'), 'ver=') !== false, 'vendor asset url includes version param');
} catch (Throwable $e) {
    $failure = $e->getMessage();
} finally {
    wp_set_current_user($original_user_id);
    if ($original_post !== null) {
        $GLOBALS['post'] = $original_post;
    }
    if ($original_wp_list_table !== null) {
        $GLOBALS['wp_list_table'] = $original_wp_list_table;
    } else {
        unset($GLOBALS['wp_list_table']);
    }
    wp_unschedule_hook('git_async_dispatch');
    wp_unschedule_hook('git_theme_update_cron');
    global $wpdb;
    if (isset($wpdb) && $wpdb) {
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE 'git_async_lock_%' OR option_name LIKE 'git_async_state_%'");
    }
    delete_option('git_force_theme_update_check');
    delete_option('git_theme_update_last_check');
    delete_option('external_theme_updates-Git-alpha');
    delete_option('git_async_last_cron_run');
    delete_transient('Bing_img');
    delete_transient('author_count_' . md5('pr5_alpha@example.com'));
    delete_transient('author_count_' . md5('pr5_beta@example.com'));
    if (isset($external_key)) {
        delete_transient($external_key);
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
        wp_delete_term($term_id, 'post_tag');
    }
    update_option('git_options_setup', $original_options);
    if (function_exists('git_update_options')) {
        git_update_options();
    }
    if ($original_shared_stubs !== null) {
        file_put_contents('/var/www/mail/wordpress-http-stubs.json', $original_shared_stubs);
    } else {
        @unlink('/var/www/mail/wordpress-http-stubs.json');
    }
    if ($original_fallback_stubs !== null) {
        file_put_contents('/tmp/wordpress-http-stubs.json', $original_fallback_stubs);
    } else {
        @unlink('/tmp/wordpress-http-stubs.json');
    }
    if (file_exists('/var/www/mail/wordpress-http-log.jsonl')) {
        @file_put_contents('/var/www/mail/wordpress-http-log.jsonl', '');
    }
}

if ($failure !== null) {
    fwrite(STDERR, "test-performance failed: {$failure}\n");
    exit(1);
}
echo "test-performance: ok\n";
