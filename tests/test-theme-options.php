<?php

function git_test_assert($condition, $message) {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$sentinel = '__git_missing_option__';
$original = get_option('git_options_setup', $sentinel);
$had_original = ($original !== $sentinel);
$failure = null;

try {
    delete_option('git_options_setup');
    git_update_options();

    git_test_assert(git_get_option('git_gun_b') === 'git_gun_tui', 'default option lookup');
    git_test_assert(git_get_option('git_gun_b', true) === 'git_gun_tui', 'explicit default lookup');
    git_test_assert(git_get_option('git_missing_key_xyz') === '', 'missing key fallback');
    git_test_assert(git_get_option('git_missing_key_xyz', true) === '', 'missing default fallback');

    $radio = array(
        'id' => 'git_test_radio',
        'type' => 'radio',
        'options' => array('a' => 'A', 'b' => 'B'),
        'std' => 'a',
    );
    git_test_assert(git_sanitize_theme_option_value($radio, 'b') === 'b', 'radio valid value');
    git_test_assert(git_sanitize_theme_option_value($radio, 'evil') !== 'evil', 'radio invalid value rejected');

    $checkbox = array('id' => 'git_test_checkbox', 'type' => 'checkbox');
    git_test_assert(git_sanitize_theme_option_value($checkbox, '1') === '1', 'checkbox on');
    git_test_assert(git_sanitize_theme_option_value($checkbox, '') === '0', 'checkbox off');

    $checkboxs = array(
        'id' => 'git_test_checkboxs',
        'type' => 'checkboxs',
        'options' => array('a' => 'A', 'b' => 'B'),
    );
    $checkbox_values = git_sanitize_theme_option_value($checkboxs, array('a', 'evil', 'b'));
    sort($checkbox_values);
    git_test_assert($checkbox_values === array('a', 'b'), 'checkboxs array sanitization');

    $password = array('id' => 'git_test_password', 'type' => 'password');
    git_test_assert(git_sanitize_theme_option_value($password, 'p@ssw0rd!') === 'p@ssw0rd!', 'password preserved');

    $textarea = array('id' => 'git_test_textarea', 'type' => 'textarea');
    $script = '<script>window.test = true;</script>';
    git_test_assert(git_sanitize_theme_option_value($textarea, $script) === $script, 'textarea script preserved');

    $request = array(
        'git_gun_b' => 'git_gun_shuo',
        'injected_key' => 'bad',
    );
    $sanitized = git_sanitize_theme_options_request($request);
    git_test_assert(!array_key_exists('injected_key', $sanitized), 'unknown key removed');
    git_test_assert($sanitized['git_gun_b'] === 'git_gun_shuo', 'known option saved');
    git_test_assert($sanitized['git_ajaxpager_b'] === '0', 'absent checkbox cleared');

    update_option('git_options_setup', $sanitized);
    git_update_options();
    git_test_assert(git_get_option('git_gun_b') === 'git_gun_shuo', 'saved option readable');
    git_test_assert(git_get_option('injected_key') === '', 'forged key not readable');
} catch (Throwable $e) {
    $failure = $e->getMessage();
} finally {
    if ($had_original) {
        update_option('git_options_setup', $original);
    } else {
        delete_option('git_options_setup');
    }
    git_update_options();
}

if ($failure !== null) {
    fwrite(STDERR, "test-theme-options failed: {$failure}\n");
    exit(1);
}

echo "test-theme-options: ok\n";
