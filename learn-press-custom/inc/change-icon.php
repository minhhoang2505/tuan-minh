<?php
defined( 'ABSPATH' ) || exit;


class Custom_LP_Change_Icon {
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_filter( 'learn-press/course/html-course-item', array( $this, 'change_status_icon' ), 10, 5 );
	}

	private function get_icons() {
		return array(
			'locked'      => array(
				'icon'  => '🔒',
				'label' => __( 'Bài học bị khóa', 'learn-press-custom' ),
			),
			'in-progress' => array(
				'icon'  => '❌',
				'label' => __( 'Đã xem, chưa hoàn thành', 'learn-press-custom' ),
			),
			'completed'   => array(
				'icon'  => '✅',
				'label' => __( 'Đã hoàn thành', 'learn-press-custom' ),
			),
		);
	}
	public function change_status_icon( $components, $course_model, $user_model, $item, $section_item ) {
		if ( empty( $components['status'] ) ) {
			return $components;
		}

		$icons = $this->get_icons();

		$components['status'] = preg_replace_callback(
			'/<span class="course-item-ico ([^"]*)"><\/span>/',
			function ( $matches ) use ( $icons ) {
				$classes = preg_split( '/\s+/', trim( $matches[1] ) );

				if ( in_array( 'locked', $classes, true ) ) {
					$status = 'locked';
				} elseif ( in_array( 'completed', $classes, true ) ) {
					$status = 'completed';
				} elseif ( in_array( 'in-progress', $classes, true ) ) {
					$status = 'in-progress';
				} else {
					return $matches[0]; 
				}
				return sprintf(
					'<span class="course-item-status-icon" aria-label="%1$s">%2$s</span>',
					esc_attr( $icons[ $status ]['label'] ),
					esc_html( $icons[ $status ]['icon'] )
				);
			},
			$components['status']
		);
		return $components;
	}
}