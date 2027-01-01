<?php
/**
 * Points Admin class
 */
class Points_Admin {

	public static function init () {
		add_action( 'admin_notices', array( __CLASS__, 'admin_notices' ) );
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ), 'manage_options' );
	}

	public static function admin_notices() {
		if ( !empty( self::$notices ) ) {
			foreach ( self::$notices as $notice ) {
				echo $notice;
			}
		}
	}

	/**
	 * Adds the admin section.
	 */
	public static function admin_menu() {
		$admin_page = add_menu_page('金币','金币','manage_options','points',
				array( __CLASS__, 'points_menu'),'dashicons-awards'
		);

		$page = add_submenu_page('points','设置','设置','manage_options','points-admin-options',
				array( __CLASS__, 'points_admin_options')
		);
	}

	public static function points_menu() {
		$alert = "";
		$k = array();
		if(isset( $_POST['psearch'] ) && is_scalar( $_POST['psearch'] )){
			$sdata = trim( sanitize_text_field( wp_unslash( $_POST['psearch'] ) ) );
			$points = null;
			if(preg_match('/^(?:G[0-9a-f]{24}|E20[0-9]+)$/', $sdata)){//order id
				global $wpdb;
				$point_id = $wpdb->get_var( $wpdb->prepare( "SELECT point_id FROM " . Points_Database::points_get_table( "users" ) . " WHERE description = %s LIMIT 1", $sdata ) );
				$points = $point_id ? Points::get_point( (int) $point_id ) : null;
			}elseif(filter_var($sdata, FILTER_VALIDATE_EMAIL)){//email
				$user = get_user_by( 'email', $sdata );
				if ( $user ) {
					$points = Points::get_points_by_user( (int) $user->ID );
					$k[] = '<div style="margin-bottom:10px;">用户ID：'.esc_html( $user->ID ).'  &nbsp;&nbsp;总积分为：'.esc_html( Points::get_user_total_points( $user->ID ) ).'</div>';
				} else {
					$points = array();
					$k[] = '<div style="margin-bottom:10px;">未找到该邮箱用户</div>';
				}
			}else{//userid
				$user_id = absint( $sdata );
				$points = Points::get_points_by_user( $user_id );
				$k[] = '<div style="margin-bottom:10px;">用户ID：'.esc_html( $user_id ).'  &nbsp;&nbsp;总积分为：'.esc_html( Points::get_user_total_points( $user_id ) ).'</div>';
			}
			if(is_array($points)){
				foreach ( $points as $point ) {
					if ( !is_object( $point ) ) continue;
					$k[] = '<div style="margin-bottom:5px;">积分：'.esc_html( $point->points ).' &nbsp;&nbsp;描述：'.esc_html( $point->description ).' &nbsp;&nbsp;日期：'.esc_html( $point->datetime ).'</div>';
				}
			}elseif(is_object($points)){
				$k[] = '<div style="margin-bottom:5px;">积分：'.esc_html( $points->points ).' &nbsp;&nbsp;描述：'.esc_html( $points->description ).' &nbsp;&nbsp;日期：'.esc_html( $points->datetime ).'</div>';
			}else{
				$k[] = '<div style="margin-bottom:5px;">未找到积分记录</div>';
			}
			$alert = implode(" ", $k);
		}

		if ( isset( $_POST['save'] ) && isset( $_POST['action'] ) && is_string( $_POST['action'] ) ) {
			if ( $_POST['action'] == "edit" ) {
				$point_id = isset($_POST['point_id'])?intval( $_POST['point_id'] ) : null;
				$points = Points::get_point( $point_id );
				$data = array();
				if ( isset( $_POST['user_mail'] ) && is_scalar( $_POST['user_mail'] ) ) {
					$data['user_mail'] = sanitize_email( wp_unslash( $_POST['user_mail'] ) );
				}
				if ( isset( $_POST['user_id'] ) && is_scalar( $_POST['user_id'] ) ) {
					$data['user_id'] = absint( $_POST['user_id'] );
				}
				if ( isset( $_POST['datetime'] ) && is_scalar( $_POST['datetime'] ) ) {
					$data['datetime'] = sanitize_text_field( wp_unslash( $_POST['datetime'] ) );
				}
				if ( isset( $_POST['description'] ) && is_scalar( $_POST['description'] ) ) {
					$data['description'] = sanitize_text_field( wp_unslash( $_POST['description'] ) );
				}
				if ( isset( $_POST['status'] ) && is_scalar( $_POST['status'] ) ) {
					$data['status'] = sanitize_text_field( wp_unslash( $_POST['status'] ) );
				}
				if ( isset( $_POST['points'] ) && is_scalar( $_POST['points'] ) ) {
					$data['points'] = sanitize_text_field( wp_unslash( $_POST['points'] ) );
				}

				if ( $points ) {  // 编辑金币
					Points::update_points($point_id, $data);
				} else {  // 增加金币
					$usermail = '';
					$userid = 0;
					$username = '';
					if ( isset( $data['user_mail'] ) && $data['user_mail'] !== '' ) {//如果输入邮箱的话
						$user = get_user_by( 'email', $data['user_mail'] );
						if ( $user ) {
							$userid = (int) $user->ID;
							$usermail = $user->user_email;
							$username = $user->display_name;
						}
					}
					if ( isset( $data['user_id'] ) && $data['user_id'] > 0 ) {//如果输入用户ID的话
						$user = get_user_by( 'id', intval( $data['user_id'] ) );
						if ( $user ) {
							$usermail = $user->user_email;
							$userid = (int) $data['user_id'];
							$username = $user->display_name;
						}
					}
					if ( $userid > 0 ) {
						Points::set_points( isset( $data['points'] ) ? $data['points'] : 0, $userid, $data );
						$message = '<div class="emailcontent" style="width:100%;max-width:720px;text-align:left;margin:0 auto;padding-top:80px;padding-bottom:20px"><div class="emailtitle"><h1 style="color:#fff;background:#51a0e3;line-height:70px;font-size:24px;font-weight:400;padding-left:40px;margin:0">金币金额调整通知</h1><div class="emailtext" style="background:#fff;padding:20px 32px 40px"><div style="padding:0;font-weight:700;color:#6e6e6e;font-size:16px">尊敬的'.esc_html( $username ).',您好！</div><p style="color:#6e6e6e;font-size:13px;line-height:24px">您的金币金额被管理员调整，请查收！</p><table cellpadding="0" cellspacing="0" border="0" style="width:100%;border-top:1px solid #eee;border-left:1px solid #eee;color:#6e6e6e;font-size:16px;font-weight:normal"><thead><tr><th colspan="2" style="padding:10px 0;border-right:1px solid #eee;border-bottom:1px solid #eee;text-align:center;background:#f8f8f8">您的金币详细情况</th></tr></thead><tbody><tr><td style="padding:10px 0;border-right:1px solid #eee;border-bottom:1px solid #eee;text-align:center;width:100px">用户名</td><td style="padding:10px 20px 10px 30px;border-right:1px solid #eee;border-bottom:1px solid #eee;line-height:30px">'.esc_html( $username ).'</td></tr><tr><td style="padding:10px 0;border-right:1px solid #eee;border-bottom:1px solid #eee;text-align:center">调整金币</td><td style="padding:10px 20px 10px 30px;border-right:1px solid #eee;border-bottom:1px solid #eee;line-height:30px">'.esc_html( isset( $data['points'] ) ? $data['points'] : '' ).'</td></tr><tr><td style="padding:10px 0;border-right:1px solid #eee;border-bottom:1px solid #eee;text-align:center">金币总额</td><td style="padding:10px 20px 10px 30px;border-right:1px solid #eee;border-bottom:1px solid #eee;line-height:30px">'.esc_html( Points::get_user_total_points($userid, POINTS_STATUS_ACCEPTED ) ).'</td></tr></tbody></table><p style="color:#6e6e6e;font-size:13px;line-height:24px">如果您的金币金额有异常，请您在第一时间和我们取得联系哦，联系邮箱：'.esc_html( get_bloginfo('admin_email') ).'</p></div><div class="emailad" style="margin-top:4px"><a href="'.esc_url( home_url() ).'"><img src="http://reg.163.com/images/secmail/adv.png" alt="" style="margin:auto;width:100%;max-width:700px;height:auto"></a></div></div></div>';
						$headers = "Content-Type:text/html;charset=UTF-8\n";
						wp_mail( $usermail , 'Hi,'.$username.'，金币账户金额增加通知！', $message ,$headers);
					}
				}
			}
			$alert= "金币已更新";
		}
		if ( isset( $_GET["action"] ) && is_string( $_GET["action"] ) ) {
			$action = $_GET["action"];
			switch ( $action ) {
				case 'edit' :
					if ( isset( $_GET['point_id'] ) && $_GET['point_id'] !== null ) {
						return self::points_admin_points_edit( intval( $_GET['point_id'] ) );
					} else {
						return self::points_admin_points_edit();
					}
					break;
				case 'delete' :
					if ( isset( $_GET['point_id'] ) ) {
						if ( current_user_can( 'administrator' ) ) {
							Points::remove_points( intval( $_GET['point_id'] ) );
							global $wpdb;
							$wpdb->query( $wpdb->prepare( "DELETE FROM " . Points_Database::points_get_table( "users" ) . " WHERE status = %s", 'removed' ) );
							$alert= "金币已删除";
						}
					}
					break;
			}
		}

		if ($alert != "") {
			echo '<div style="background-color: #ffffe0;border: 1px solid #993;padding: 1em;margin-right: 1em;">' . wp_kses_post( $alert ) . '</div>';
		}

		$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$current_url = ( is_ssl() ? 'https://' : 'http://' ) . $host . $uri;
		$cancel_url  = remove_query_arg( 'point_id', remove_query_arg( 'action', $current_url ) );
		$current_url = remove_query_arg( 'point_id', $current_url );
		$current_url = remove_query_arg( 'action', $current_url );
		$exampleListTable = new Points_List_Table();
		$exampleListTable->prepare_items();
		?>
		<div class="wrap">
			<h2>金币管理</h2>
			<span class="manage add">
				<a class="add button" href="<?php echo esc_url( add_query_arg( 'action', 'edit', $current_url ) ); ?>" title="点击手动添加金币">添加金币</a>
			</span>
			<form method="POST" style="float:right;">
				<input size="40" placeholder="搜索用户ID/用户邮箱/订单号" type="search" name="psearch" value="" />
				</form>
			<?php echo '<style type="text/css">tbody#the-list tr:hover{background:rgba(132,219,162,.61)}</style>';$exampleListTable->display(); ?>
		</div>
		<?php
	}

	/**
	 * Show Points options page.
	 */
	public static function points_admin_options() {
		$alert = "";
		if ( isset( $_POST['submit'] ) ) {
			update_option( 'points-comments_enable', isset($_POST['points_comments_enable']) ? sanitize_text_field(wp_unslash($_POST['points_comments_enable'])) : '0' );
			update_option( 'points-comments', isset($_POST['points_comments']) ? sanitize_text_field(wp_unslash($_POST['points_comments'])) : '0' );
			update_option( 'points-welcome', isset($_POST['points_welcome']) ? sanitize_text_field(wp_unslash($_POST['points_welcome'])) : '0' );
			$label = ( isset( $_POST['points_label'] ) && is_scalar( $_POST['points_label'] ) && $_POST['points_label'] !== "" ) ? sanitize_text_field( wp_unslash( $_POST['points_label'] ) ) : "";
			update_option( 'points-points_label', $label );
			update_option( 'points-points_status', isset($_POST['points_status']) ? sanitize_text_field(wp_unslash($_POST['points_status'])) : POINTS_STATUS_ACCEPTED );

			$alert= "已保存";
		}

		if ($alert != "") {
			echo '<div style="background-color: #ffffe0;border: 1px solid #993;padding: 1em;margin-right: 1em;">' . esc_html( $alert ) . '</div>';
		}
		?>
			<h2>金币设置</h2>
			<hr>
			<style type="text/css">.points-admin-line{clear:both}.points-admin-label{min-width:200px;width:25%;margin-bottom:10px;}</style>
			<form method="post" action="">
				<div class="wrap" style="border: 1px solid #ccc; padding:10px;">
					<h3>常规</h3>
					<div class="points-admin-line">
						<div class="points-admin-label">金币后缀
							<?php
							$label = get_option('points-points_label', '金币');
							?>
							<input type="text" name="points_label" value="<?php echo esc_attr( $label ); ?>" class="regular-text" />
						</div>
					</div>

					<div class="points-admin-line">
						<div class="points-admin-label">默认金币状态，选择【正常】
							<select name="points_status">
							<?php
							$output = "";
							$status = get_option( 'points-points_status', POINTS_STATUS_ACCEPTED );
							$status_descriptions = array(
									POINTS_STATUS_ACCEPTED => '正常',
									POINTS_STATUS_PENDING  => '待审',
									POINTS_STATUS_REJECTED => '驳回',
							);
							foreach ( $status_descriptions as $key => $label ) {
								$selected = $key == $status ? ' selected="selected" ' : '';
								$output .= '<option ' . $selected . ' value="' . esc_attr( $key ) . '">' . $label . '</option>';
							}
							echo $output;
							?>
							</select>
						</div>
					</div>
				</div>
				<div class="wrap" style="border: 1px solid #ccc; padding:10px;">
					<h3>评论</h3>
					<div class="points-admin-line">
						<div class="points-admin-label">启用评论金币
							<?php
							$enable_comments = get_option('points-comments_enable', 0);
							?>
							<input type="checkbox" name="points_comments_enable" value="1" <?php echo $enable_comments=="1"?" checked ":""?>>
						</div>
					</div>
					<div class="points-admin-line">
						<div class="points-admin-label">评论金币
							<?php
							$enable_comments = get_option('points-comments_enable', 0);
							?>
							<input type="text" name="points_comments" value="<?php echo esc_attr( get_option('points-comments', 0) ); ?>" size="4">
						</div>
					</div>
				</div>
				<div class="wrap" style="border: 1px solid #ccc; padding:10px;">
					<h3>其他</h3>
					<div class="points-admin-line">
						<div class="points-admin-label">注册欢迎金币
							<input type="text" name="points_welcome" value="<?php echo esc_attr( get_option('points-welcome', 0) ); ?>" size="4">
						</div>
					</div>
				</div>
				<div class="points-admin-line">
					<?php submit_button("保存"); ?>
				</div>
				<?php settings_fields( 'points-settings' ); ?>
			</form>
		<?php
	}

	public static function points_admin_points_edit( $point_id = null ) {
		global $wpdb;
		$output = '';

		if ( !current_user_can( 'administrator' ) ) {
			wp_die( 'Access denied.' );
		}

		$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$current_url = ( is_ssl() ? 'https://' : 'http://' ) . $host . $uri;
		$cancel_url  = remove_query_arg( 'point_id', remove_query_arg( 'action', $current_url ) );
		$current_url = remove_query_arg( 'point_id', $current_url );
		$current_url = remove_query_arg( 'action', $current_url );

		$saved = false;  // temporal
		$user_id = "";
		$user_mail = "";
		$num_points = 0;
		$description = "ADD";
		$datetime = "";
		$status = POINTS_STATUS_ACCEPTED;

		if ( $point_id !== null ) {
			$points = Points::get_point( $point_id );

			if ( $points !== null ) {
				$user_id = $points->user_id;
				$num_points = $points->points;
				$description = $points->description;
				$datetime = $points->datetime;
				$status = $points->status;
				$user = get_user_by('id', (int) $user_id);
				if ($user) {
					$user_mail = $user->user_email;
				}
			}
		}

		if ( empty( $point_id ) ) {
			$pointsclass = 'newpoint';
		} else {
			$pointsclass = 'editpoint';
		}
		$output .= '<div class="points '.$pointsclass.'">';
		$output .= '<h2>';
		if ( empty( $point_id ) ) {
			$output .= '新金币';
		} else {
			$output .= '编辑金币';
		}
		$output .= '</h2>';
		$output .= '<form id="points" action="' . esc_url( $current_url ) . '" method="post">';
		$output .= '<div>';

		if ( $point_id ) {
			$output .= sprintf( '<input type="hidden" name="point_id" value="%d" />', intval( $point_id ) );
		}

		$output .= '<input type="hidden" name="action" value="edit" />';
		$output .= '<p class="usermail">';
		$output .= '<label>';
		$output .= '<span class="title">用户邮箱</span>';
		$output .= ' ';
		$output .= sprintf( '<input type="text" name="user_mail" value="%s" />', esc_attr( $user_mail ) );
		$output .= ' ';
		$output .= '<span class="description">用户在网站的注册邮箱</span>';
		$output .= '</label>';
		$output .= '</p>';
		$output .= '<p class="userid">';
		$output .= '<label>';
		$output .= '<span class="title">用户ID</span>';
		$output .= ' ';
		$output .= sprintf( '<input type="text" name="user_id" value="%s" />', esc_attr( $user_id ) );
		$output .= ' ';
		$output .= '<span class="description">输入用户ID，与用户邮箱勿冲突</span>';
		$output .= '</label>';
		$output .= '</p>';
		$output .= '<p>';
		$output .= '<label>';
		$output .= '<span class="title">日期&时间</span>';
		$output .= ' ';
		$output .= sprintf( '<input type="text" name="datetime" value="%s" id="datetimepicker" />', esc_attr( $datetime ) );
		$output .= ' ';
		$output .= '<span class="description">格式 : YYYY-MM-DD HH:MM:SS【可忽略，自动生成】</span>';
		$output .= '</label>';
		$output .= '</p>';
		$output .= '<p>';
		$output .= '<label>';
		$output .= '<span class="title">描述</span>';
		$output .= '<br>';
		$output .= '<textarea name="description">';
		$output .= esc_textarea( stripslashes( $description ) );
		$output .= '</textarea>';
		$output .= '</label>';
		$output .= '</p>';
		$output .= '<p>';
		$output .= '<label>';
		$output .= '<span class="title">金币</span>';
		$output .= ' ';
		$output .= sprintf( '<input type="text" name="points" value="%s" />', esc_attr( $num_points ) );
		$output .= '</label>';
		$output .= '</p>';
		$status_descriptions = array(
				POINTS_STATUS_ACCEPTED => '正常',
				POINTS_STATUS_PENDING  => '待审',
				POINTS_STATUS_REJECTED => '驳回',
		);
		$output .= '<p>';
		$output .= '<label>';
		$output .= '<span class="title">状态</span>';
		$output .= ' ';
		$output .= '<select name="status">';
		foreach ( $status_descriptions as $key => $label ) {
			$selected = $key == $status ? ' selected="selected" ' : '';
			$output .= '<option ' . $selected . ' value="' . esc_attr( $key ) . '">' . $label . '</option>';
		}
		$output .= '</select>';
		$output .= '</label>';
		$output .= '</p>';
		$output .= wp_nonce_field( 'save', 'points-nonce', true, false );
		$output .= sprintf( '<input class="button" type="submit" name="save" value="%s"/>', '保存' );
		$output .= ' ';
		$output .= sprintf( '<a class="cancel" href="%s">%s</a>', esc_url( $cancel_url ), $saved ? '返回' : '取消' );
		$output .= '</div>';
		$output .= '</form>';
		$output .= '</div>';
		echo $output;
	}
}