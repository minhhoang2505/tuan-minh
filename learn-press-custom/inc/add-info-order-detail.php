<?php
defined( 'ABSPATH' ) || exit;

class Custom_Add_info_order_detail {
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function __construct() {
		add_action( 'learn-press/profile/layout/order-detail', array( $this, 'render_order_extra_info' ), 10 );
	}

	public function render_order_extra_info() {
		if ( ! is_user_logged_in() || ! class_exists( 'LP_Profile' ) ) {
			return;
		}

		$profile = LP_Profile::instance();
		$order   = $profile->get_view_order();

		if ( ! $order instanceof LP_Order ) {
			return;
		}

		$current_user_id = get_current_user_id();
		$is_admin        = ( defined( 'ADMIN_ROLE' ) && current_user_can( ADMIN_ROLE ) ) || current_user_can( 'manage_options' );
		$is_owner        =  (int) $order->get_user_id() === $current_user_id;

		if ( ! $is_admin && ! $is_owner ) {
			return;
		}

		$date_format = get_option( 'date_format', 'd/m/Y' );
		$timestamp   = $order->get_order_date( 'timestamp' );
		$order_date  = is_numeric( $timestamp ) && $timestamp > 0
			? date_i18n( $date_format, (int) $timestamp )
			: get_the_date( $date_format, $order->get_id() );

		$payment_method = trim( (string) $order->get_payment_method_title() );

		$status          = str_replace( 'lp-', '', strtolower( (string) $order->get_status() ) );
		$status_messages = array(
			'completed'   => __( 'Bạn đã có thể vào học.', 'learn-press-custom' ),
			'processing'  => __( 'Khóa học sẽ mở sau khi đơn được xác nhận thanh toán.', 'learn-press-custom' ),
			'in-progress' => __( 'Khóa học sẽ mở sau khi đơn được xác nhận thanh toán.', 'learn-press-custom' ),
            'pending'     => __( 'Đang chờ sử lý', 'learn-press-custom'),
			'cancelled'   => __( 'Đơn không thành công, vui lòng đặt lại.', 'learn-press-custom' ),
			'cancel'      => __( 'Đơn không thành công, vui lòng đặt lại.', 'learn-press-custom' ),
			'failed'      => __( 'Đơn không thành công, vui lòng đặt lại.', 'learn-press-custom' ),
			'false'       => __( 'Đơn không thành công, vui lòng đặt lại.', 'learn-press-custom' ),
		);
		$status_message  = $status_messages[ $status ] ?? '';
		?>
		<div class="custom-lp-order-extra-info">
			<?php if ( '' !== $status_message ) : ?>
				<p class="custom-lp-order-status-note custom-lp-order-status-note--<?php echo esc_attr( $status ); ?>">
					<?php echo esc_html( $status_message ); ?>
				</p>
			<?php endif; ?>

			<?php if ( ! empty( $order_date ) ) : ?>
				<p>
					<strong><?php esc_html_e( 'Ngày đặt hàng:', 'learn-press-custom' ); ?></strong>
					<?php echo esc_html( $order_date ); ?>
				</p>
			<?php endif; ?>

			<?php if ( '' !== $payment_method ) : ?>
				<p>
					<strong><?php esc_html_e( 'Phương thức thanh toán:', 'learn-press-custom' ); ?></strong>
					<?php echo esc_html( $payment_method ); ?>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}
}
