<?php
/*
  template name: 微信登陆
  description: template for Git theme
*/
$user_id = get_current_user_id();
$weauth_page_id = (int) git_page_id('weauth');
$weauth_page_url = $weauth_page_id ? get_permalink($weauth_page_id) : home_url('/');
$bind_result = isset($_GET['bind_email_result']) ? sanitize_key(wp_unslash($_GET['bind_email_result'])) : '';
if (isset($_GET['weauth_bind_email']) && $_GET['weauth_bind_email'] === 'confirm') {
    $confirm_user = isset($_GET['uid']) ? absint($_GET['uid']) : 0;
    $confirm_token = isset($_GET['token']) ? sanitize_text_field(wp_unslash($_GET['token'])) : '';
    $result = git_weauth_confirm_email_link($confirm_user, $confirm_token);
    wp_safe_redirect(add_query_arg('bind_email_result', $result, $weauth_page_url));
    exit;
}
$weauth_code = '';
$weauth_error = '';
$weauth_qr = (string) git_get_option('git_mp_qr');
$weauth_name = (string) git_get_option('git_mp_name');
if (!$user_id) {
    if (git_weauth_session_rate_limited()) {
        $weauth_error = '请求过于频繁，请稍后再试。';
    } else {
        $session = git_weauth_issue_login_session();
        if (!empty($session['code'])) {
            $weauth_code = $session['code'];
        } else {
            $weauth_error = '无法创建登录会话，请稍后再试。';
        }
    }
}
get_header();
$weauth_nonce = wp_create_nonce('git_weauth_nonce');
$weauth_ajax = admin_url('admin-ajax.php');
$bind_messages = array(
    'verified' => '邮箱验证成功。',
    'expired' => '验证链接已过期，请重新发送验证邮件。',
    'invalid' => '验证链接无效。',
    'email_taken' => '该邮箱已被其他账号使用。',
    'error' => '邮箱验证失败，请稍后重试。',
);
?>
<div class="pagewrapper clearfix">
      <header class="pageheader clearfix">
      <h1 class="pull-left">
        <a href="<?php the_permalink() ?>"><?php the_title(); ?></a>
      </h1>
      <div class="pull-right"><!-- 百度分享 -->
  <?php deel_share() ?>
      </div>
    </header>
    <style type="text/css">.swal-button{line-height: normal;}.swal-footer{text-align:center;}</style>
    <?php while (have_posts()) : the_post(); ?>
      <div class="article-content" style="min-height:600px">
        <?php the_content(); ?>
        <?php if ($bind_result !== '' && isset($bind_messages[$bind_result])) : ?>
          <p class="alert <?php echo $bind_result === 'verified' ? 'alert-success' : 'alert-error'; ?>"><?php echo esc_html($bind_messages[$bind_result]); ?></p>
        <?php endif; ?>
        <?php if (!$user_id) : ?>
          <div id="weauth_login" class="pull-center">
            <div id="sc_notice" class="pull-center">请使用微信扫描下方公众号二维码，并将页面上的验证码发送给公众号</div>
            <?php if ($weauth_qr !== '') : ?>
              <p class="pull-center"><img id="weqauth_img" src="<?php echo strpos($weauth_qr, 'data:image/') === 0 ? esc_attr($weauth_qr) : esc_url($weauth_qr); ?>" alt="<?php echo esc_attr($weauth_name !== '' ? $weauth_name : '微信公众号'); ?>" style="max-width:260px;width:260px;height:auto;border:1px solid #ddd;padding:8px;background:#fff;"></p>
            <?php else : ?>
              <p class="alert alert-error">尚未配置公众号二维码，请联系管理员。</p>
            <?php endif; ?>
            <?php if ($weauth_code !== '') : ?>
              <div id="weauth_code" style="font-size:32px;letter-spacing:8px;font-weight:700;font-family:monospace;margin:12px 0;"><?php echo esc_html(substr($weauth_code, 0, 4) . ' ' . substr($weauth_code, 4)); ?></div>
              <p id="weauth_status" class="pull-center">等待微信验证...</p>
              <p class="pull-center"><a href="javascript:void(0);" onclick="window.location.reload();">刷新验证码</a></p>
            <?php else : ?>
              <p class="alert alert-error"><?php echo esc_html($weauth_error); ?></p>
            <?php endif; ?>
          </div>
        <?php else : ?>
          <div id="weauth_bind" class="pull-center">
            <?php if ((int) get_user_meta($user_id, 'git_email_verified', true) === 1) : ?>
              <?php $weauth_user = get_user_by('id', $user_id); ?>
              <p class="alert alert-success">邮箱已验证：<?php echo esc_html($weauth_user ? $weauth_user->user_email : ''); ?></p>
            <?php else : ?>
              <div id="weauth_bind_form">
                <p>绑定邮箱后可使用邮箱登录，也便于找回账号。</p>
                <p><input type="email" id="weauth_bind_email" class="ui-input" placeholder="请输入邮箱地址" style="max-width:280px;"></p>
                <p>
                  <button type="button" id="weauth_bind_send" class="ui-button ui-button-success" onclick="weauth_bind_request();">发送验证邮件</button>
                  <button type="button" id="weauth_bind_later" class="ui-button" onclick="document.getElementById('weauth_bind_form').style.display='none';">以后再说</button>
                </p>
                <p id="weauth_bind_status"></p>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php comments_template('', true); endwhile; ?>
