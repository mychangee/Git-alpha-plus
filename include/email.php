<?php


//SMTP邮箱设置
if (git_get_option('git_mailsmtp_b')) {
    function googlo_mail_smtp($phpmailer) {
        $phpmailer->From = git_get_option('git_maildizhi_b'); //发件人地址
        $phpmailer->FromName = git_get_option('git_mailnichen_b'); //发件人昵称
        $phpmailer->Host = git_get_option('git_mailsmtp_b'); //SMTP服务器地址
        $phpmailer->Port = git_get_option('git_mailport_b'); //SMTP邮件发送端口
        if (git_get_option('git_smtpssl_b')) {
            $phpmailer->SMTPSecure = 'ssl';
        } else {
            $phpmailer->SMTPSecure = '';
        } //SMTP加密方式(SSL/TLS)没有为空即可
        $phpmailer->Username = git_get_option('git_mailuser_b'); //邮箱帐号
        $phpmailer->Password = git_get_option('git_mailpass_b'); //邮箱密码
        $phpmailer->IsSMTP();
        $phpmailer->SMTPAuth = true; //启用SMTPAuth服务

    }
    add_action('phpmailer_init', 'googlo_mail_smtp');
}

//修改默认发信地址
function deel_res_from_email($email) {
    $wp_from_email = get_option('admin_email');
    return $wp_from_email;
}
function deel_res_from_name($email) {
    $wp_from_name = get_option('blogname');
    return $wp_from_name;
}
add_filter('wp_mail_from', 'deel_res_from_email');
add_filter('wp_mail_from_name', 'deel_res_from_name');

//评论回应邮件通知表结构升级
function git_comment_mail_notify_has_column() {
    global $wpdb;
    $column = $wpdb->get_var($wpdb->prepare("SHOW COLUMNS FROM {$wpdb->comments} LIKE %s", 'comment_mail_notify'));
    return $column === 'comment_mail_notify';
}

function git_comment_mail_notify_upgrade() {
    if (get_option('git_comment_mail_notify_db_version') === '1') {
        return;
    }
    global $wpdb;
    if (!git_comment_mail_notify_has_column()) {
        $wpdb->query("ALTER TABLE {$wpdb->comments} ADD COLUMN comment_mail_notify TINYINT NOT NULL DEFAULT 0");
    }
    if (git_comment_mail_notify_has_column()) {
        update_option('git_comment_mail_notify_db_version', '1', true);
    }
}
add_action('after_setup_theme', 'git_comment_mail_notify_upgrade');

