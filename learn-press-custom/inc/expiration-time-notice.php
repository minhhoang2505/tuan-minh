<?php
defined( 'ABSPATH' ) || exit;

use LearnPress\Models\CourseModel;
use LearnPress\Models\UserItems\UserCourseModel;

class Custom_LP_Expiration_Time_Notice {

	const URGENT_DAYS_THRESHOLD = 7;

	private static $instance = null;

	private $target_themes = array(
		'eduma',
		'twentytwentyfive',
		'twentytwentyone',
	);

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ) );
		add_filter( 'learn-press/course/html-curriculum', array( $this, 'insert_notice_into_html_curriculum' ), 20, 4 );
		add_action( 'learn-press/before-single-course-curriculum', array( $this, 'render_notice_legacy_curriculum' ), 10 );
	}

	private function is_target_theme() {
		$stylesheet = function_exists( 'get_stylesheet' ) ? get_stylesheet() : '';
		$template   = function_exists( 'get_template' ) ? get_template() : '';

		return in_array( $stylesheet, $this->target_themes, true )
			|| in_array( $template, $this->target_themes, true );
	}

	private function is_single_course_page( $item_model = null ) {
		if ( ! function_exists( 'learn_press_is_course' ) || ! learn_press_is_course() ) {
			return false;
		}

		if ( ! empty( $item_model ) ) {
			return false;
		}

		if ( class_exists( 'LP_Global' ) && LP_Global::course_item() ) {
			return false;
		}

		global $lp_course_item;
		if ( ! empty( $lp_course_item ) ) {
			return false;
		}

		return true;
	}

	public function enqueue_styles() {
		if ( ! $this->is_target_theme() || ! $this->is_single_course_page() ) {
			return;
		}

		wp_enqueue_style(
			'custom-lp-expiration-notice',
			CUSTOM_LP_URL . 'assets/css/expiration-time-notice.css',
			array(),
			CUSTOM_LP_VERSION
		);
	}

	public function insert_notice_into_html_curriculum( $sections, $course_model = null, $user_model = null, $item_model = null ) {
		if ( ! $this->is_target_theme() || ! is_array( $sections ) || ! $this->is_single_course_page( $item_model ) ) {
			return $sections;
		}

		$course_id = ( $course_model instanceof CourseModel ) ? $course_model->get_id() : get_the_ID();
		$notice    = $this->get_notice_html( $course_id );

		if ( '' === $notice ) {
			return $sections;
		}

		$new_sections = array();
		$inserted     = false;

		foreach ( $sections as $key => $value ) {
			if ( ! $inserted && in_array( $key, array( 'curriculum_info', 'curriculum' ), true ) ) {
				$new_sections['expiration_notice'] = $notice;
				$inserted                          = true;
			}
			$new_sections[ $key ] = $value;
		}

		if ( ! $inserted ) {
			$new_sections['expiration_notice'] = $notice;
		}

		return $new_sections;
	}

	public function render_notice_legacy_curriculum() {
		if ( ! $this->is_target_theme() || ! $this->is_single_course_page() ) {
			return;
		}

		$course = function_exists( 'learn_press_get_course' ) ? learn_press_get_course() : null;
		if ( ! $course ) {
			return;
		}

		$notice = $this->get_notice_html( $course->get_id() );
		if ( '' !== $notice ) {
			echo $notice;
		}
	}

	private function get_notice_html( $course_id ) {

		$course_id = absint( $course_id );
		$user_id   = get_current_user_id();

		if ( ! $course_id || ! $user_id ) {
			return '';
		}

		$days_remaining = $this->get_remaining_days( $user_id, $course_id );
		if ( null === $days_remaining ) {
			return '';
		}

		$classes = array( 'custom-lp-expiration-notice' );
		if ( $days_remaining <= self::URGENT_DAYS_THRESHOLD ) {
			$classes[] = 'custom-lp-expiration-notice--urgent';
		}

		$message = sprintf(
			
			esc_html__( 'Bạn còn %s ngày để học', 'learn-press-custom' ),
			'<strong>' . esc_html( (string) $days_remaining ) . '</strong>'
		);

		return sprintf(
			'<div class="%s"><p>%s</p></div>',
			esc_attr( implode( ' ', $classes ) ),
			$message
		);
	}

	private function get_remaining_days( $user_id, $course_id ) {
		$duration = '';

		if ( class_exists( UserCourseModel::class ) && class_exists( CourseModel::class ) ) {
			$course_model = CourseModel::find( $course_id, true );
			$user_course  = UserCourseModel::find( $user_id, $course_id, true );

			if ( ! $course_model instanceof CourseModel || ! $user_course instanceof UserCourseModel ) {
				return null;
			}

			if ( $user_course->has_finished() || ! $user_course->has_enrolled() ) {
				return null;
			}

			$duration = $course_model->get_duration();
			if ( 0 === absint( $duration ) ) {
				return null;
			}

			$start_time = $user_course->get_start_time();
			if ( empty( $start_time ) ) {
				return null;
			}

			$start_time_raw = ( new LP_Datetime( $start_time ) )->get_raw_date();
		} else {
			$user   = function_exists( 'learn_press_get_user' ) ? learn_press_get_user( $user_id ) : null;
			$course = function_exists( 'learn_press_get_course' ) ? learn_press_get_course( $course_id ) : null;

			if ( ! $user || ! $course ) {
				return null;
			}

			if ( ! $user->has_enrolled_course( $course_id ) || $user->has_finished_course( $course_id ) ) {
				return null;
			}

			$duration = $course->get_data( 'duration' );
			if ( 0 === absint( $duration ) ) {
				return null;
			}

			$course_item_data = $user->get_course_data( $course_id );
			if ( ! $course_item_data ) {
				return null;
			}

			$start_time_raw = $course_item_data->get_start_time()->get_raw_date();
		}

		if ( empty( $start_time_raw ) ) {
			return null;
		}

		$timestamp_expire = strtotime( $start_time_raw . ' +' . $duration );
		if ( ! $timestamp_expire ) {
			return null;
		}

		$seconds_remaining = $timestamp_expire - time();
		if ( $seconds_remaining <= 0 ) {
			return 0;
		}

		return (int) floor( $seconds_remaining / DAY_IN_SECONDS );
	}
}
