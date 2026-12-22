<?php
defined( 'ABSPATH' ) || exit;

class Custom_LP_Course_Tab {
	const TAB_KEY = 'my-notes';
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_filter( 'learn-press/course-tabs', array( $this, 'add_tab' ), 10000, 2 );
	}


	public function add_tab( $tabs, $course ) {

		$tabs[ self::TAB_KEY ] = array(
			'title'    => __( 'Ghi chú của tôi', 'learn-press-custom' ),
			'priority' => -1    , 
			'callback' => array( $this, 'render_tab' ),
		);

		return $tabs;
	}


	public function render_tab() {
		?>
		<div class="custom-lp-tab custom-lp-tab--notes">
			<p><?php esc_html_e( 'Đây là nội dung dành riêng cho thành viên.', 'custlearn-press-custom' ); ?></p>
		</div>
		<?php
	}
}