//评论回应邮件通知
function comment_mail_notify($comment_id) {
    $admin_notify = '0'; // admin 要不要收回复通知 ( '1'=要 ; '0'=不要 )
    $admin_email = get_bloginfo('admin_email'); // $admin_email 可改为你指定的 e-mail.
    $comment = get_comment($comment_id);
    if (!$comment) {
        return;
    }
    $comment_author_email = isset($comment->comment_author_email) ? trim((string) $comment->comment_author_email) : '';
    $parent_id = $comment->comment_parent ? (int) $comment->comment_parent : 0;
    $blogname = get_option("blogname");
    global $wpdb;
    if (git_comment_mail_notify_has_column()) {
        $request_notify = isset($_POST['comment_mail_notify']) && is_scalar($_POST['comment_mail_notify']) && (string) $_POST['comment_mail_notify'] !== '';
        if (($comment_author_email != $admin_email && $request_notify) || ($comment_author_email == $admin_email && $admin_notify == '1')) {
            $wpdb->update(
                $wpdb->comments,
                array('comment_mail_notify' => 1),
                array('comment_ID' => (int) $comment_id),
                array('%d'),
                array('%d')
            );
        }
    }
    $parent_comment = $parent_id ? get_comment($parent_id) : null;
    $notify = $parent_comment ? $parent_comment->comment_mail_notify : '0';
    $spam_confirmed = $comment->comment_approved;
    if ($parent_comment && $spam_confirmed != 'spam' && $notify == '1') {
        $site_host = isset($_SERVER['SERVER_NAME']) ? (string) $_SERVER['SERVER_NAME'] : (string) wp_parse_url(home_url(), PHP_URL_HOST);
        $wp_email = 'no-reply@' . preg_replace('#^www\.#', '', strtolower($site_host)); // e-mail 发出点, no-reply 可改为可用的 e-mail.
        $to = trim((string) $parent_comment->comment_author_email);
        if ($to === '' || !is_email($to)) {
            return;
        }
        $subject = 'Hi，您在 [' . $blogname . '] 的留言有人回复啦！';
        $parent_content = isset($parent_comment->comment_content) ? nl2br(esc_html(strip_tags($parent_comment->comment_content))) : '';
        $reply_content = isset($comment->comment_content) ? nl2br(esc_html(strip_tags($comment->comment_content))) : '';
        $parent_author = isset($parent_comment->comment_author) ? trim((string) $parent_comment->comment_author) : '';
        $reply_author = isset($comment->comment_author) ? trim((string) $comment->comment_author) : '';
        $post_title = get_the_title($comment->comment_post_ID);
        $post_link = get_the_permalink($comment->comment_post_ID);
        $comment_link = get_comment_link($parent_id);
        $message = '<div style="color:#555;font:12px/1.5 微软雅黑,Tahoma,Helvetica,Arial,sans-serif;width:650px;margin:50px auto;border-top: none;box-shadow:0 0px 3px #aaaaaa;" ><table border="0" cellspacing="0" cellpadding="0"><tbody><tr valign="top" height="2"><td valign="top"><div style="background-color:white;border-top:2px solid #12ADDB;line-padding:0 15px 12px;width:650px;color:#555555;font-family:微软雅黑, Arial;;font-size:12px;"><h2 style="border-bottom:1px solid #DDD;font-size:14px;font-weight:normal;padding:8px 0 10px 8px;"><span style="color: #12ADDB;font-weight: bold;">&gt; </span>您在 <a style="text-decoration:none; color:#58B5F5;font-weight:600;" target="_blank" href="' . esc_url(home_url()) . '">' . esc_html($blogname) . '</a> 网站上的留言有回复啦！</h2><div style="padding:0 12px 0 12px;margin-top:18px"><p>您好, ' . esc_html($parent_author) . '! 您发表在文章 <a style="text-decoration:none;" target="_blank" href="' . esc_url($post_link) . '">《' . esc_html($post_title) . '》</a> 的评论:</p><p style="background-color: #EEE;border: 1px solid #DDD;padding: 20px;margin: 15px 0;">' . $parent_content . '</p><p>' . esc_html($reply_author) . ' 给您的回复如下:</p><p style="background-color: #EEE;border: 1px solid #DDD;padding: 20px;margin: 15px 0;">' . $reply_content . '</p><p>您可以点击 <a style="text-decoration:none; color:#5692BC" target="_blank" href="' . esc_url($comment_link) . '">这里查看回复的完整內容</a>，也欢迎再次光临 <a style="text-decoration:none; color:#5692BC" target="_blank" href="' . esc_url(home_url()) . '">' . esc_html($blogname) . '</a>。祝您天天开心，欢迎下次访问 <a style="text-decoration:none; color:#5692BC" target="_blank" href="' . esc_url(home_url()) . '">' . esc_html($blogname) . '</a>！谢谢。</p><p style="float:right;">(此邮件由系统自动发出, 请勿回复)</p></div></div></td></tr></tbody></table><div style="color:#fff;background-color: #12ADDB;text-align : center;height:35px;padding-top:15px">Copyright © 2013-2018 ' . esc_html($blogname) . '</div></div>';
        $from = "From: \"" . get_option('blogname') . "\" <$wp_email>";
        $headers = "$from\nContent-Type: text/html; charset=" . get_option('blog_charset') . "\n";
        wp_mail($to, $subject, $message, $headers);
    }
}
add_action('comment_post', 'comment_mail_notify');

