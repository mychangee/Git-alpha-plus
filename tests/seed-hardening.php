<?php
/**
 * Idempotent PR4 hardening fixtures.
 */

update_option('users_can_register', 1);
$options = get_option('git_options_setup', array());
if (!is_array($options)) {
    $options = array();
}
$options['git_user_notification_to_user'] = '1';
$options['git_login_tx'] = '1';
$options['git_admin_captcha'] = '0';
$options['git_regist_ips'] = '0';
$options['git_regist_ips_num'] = '1';
$options['git_register_redirect_ok'] = '0';
$options['git_redirect_choise'] = 'git_redirect_home';
$options['git_register_redirect_url'] = '';
update_option('git_options_setup', $options);
if (function_exists('git_update_options')) {
    git_update_options();
}
if (function_exists('git_registration_ip_reset')) {
    git_registration_ip_reset();
}
if (function_exists('git_captcha_reset')) {
    git_captcha_reset();
}
update_option('git_seed_hardening_version', '1', false);
