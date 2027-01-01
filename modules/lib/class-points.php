<?php
/**
 * Points class
 */
class Points {

	private static function safe_order_by ( $order_by ) {
		$allowed = array( 'point_id', 'user_id', 'datetime', 'description', 'status', 'points', 'type', 'ip', 'ipv6' );
		return in_array( (string) $order_by, $allowed, true ) ? (string) $order_by : 'point_id';
	}

	private static function safe_order ( $order ) {
		$order = strtoupper( (string) $order );
		return in_array( $order, array( 'ASC', 'DESC' ), true ) ? $order : 'DESC';
	}

	public static function get_points_by_user ( $user_id, $limit = null, $order_by = null, $order = null, $output = OBJECT, $offset = 0 ) {
		global $wpdb;
		$sql = 'SELECT * FROM ' . Points_Database::points_get_table( 'users' ) . ' WHERE user_id = %d';
		$args = array( (int) $user_id );
		if ( $order_by !== null ) {
			$sql .= ' ORDER BY ' . self::safe_order_by( $order_by ) . ' ' . self::safe_order( $order );
		}
		if ( $limit !== null ) {
			$sql .= ' LIMIT %d, %d';
			$args[] = max( 0, (int) $offset );
			$args[] = max( 0, (int) $limit );
		}
		return $wpdb->get_results( $wpdb->prepare( $sql, $args ), $output );
	}

	public static function get_user_total_points ( $user_id, $status = null ) {
		global $wpdb;
		$result = 0;
		if ( $status !== null ) {
			$points = $wpdb->get_row( $wpdb->prepare(
				'SELECT SUM(points) as total FROM ' . Points_Database::points_get_table( 'users' ) . ' WHERE user_id = %d AND status = %s',
				(int) $user_id,
				(string) $status
			) );
		} else {
			$points = $wpdb->get_row( $wpdb->prepare(
				'SELECT SUM(points) as total FROM ' . Points_Database::points_get_table( 'users' ) . ' WHERE user_id = %d',
				(int) $user_id
			) );
		}
		if ( $points && ( $points->total !== NULL ) ) {
			$result = $points->total;
		}
		return $result;
	}

	public static function get_users_total_points (  $limit = null, $order_by = null, $order = null, $status = null ) {
		global $wpdb;
		$sql = 'SELECT SUM(points) as total, user_id FROM ' . Points_Database::points_get_table( 'users' );
		if ( $status !== null ) {
			$sql .= ' WHERE status = %s';
			$sql .= ' GROUP BY user_id';
			return $wpdb->get_results( $wpdb->prepare( $sql, (string) $status ) );
		}
		$sql .= ' GROUP BY user_id';
		return $wpdb->get_results( $sql );
	}

	/**
	 * Get users id who have some points
	 * @param  $user_id
	 * @return array
	 */
	public static function get_users() {
		global $wpdb;

		$users_id = $wpdb->get_results("SELECT user_id FROM " . Points_Database::points_get_table( "users" ) . " GROUP BY user_id");

		$result = array();
		if ( sizeof( $users_id ) > 0 ) {
			foreach ( $users_id as $user_id ) {
				$result[] = $user_id->user_id;
			}
		}
		return $result;
	}

	public static function set_points ( $points, $user_id, $info = array() ) {
		global $wpdb;

		$values = array( 'points' => $points );

		if ( isset( $info['datetime'] ) && ( $info['datetime'] !== "" ) ) {
			$values['datetime'] = $info['datetime'];
		} else {
			$values['datetime'] = date('Y-m-d H:i:s', time() );
		}
		if ( isset( $info['description'] ) ) {
			$values['description'] = $info['description'];
		}
		if ( isset( $info['status'] ) ) {
			$values['status'] = $info['status'];
		}
		if ( isset( $info['type'] ) ) {
			$values['type'] = $info['type'];
		}
		if ( isset( $info['data'] ) ) {
			$values['data'] = $info['data']; // yet serialized
		}
		if ( isset( $info['ip'] ) ) {
			$values['ip'] = $info['ip'];
		}
		if ( isset( $info['ipv6'] ) ) {
			$values['ipv6'] = $info['ipv6'];
		}
		$values['user_id'] = $user_id;

		$rows_affected = $wpdb->insert( Points_Database::points_get_table("users"), $values );

		return $rows_affected;
	}

	/**
	 * Get a points list.
	 * @param int $limit
	 * @param string $order_by
	 * @param string $order
	 * @return Ambigous <mixed, NULL, multitype:, multitype:multitype: , multitype:Ambigous <multitype:, NULL> >
	 */
	public static function get_points ( $limit = null, $order_by = null, $order = null, $output = OBJECT ) {
		global $wpdb;
		$sql = 'SELECT * FROM ' . Points_Database::points_get_table( 'users' ) . ' WHERE status != %s';
		$args = array( (string) POINTS_STATUS_REMOVED );
		if ( $order_by !== null ) {
			$sql .= ' ORDER BY ' . self::safe_order_by( $order_by ) . ' ' . self::safe_order( $order );
		}
		if ( $limit !== null ) {
			$sql .= ' LIMIT 0, %d';
			$args[] = max( 0, (int) $limit );
		}
		return $wpdb->get_results( $wpdb->prepare( $sql, $args ), $output );
	}

	public static function get_point ( $point_id = null ) {
		global $wpdb;
		$result = null;
		if ( isset( $point_id ) && ( $point_id !== null ) ) {
			$result = $wpdb->get_row( $wpdb->prepare(
				'SELECT * FROM ' . Points_Database::points_get_table( 'users' ) . ' WHERE point_id = %d',
				(int) $point_id
			) );
		}
		return $result;
	}

	public static function remove_points( $point_id ) {
		global $wpdb;

		$values = array();
		$values['status'] = POINTS_STATUS_REMOVED;

		$rows_affected = $wpdb->update( Points_Database::points_get_table("users"), $values , array( 'point_id' => (int) $point_id ) );

		if ( !$rows_affected ) {
			$rows_affected = null;
		}
		return $rows_affected;
	}

	public static function update_points( $point_id, $info = array() ) {
		global $wpdb;

		$values = array();

		if ( isset( $info['user_id'] ) ) {
			$values['user_id'] = $info['user_id'];
		}
		if ( isset( $info['datetime'] ) ) {
			$values['datetime'] = $info['datetime'];
		}
		if ( isset( $info['description'] ) ) {
			$values['description'] = $info['description'];
		}
		if ( isset( $info['status'] ) ) {
			$values['status'] = $info['status'];
		}
		if ( isset( $info['points'] ) ) {
			$values['points'] = $info['points'];
		}
		if ( isset( $info['type'] ) ) {
			$values['type'] = $info['type'];
		}
		if ( isset( $info['data'] ) ) {
			$values['data'] = $info['data']; // yet serialized
		}
		if ( isset( $info['ip'] ) ) {
			$values['ip'] = $info['ip'];
		}
		if ( isset( $info['ipv6'] ) ) {
			$values['ipv6'] = $info['ipv6'];
		}

		$rows_affected = $wpdb->update( Points_Database::points_get_table("users"), $values , array( 'point_id' => (int) $point_id ) );

		if ( !$rows_affected ) { // insert
			$rows_affected = null;
		}
		return $rows_affected;
	}

	public static function get_label ( $points ) {
		$output = get_option( 'points-points_label', 'points' );
		return $output;
	}
}
