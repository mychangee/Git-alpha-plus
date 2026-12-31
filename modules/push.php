<?php
/**
 * 支付推送服务消息接收文件
 */
require( '../../../../wp-load.php' );

if (git_get_option('git_pay_way') != 'git_payjs_ok') {
    exit('failed');
}
if (!class_exists('Payjs')) {
    require_once get_template_directory() . '/modules/lib/Payjs.php';
}
$config = array(
    'mchid' => git_get_option('git_payjs_id'),
    'key' => git_get_option('git_payjs_secret'),
);
$payjs = new Payjs($config);
$data = $payjs->notify();
if (!is_array($data) || (int) ($data['return_code'] ?? 0) !== 1) {
    error_log('Payjs callback rejected: invalid return code');
    exit('failed');
}
echo git_pay_process_verified_callback($data);
exit;
