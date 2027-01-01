<?php
/**
* class-points-shortcodes.php
*/
class Points_Shortcodes {
	/**
	 * Add shortcodes.
	 */
	public static function init() {
		add_shortcode( 'points_users_list', array( __CLASS__, 'points_users_list' ) );
		add_shortcode( 'points_user_points', array( __CLASS__, 'points_user_points' ) );
		add_shortcode( 'pay', array( __CLASS__, 'pay' ) );
		add_shortcode( 'points_user_points_details', array( __CLASS__, 'points_user_points_details' ) );

	}
	public static function points_users_list ( $atts, $content = null ) {
		$options = shortcode_atts(
				array(
						'limit'  => 10,
						'order_by' => 'points',
						'order' => 'DESC'
				),
				$atts
		);
		extract( $options );
		$output = "";
		$pointsusers = Points::get_users();
		if ( sizeof( $pointsusers )>0 ) {
			foreach ( $pointsusers as $pointsuser ) {
				$total = Points::get_user_total_points( $pointsuser );
				$output .='<div class="points-user">';
				$output .= '<span style="font-weight:bold;width:100%;" class="points-user-username">';
				$output .= get_user_meta ( $pointsuser, 'nickname', true );
				$output .= ':</span>';
				$output .= '<span class="points-user-points">';
				$output .= " ". $total . " " . Points::get_label( $total );
				$output .= '</span>';
				$output .= '</div>';
			}
		} else {
			$output .= '<p>No users</p>';
		}
		return $output;
	}
	public static function points_user_points ( $atts, $content = null ) {
		$output = "";
		$options = shortcode_atts(
				array(
						'id'  => ""
				),
				$atts
		);
		extract( $options );
		if ( $id == "" ) {
			$id = get_current_user_id();
		}
		if ( $id !== 0 ) {
			$points = Points::get_user_total_points( $id, POINTS_STATUS_ACCEPTED );
			$output .= $points;
		}
		return $output;
	}

