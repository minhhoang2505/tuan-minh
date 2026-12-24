<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'LP_Abstract_Settings_Page' ) ) {
	return;
}

if ( ! class_exists( 'LP_Settings_Custom_Wishlist' ) ) {
	class LP_Settings_Custom_Wishlist extends LP_Abstract_Settings_Page {
		public function __construct() {
			$this->id   = 'custom-wishlist';
			$this->text = esc_html__( 'Custom', 'learn-press-custom' );

			parent::__construct();
			add_filter( 'learn-press/admin/submenu-has-sections', array( $this, 'force_section_nav' ), 10, 3 );
		}

		public function force_section_nav( $has_sections, $sections, $active_tab ) {
			if ( $this->id === $active_tab && ! empty( $sections ) ) {
				return true;
			}

			return $has_sections;
		}

		public function get_sections() {
			return array(
				'wishlist' => esc_html__( 'Wishlist', 'learn-press-custom' ),
			);
		}

		public function get_settings( $section = '', $tab = '' ) {
			return array(
				array(
					'type' => 'title',
				),
				array(
					'title'       => esc_html__( 'Custom url', 'learn-press-custom' ),
					'id'          => 'wishlist_tab_slug',
					'default'     => 'wish-list',
					'type'        => 'text',
					'placeholder' => 'wish-list',
				),
				array(
					'title'   => esc_html__( 'Đổi chữ wishlist', 'learn-press-custom' ),
					'id'      => 'wishlist_text',
					'default' => 'yes',
					'type'    => 'checkbox',
					'desc'    => esc_html__( 'Hiển thị chữ "Đã yêu thích" thay cho biểu tượng trái tim.', 'learn-press-custom' ),
				),
				array(
					'type' => 'sectionend',
				),
			);
		}

		public function save_settings( $section = null, $tab = '' ) {
			parent::save_settings( $section, $tab );
			flush_rewrite_rules();
		}
	}
}
