<?php
defined( 'ABSPATH' ) || exit;

class Custom_Slug_Wishlist {
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function __construct() {
		add_filter( 'learn_press_course_wishlist_tab_slug', array( $this, 'change_slug' ) );
	}

	public function change_slug( $slug ) {
		return 'wish-list';
	}
}
