<?php
defined( 'ABSPATH' ) || exit;

class Custom_LP_Wishlist {
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_wishlist_css' ) );
		add_filter( 'lp/wishlist/course/button/action/layout-classic', array( $this, 'change_wishlisted_text' ) );
		add_filter( 'lp/wishlist/course/button/action/layout-modern', array( $this, 'change_wishlisted_text' ) );
		add_filter( 'lp/wishlist/course/button/action/layout-icon-only', array( $this, 'change_wishlisted_text' ) );
	}
	public function register_wishlist_css() {
		wp_enqueue_style( 'custom-lp-wishlist', CUSTOM_LP_URL . 'assets/css/custom-wishlist.css', array(), CUSTOM_LP_VERSION );
	}

	public function change_wishlisted_text( $buttons ) {
		$enable_change_text = class_exists( 'LP_Settings' )
			? LP_Settings::get_option( 'wishlist_text', 'yes' )
			: get_option( 'learn_press_wishlist_text', 'yes' );

		if ( 'yes' !== $enable_change_text ) {
			return $buttons;
		}

		if ( is_array( $buttons ) ) {
			$buttons['remove'] = sprintf('<span class="has-been-added-to-wishlist">%s</span>', esc_html__( 'Đã yêu thích', 'learn-press-custom' ));
		}
		return $buttons;
	}
}