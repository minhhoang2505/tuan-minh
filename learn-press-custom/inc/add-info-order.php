<?php
defined( 'ABSPATH' ) || exit;

class Custom_Add_Info_Order {
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function __construct() {
		add_action( 'learn-press/profile/layout/orders', array( $this, 'add_info_order' ), 1 );
	}

	public function add_info_order() {
		if ( ! is_user_logged_in() || ! class_exists( 'LP_Profile' ) ) {
			return;
		}

		$profile = LP_Profile::instance();
		$user_id = $profile ? absint( $profile->get_user_data( 'id' ) ) : 0;
		if ( ! $user_id ) {
			return;
		}

		$stats = $this->get_user_order_stats( $user_id );

		$total_orders     = absint( $stats->total_orders ?? 0 );
		$completed_orders = absint( $stats->completed_orders ?? 0 );
		$completed_total  = (float) ( $stats->completed_total ?? 0 );
		$pending_orders   = absint( $stats->pending_orders ?? 0 );

		$formatted_total = function_exists( 'learn_press_format_price' )
			? learn_press_format_price( $completed_total, learn_press_get_currency_symbol() )
			: (string) $completed_total;
		?>
		<div class="custom-lp-orders-summary">
			<?php if ( $pending_orders > 0 ) : ?>
			<ul class="custom-lp-orders-summary__list">
				<li>
					<strong><?php esc_html_e( 'Tổng số đơn hàng:', 'learn-press-custom' ); ?></strong>
					<span><?php echo esc_html( (string) $total_orders ); ?></span>
				</li>
				<li>
					<strong><?php esc_html_e( 'Đơn đã hoàn thành:', 'learn-press-custom' ); ?></strong>
					<span><?php echo esc_html( (string) $completed_orders ); ?></span>
				</li>
				<li>
					<strong><?php esc_html_e( 'Tổng tiền đã hoàn thành:', 'learn-press-custom' ); ?></strong>
					<span><?php echo wp_kses_post( $formatted_total ); ?></span>
				</li>
			</ul>
			<?php endif; ?>

			<?php if ( $pending_orders > 0 ) : ?>
				<div class="learn-press-message warning custom-lp-orders-pending-notice">
					<p>
						<?php
						echo esc_html(
							sprintf(
								__( 'Bạn có %d đơn đang chờ xử lý.', 'learn-press-custom' ),
								$pending_orders
							)
						);
						?>
					</p>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	private function get_user_order_stats( int $user_id ) {
		global $wpdb;

		$order_post_type = defined( 'LP_ORDER_CPT' ) ? LP_ORDER_CPT : 'lp_order';
		$like_user_id    = '%' . $wpdb->esc_like( '"' . $user_id . '"' ) . '%';

		$sql = $wpdb->prepare(
			"SELECT
				COUNT(p.ID) AS total_orders,
				SUM(CASE WHEN p.post_status = %s THEN 1 ELSE 0 END) AS completed_orders,
				COALESCE(SUM(CASE WHEN p.post_status = %s THEN CAST(pm_total.meta_value AS DECIMAL(18,2)) ELSE 0 END), 0) AS completed_total,
				SUM(CASE WHEN p.post_status IN (%s, %s) THEN 1 ELSE 0 END) AS pending_orders
			FROM {$wpdb->posts} AS p
			LEFT JOIN {$wpdb->postmeta} AS pm_total
				ON pm_total.post_id = p.ID
				AND pm_total.meta_key = '_order_total'
			WHERE p.post_type = %s
				AND p.post_status IN (%s, %s, %s, %s, %s, %s)
				AND EXISTS (
					SELECT 1
					FROM {$wpdb->postmeta} AS pm_user
					WHERE pm_user.post_id = p.ID
						AND pm_user.meta_key = '_user_id'
						AND (pm_user.meta_value = %s OR pm_user.meta_value LIKE %s)
				)",
			'lp-completed',
			'lp-completed',
			'lp-pending',
			'lp-processing',
			$order_post_type,
			'lp-completed',
			'lp-pending',
			'lp-processing',
			'lp-cancelled',
			'lp-refunded',
			'lp-failed',
			(string) $user_id,
			$like_user_id
		);

		return $wpdb->get_row( $sql );
	}
}
