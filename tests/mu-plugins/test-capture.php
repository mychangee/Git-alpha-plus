<?php
/**
 * Test-only captures for the local WordPress harness.
 */

add_filter('pre_wp_mail', function ($return, $atts) {
    if (!empty($return)) {
        return $return;
    }

    $to = $atts['to'] ?? '';
    if (is_array($to)) {
        $to = implode(',', $to);
    }

    $entry = wp_json_encode(array(
        'to' => $to,
        'subject' => $atts['subject'] ?? '',
        'message' => $atts['message'] ?? '',
        'headers' => $atts['headers'] ?? array(),
    ));

    @file_put_contents('/var/www/mail/wordpress-mail.log', $entry . "\n", FILE_APPEND | LOCK_EX);
    return true;
}, 10, 2);

add_filter('pre_http_request', function ($pre, $args, $url) {
    $file = getenv('GIT_HTTP_STUBS_FILE') ?: '/tmp/wordpress-http-stubs.json';
    if (!is_readable($file)) {
        return $pre;
    }

    $stubs = json_decode(file_get_contents($file), true);
    if (!is_array($stubs)) {
        return $pre;
    }

    foreach ($stubs as $stub) {
        if (!empty($stub['url_contains']) && strpos($url, $stub['url_contains']) === false) {
            continue;
        }

        if (!empty($stub['delay'])) {
            sleep((int) $stub['delay']);
        }

        $body = $stub['body'] ?? '';
        if (array_key_exists('body_json', $stub)) {
            $body = wp_json_encode($stub['body_json']);
        }

        $code = (int) ($stub['status'] ?? 200);
        return array(
            'headers' => array(),
            'body' => $body,
            'response' => array('code' => $code, 'message' => 'OK'),
            'cookies' => array(),
            'filename' => null,
            'http_response' => null,
        );
    }

    return $pre;
}, 10, 3);
