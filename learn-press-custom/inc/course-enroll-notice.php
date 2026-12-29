<?php
defined( 'ABSPATH' ) || exit;

class Custom_LP_Course_Enroll_Notice {

	const META_KEY_PREFIX = '_custom_lp_enroll_time_';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'learnpress/user/course-enrolled', array( $this, 'save_enroll_time' ), 10, 3 );
		add_action( 'learn-press/before-single-course-description', array( $this, 'render_enroll_notice' ), 5 );
		add_filter( 'learn-press/course/html-description', array( $this, 'prepend_enroll_notice_to_html_description' ), 10, 2 );
	}

	public function save_enroll_time( $order_id, $course_id, $user_id ) {
		$course_id = absint( $course_id );
		$user_id   = absint( $user_id );

		if ( ! $course_id || ! $user_id ) {
			return;
		}

		update_user_meta( $user_id, $this->get_meta_key( $course_id ), time() );
	}

	public function render_enroll_notice() {
		$course = function_exists( 'learn_press_get_course' ) ? learn_press_get_course() : null;
		if ( ! $course ) {
			return;
		}

		$notice_html = $this->get_enroll_notice_html( $course->get_id() );
		if ( '' !== $notice_html ) {
			echo $notice_html; 
		}
	}

	public function prepend_enroll_notice_to_html_description( $section, $course ) {
		if ( ! is_array( $section ) || ! is_object( $course ) || ! method_exists( $course, 'get_id' ) ) {
			return $section;
		}

		$notice_html = $this->get_enroll_notice_html( $course->get_id() );
		if ( '' === $notice_html ) {
			return $section;
		}

		$content            = isset( $section['content'] ) ? (string) $section['content'] : '';
		$section['content'] = $notice_html . $content;

		return $section;
	}

	private function get_enroll_notice_html( $course_id ) {
		if ( ! is_user_logged_in() ) {
			return '';
		}

		$course_id = absint( $course_id );
		$user      = function_exists( 'learn_press_get_current_user' ) ? learn_press_get_current_user() : null;

		if ( ! $course_id || ! $user ) {
			return '';
		}

		$user_id = absint( $user->get_id() );
		if ( ! $user_id || ! $user->has_enrolled_or_finished( $course_id ) ) {
			return '';
		}

		$enroll_timestamp = absint( get_user_meta( $user_id, $this->get_meta_key( $course_id ), true ) );
		if ( ! $enroll_timestamp ) {
			return '';
		}

		$date_format    = get_option( 'date_format', 'd/m/Y' );
		$formatted_date = wp_date( $date_format, $enroll_timestamp );
		if ( ! $formatted_date ) {
			return '';
		}

		$message = sprintf(
			__( 'Bạn đã ghi danh khóa học này vào ngày %s.', 'custom' ),
			$formatted_date
		);

		return sprintf(
			'<div class="learn-press-message success custom-lp-enroll-notice"><p>%s</p></div>',
			esc_html( $message )
		);
	}

	private function get_meta_key( $course_id ) {
		return self::META_KEY_PREFIX . absint( $course_id );
	}
}
