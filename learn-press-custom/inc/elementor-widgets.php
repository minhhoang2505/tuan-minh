<?php
defined( 'ABSPATH' ) || exit;

class Custom_LP_Elementor_Widgets {
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_filter( 'thim_ekit/elementor/widgets/list', array( $this, 'register_widget_in_list' ) );
		add_filter( 'thim_ekit/elementor/widget/file_path', array( $this, 'filter_widget_file_path' ), 10, 2 );
		add_action( 'init', array( $this, 'disable_eduma_course_meta_duration_override' ) );
	}

	public function disable_eduma_course_meta_duration_override() {
		if ( class_exists( 'Thim_Elementor_Extend' ) ) {
			remove_filter(
				'thim_ekit_course_meta_duration',
				array( \Thim_Elementor_Extend::get_instance(), 'thim_kits_course_meta_duration' ),
				10
			);
		}
	}


	public function register_widget_in_list( $widgets ) {
		if ( isset( $widgets['single-course'] ) && is_array( $widgets['single-course'] ) ) {
			if ( ! in_array( 'course-duration-info', $widgets['single-course'], true ) ) {
				$widgets['single-course'][] = 'course-duration-info';
			}
		}

		return $widgets;
	}


	public function filter_widget_file_path( $file_path, $widget ) {
		if ( 'course-duration-info' === $widget ) {
			return CUSTOM_LP_PATH . 'inc/elementor/course-duration-info.php';
		}

		return $file_path;
	}
}
