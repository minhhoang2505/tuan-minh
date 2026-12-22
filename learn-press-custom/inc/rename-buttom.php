<?php
defined( 'ABSPATH' ) || exit;

class Custom_LP_Rename_Button {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_filter( 'learn-press/course/html-button-purchase', array( $this, 'rename_purchase_button' ), 10, 3 );
	}

	private function get_replacements() {
		return array(
			esc_html__( 'Buy Now', 'learnpress' ) => esc_html__( 'Mua ngay', 'learn-press-custom' ),
		);
	}

	public function rename_purchase_button( $section, $course_model, $user_model ) {
		if ( empty( $section['btn'] ) ) {
			return $section;
		}

		foreach ( $this->get_replacements() as $from => $to ) {
			$section['btn'] = str_replace( $from, $to, $section['btn'] );
		}

		return $section;
	}
}