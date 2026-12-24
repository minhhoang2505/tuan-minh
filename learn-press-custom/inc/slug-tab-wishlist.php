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
		add_filter( 'learn-press/admin/settings-tabs-array', array( $this, 'add_settings_tab' ) );
	}

	public function change_slug( $slug ) {
		$custom_slug = class_exists( 'LP_Settings' )
			? LP_Settings::get_option( 'wishlist_tab_slug', 'wish-list' )
			: get_option( 'learn_press_wishlist_tab_slug', 'wish-list' );

		$custom_slug = sanitize_title( (string) $custom_slug );

		return ! empty( $custom_slug ) ? $custom_slug : $slug;
	}

	public function add_settings_tab( $tabs ) {
		if ( ! class_exists( 'LP_Abstract_Settings_Page' ) ) {
			return $tabs;
		}

		if ( ! class_exists( 'LP_Settings_Custom_Wishlist' ) ) {
			require_once CUSTOM_LP_PATH . 'inc/class-lp-settings-custom-wishlist.php';
		}

		if ( class_exists( 'LP_Settings_Custom_Wishlist' ) ) {
			$tabs['custom-wishlist'] = new LP_Settings_Custom_Wishlist();
		}

		return $tabs;
	}
}