<script type="text/javascript">
var weauthAjaxUrl = <?php echo wp_json_encode($weauth_ajax); ?>;
var weauthNonce = <?php echo wp_json_encode($weauth_nonce); ?>;
function weauthPost(action, data) {
    var params = new URLSearchParams();
    params.set('action', action);
    params.set('nonce', weauthNonce);
    if (data) {
        Object.keys(data).forEach(function (key) { params.set(key, data[key]); });
    }
    return fetch(weauthAjaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: params.toString()
    }).then(function (response) { return response.text(); });
}
function weauth_bind_request() {
    var emailInput = document.getElementById('weauth_bind_email');
    var statusEl = document.getElementById('weauth_bind_status');
    if (!emailInput || !statusEl) return;
    var email = emailInput.value.trim();
    statusEl.textContent = '发送中...';
    weauthPost('weauth_bind_email_request', {email: email}).then(function (text) {
        var json = null;
        try { json = JSON.parse(text); } catch (err) { json = null; }
        if (json && json.success) {
            statusEl.textContent = (json.data && json.data.message) ? json.data.message : '验证邮件已发送，请查收。';
        } else {
            statusEl.textContent = (json && json.data && json.data.message) ? json.data.message : '发送失败，请稍后重试。';
        }
    }).catch(function () {
        statusEl.textContent = '请求失败，请稍后重试。';
    });
}
<?php if (!$user_id && $weauth_code !== '') : ?>
(function () {
    var timer = null, count = 0, max = 150, done = false;
    function poll() {
        if (done) return;
        weauthPost('weauth_check').then(function (text) {
            if (text.trim() === '1') {
                done = true;
                var statusEl = document.getElementById('weauth_status');
                if (statusEl) statusEl.textContent = '微信验证成功，正在登录...';
                return weauthPost('weauth_oauth_login').then(function (result) {
                    if (result.trim() === '1') {
                        window.location.reload();
                    } else if (statusEl) {
                        statusEl.textContent = '登录票据已失效，请刷新页面重试。';
                    }
                });
            }
            count++;
            if (count < max) {
                timer = setTimeout(poll, 2000);
            } else {
                var statusEl = document.getElementById('weauth_status');
                if (statusEl) statusEl.textContent = '验证码已过期，请刷新页面重试。';
            }
        }).catch(function () {
            count++;
            if (count < max) timer = setTimeout(poll, 2000);
        });
    }
    timer = setTimeout(poll, 1000);
})();
<?php endif; ?>
</script>
</div>
<?php get_footer(); ?>