//站长评论邮件添加评论链接
function git_notify_postauthor($notify_message,$comment_ID) {
    $notify = $notify_message;
    $notify.= '快速回复此评论: ' . admin_url("edit-comments.php").'#comment-'.$comment_ID;
    return $notify;
}
add_filter('comment_notification_text', 'git_notify_postauthor', 10, 2);
function git_email_empty_notification($email, $user = null, $blogname = '') {
    return array('to' => '', 'subject' => '', 'message' => '', 'headers' => '');
}
function git_skip_empty_recipient_mail($return, $atts) {
    if (is_array($atts) && empty($atts['to'])) {
        return true;
    }
    return $return;
}
add_filter('pre_wp_mail', 'git_skip_empty_recipient_mail', 5, 2);
add_filter('wp_password_change_notification_email', 'git_email_empty_notification', 10, 3); //关闭密码修改站长邮件
add_filter('send_password_change_email', '__return_false'); //关闭密码修改用户邮件
add_filter('send_email_change_email', '__return_false'); //关闭邮箱修改用户邮件
if (git_get_option('git_user_notification_to_admin')) {
    add_filter('wp_new_user_notification_email_admin', 'git_email_empty_notification', 10, 3);
} //关闭新用户注册站长邮件
//欢迎新用户邮件
if (git_get_option('git_user_notification_to_user')) {
    function git_register_mail($user_id) {
        $user = get_user_by('id', $user_id);
        if (!$user || !is_email($user->user_email)) {
            return;
        }
        $blogname = get_option('blogname');
        $message = '<div class="emailcontent" style="width:100%;max-width:720px;text-align:left;margin:0 auto;padding-top:80px;padding-bottom:20px"><div class="emailtitle"><h1 style="color:#fff;background:#51a0e3;line-height:70px;font-size:24px;font-weight:400;padding-left:40px;margin:0">注册成功通知</h1><div class="emailtext" style="background:#fff;padding:20px 32px 20px"><div style="padding:0;font-weight:700;color:#6e6e6e;font-size:16px">尊敬的' . esc_html($user->user_login) . ',您好！</div><p style="color:#6e6e6e;font-size:13px;line-height:24px">欢迎您注册[' . esc_html($blogname) . ']，下面是您的账号信息，请妥善保管！</p><table cellpadding="0" cellspacing="0" border="0" style="width:100%;border-top:1px solid #eee;border-left:1px solid #eee;color:#6e6e6e;font-size:16px;font-weight:normal"><thead><tr><th colspan="2" style="padding:10px 0;border-right:1px solid #eee;border-bottom:1px solid #eee;text-align:center;background:#f8f8f8">您的详细注册信息</th></tr></thead><tbody><tr><td style="padding:10px 0;border-right:1px solid #eee;border-bottom:1px solid #eee;text-align:center;width:100px">登录邮箱</td><td style="padding:10px 20px 10px 30px;border-right:1px solid #eee;border-bottom:1px solid #eee;line-height:30px">' . esc_html($user->user_email) . '</td></tr><tr><td style="padding:10px 0;border-right:1px solid #eee;border-bottom:1px solid #eee;text-align:center">登录密码</td><td style="padding:10px 20px 10px 30px;border-right:1px solid #eee;border-bottom:1px solid #eee;line-height:30px">请使用您注册时设置的密码登录</td></tr></tbody></table><p style="color:#6e6e6e;font-size:13px;line-height:24px">如果您的账号有异常，请您在第一时间和我们取得联系哦，联系邮箱：' . esc_html(get_bloginfo('admin_email')) . '</p></div><div class="emailad" style="margin-top:4px"><a href="' . esc_url(home_url()) . '"><img src="http://reg.163.com/images/secmail/adv.png" alt="" style="margin:auto;width:100%;max-width:700px;height:auto"></a></div></div></div>';
        $headers = "Content-Type:text/html;charset=UTF-8\n";
        wp_mail($user->user_email, '[' . $blogname . ']欢迎注册' . $blogname, $message, $headers);
    }
    add_action('user_register', 'git_register_mail');
    add_filter('wp_new_user_notification_email', 'git_email_empty_notification', 10, 3); //关闭新用户注册用户邮件
}

//登录失败提醒
if (git_get_option('git_login_tx')) {
    function git_login_failed_notify() {
        $admin_email = get_bloginfo('admin_email');
        $to = $admin_email;
        $subject = '您的网站登录错误警告';
        $login = isset($_POST['log']) && is_string($_POST['log']) ? sanitize_user(wp_unslash($_POST['log'])) : '';
        $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
        $site_host = isset($_SERVER['SERVER_NAME']) ? (string) $_SERVER['SERVER_NAME'] : (string) wp_parse_url(home_url(), PHP_URL_HOST);
        $message = '<p>您好！您的网站(' . esc_html(get_option("blogname")) . ')有登录错误！</p>' . '<p>请确定是您自己的登录失误，以防别人攻击！登录信息如下：</p>' . '<p>登录名：' . esc_html($login) . '</p>' . '<p>登录时间：' . esc_html(wp_date('Y-m-d H:i:s')) . '</p>' . '<p>登录IP：' . esc_html($ip) . '</p>' . '<p style="float:right">————本邮件由系统发送，无需回复</p>';
        $wp_email = 'no-reply@' . preg_replace('#^www\.#', '', strtolower($site_host));
        $from = "From: \"" . get_option('blogname') . "\" <$wp_email>";
        $headers = "$from\nContent-Type: text/html; charset=" . get_option('blog_charset') . "\n";
        wp_mail($to, $subject, $message, $headers);
    }
    add_action('wp_login_failed', 'git_login_failed_notify');
}