<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'LP_Abstract_Settings_Page' ) ) {
	return;
}

if ( ! class_exists( 'LP_Settings_Custom_Wishlist' ) ) {
	class LP_Settings_Custom_Wishlist extends LP_Abstract_Settings_Page {
		public function __construct() {
			$this->id   = 'custom-wishlist';
			$this->text = esc_html__( 'Wishlist', 'learn-press-custom' );

			parent::__construct();
		}

		public function get_settings( $section = '', $tab = '' ) {
			return array(
				array(
					'title' => esc_html__( 'Cài đặt Wishlist', 'learn-press-custom' ),
					'type'  => 'title',
				),
				array(
					'title'       => esc_html__( 'Wishlist', 'learn-press-custom' ),
					'id'          => 'wishlist_tab_slug',
					'default'     => 'wish-list',
					'type'        => 'text',
					'placeholder' => 'wish-list',
				),
			);
		}

		public function save_settings( $section = null, $tab = '' ) {
			parent::save_settings( $section, $tab );
			flush_rewrite_rules();
		}
	}
}