	/*付费可见短代码开始*/

public static function pay($atts, $content = null) {
    $user_id = get_current_user_id();
    $description = get_the_ID();
    $counts = git_get_paid_shortcode_count($description);
    if ($counts['pay'] !== 1) {
        if (current_user_can('manage_options')) {
            return '<div class="alert alert-error">每篇文章只支持一个 [pay] 短代码块。</div>';
        }
        return '';
    }
    $point = git_get_paid_points_price($description);
    $shortcode_atts = shortcode_atts(array('point' => '10'), $atts);
    if ($point <= 0 && is_numeric($shortcode_atts['point']) && (int) $shortcode_atts['point'] > 0) {
        $point = (int) $shortcode_atts['point'];
        update_post_meta($description, '_git_pay_points', $point);
    }
    if ($point <= 0) {
        if (current_user_can('manage_options')) {
            return '<div class="alert alert-error">付费短代码积分价格配置错误。</div>';
        }
        return '';
    }
    $pay_content = get_post_meta($description, 'pay_content', true);
    if ($pay_content !== $content) {
        update_post_meta($description, 'pay_content', $content);
    }
    $notice = '';
    if (is_user_logged_in()) {
        $purchased = git_user_has_paid_post($user_id, $description) || current_user_can('administrator');
        if ($purchased) {
            $notice .= '<div class="alert alert-info">';
            $notice .= $content;
            $notice .= '</div>';
        } else {
            $balance = Points::get_user_total_points($user_id, POINTS_STATUS_ACCEPTED);
            if ($balance < $point) {
                $notice .= '<div class="alert alert-info">';
                $notice .= '<p style="color:red;">本段内容需要支付 ' . (int) $point . '金币查看</p>';
                $notice .= '<p style="color:red;">您当前拥有 <em><strong>' . (int) $balance . '</strong></em> 金币，您的金币不足，请充值</p>';
                $notice .= '<p><a class="lhb" href="' . esc_url(git_page_url('chongzhi', home_url('/'))) . '" target="_blank" rel="nofollow" data-original-title="立即充值" title="">立即充值</a></p>';
                $notice .= '</div>';
            } else {
                $notice .= '<div id="pay_notice" class="alert alert-info">';
                $notice .= '<p style="color:red;">本段内容需要付费查看，您当前拥有 <em><strong>' . (int) $balance . '</strong></em> 金币</p>';
                $notice .= '<p><a class="lhb" style="cursor: pointer;" onclick="pay_point();">点击购买</a></p>';
                $notice .= '</div>';
                $notice .= '<p id="pay_success"></p>';
                $nonce = wp_create_nonce('git_pay_nonce');
                $notice .= '<script type="text/javascript">
function pay_point() {
    ajax.post(' . wp_json_encode(admin_url('admin-ajax.php')) . ', "action=pay_buy&id=' . (int) $description . '&nonce=" + encodeURIComponent(' . wp_json_encode($nonce) . '), function(t) {
        var r = null;
        try { r = JSON.parse(t); } catch (e) { r = null; }
        if (r && r.success && r.data) {
            document.getElementById("pay_notice").style.display = "none";
            document.getElementById("pay_success").innerHTML = "<div class=\\"alert alert-info\\">" + r.data.content + "</div>";
        } else {
            alert((r && r.data && r.data.message) ? r.data.message : "购买失败");
        }
    });
}
</script>';
            }
        }
    } else {
        global $wp;
        $current_url = home_url(add_query_arg(array(), $wp->request));
        if (git_get_option('git_fancylogin')) {
            $login_uri = '<a id="showdiv" href="#loginbox" data-original-title="点击登录">点击登录</a>';
        } else {
            $login_uri = '<a href="' . esc_url(wp_login_url($current_url)) . '" data-original-title="点击登录">点击登录</a>';
        }
        $notice .= '<div class="alert alert-info">';
        $notice .= '<p style="color:red;">查看本段内容需要支付 ' . (int) $point . ' 金币</p>';
        $notice .= '<p style="color:red;">您尚未登录，请 ' . $login_uri . '  或者 <a href="' . esc_url(wp_registration_url()) . '">立即注册</a> </p>';
        $notice .= '</div>';
    }
    return $notice;
}
	/*付费可见短代码结束*/
	/**
	 * Shortcode. 显示用户的积分细节
	 */
	public static function points_user_points_details ( $atts, $content = null ) {
		$options = shortcode_atts(
				array(
						'user_id'         => '',
						'order_by'        => 'point_id',
						'order'           => 'DESC',
						'description'     => true
				),
				$atts
		);
		extract( $options );
		date_default_timezone_set('Asia/Shanghai');
		if ( is_string( $description ) && ( ( $description == '0' ) || ( strtolower( $description ) == 'false' ) ) ) {
			$description = false;
		}

		$desc_th = '';
		if ( $description ) {
			$desc_th = 	'<th>描述</th>';
		}
		global $wp_query;
		$curauth = $wp_query->get_queried_object();
		$user_id = (is_object($curauth) && isset($curauth->ID)) ? (int) $curauth->ID : 0;
		$points = Points::get_points_by_user( $user_id );
		$output = '<table class="points_user_points_table">' .
		'<tr>' .
		'<th>日期时间' .
		'<th>' . ucfirst( Points::get_label( 100 ) ) . '</th>' .
		'<th>类别</th>' .
		'<th>状态</th>' .
		$desc_th .
		'</tr>';
		if ( $user_id !== 0 ) {
			if ( sizeof( $points ) > 0 ) {
				foreach ( $points as $point ) {
					$desc_td = '';
					if ( $description && is_object( $point ) && isset( $point->description ) ) {
						$desc_td = 	'<td>' . esc_html( $point->description ) . '</td>';
					}
					if($point->points > 0){ $leibie = '充值';}elseif($point->points < 0){$leibie = '消费';}else{$leibie = '';}
					$output .= '<tr>' .
							'<td>' . esc_html( $point->datetime ) . '</td>' .
							'<td>' . esc_html( $point->points ) . '</td>' .
							'<td>' . esc_html( $leibie ) . '</td>' .
							'<td>' . esc_html( $point->status ) . '</td>' .
							$desc_td .
							'</tr>';
				}
			}
		}

		$output .= '</table>';


		return $output;
	}
}
Points_Shortcodes::init();