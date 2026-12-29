<?php
defined( 'ABSPATH' ) || exit;

use LearnPress\Models\CourseModel;

class Custom_LP_Course_Count_Student {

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
		add_filter( 'learn_press_get_template', array( $this, 'hide_zero_students_loop_template' ), 10, 5 );
		add_filter( 'learn-press/layout/list-courses/item/meta-data', array( $this, 'hide_zero_students_meta_data' ), 10, 3 );
		add_filter( 'learn-press/layout/list-courses/item/section/bottom/end', array( $this, 'hide_zero_students_eduma_section' ), 35, 3 );
		add_filter( 'render_block', array( $this, 'hide_zero_students_block' ), 10, 3 );
	}

	private function is_target_theme() {
		$stylesheet = function_exists( 'get_stylesheet' ) ? get_stylesheet() : '';
		$template   = function_exists( 'get_template' ) ? get_template() : '';

		return in_array( $stylesheet, $this->target_themes, true )
			|| in_array( $template, $this->target_themes, true );
	}


	private function get_course_student_count( $course ) {
		if ( ! is_object( $course ) ) {
			return 0;
		}

		if ( method_exists( $course, 'count_students' ) ) {
			return absint( $course->count_students() );
		}

		if ( method_exists( $course, 'get_users_enrolled' ) ) {
			return absint( $course->get_users_enrolled() );
		}
		return 0;
	}

	public function hide_zero_students_loop_template( $located, $template_name, $args, $template_path, $default_path ) {
		if ( ! $this->is_target_theme() || 'loop/course/students.php' !== $template_name ) {
			return $located;
		}

		$course = function_exists( 'learn_press_get_course' ) ? learn_press_get_course() : null;
		if ( ! $course ) {
			return $located;
		}

		if ( $this->get_course_student_count( $course ) <= 0 ) {
			return '';
		}

		return $located;
	}

	public function hide_zero_students_meta_data( $meta_data, $course, $settings ) {
		if ( ! $this->is_target_theme() || ! is_array( $meta_data ) || empty( $meta_data['student'] ) ) {
			return $meta_data;
		}

		if ( $this->get_course_student_count( $course ) <= 0 ) {
			unset( $meta_data['student'] );
		}

		return $meta_data;
	}

	public function hide_zero_students_eduma_section( $sections, $course, $settings ) {
		if ( ! $this->is_target_theme() || ! is_array( $sections ) || empty( $sections['student'] ) ) {
			return $sections;
		}

		if ( $this->get_course_student_count( $course ) <= 0 ) {
			unset( $sections['student'] );
		}

		return $sections;
	}

	public function hide_zero_students_block( $block_content, $block, $instance = null ) {
		if ( ! $this->is_target_theme() || ! is_array( $block ) || empty( $block['blockName'] ) || 'learnpress/course-student' !== $block['blockName'] ) {
			return $block_content;
		}

		$course = null;

		if ( is_object( $instance ) && isset( $instance->context['courseModel'] ) && $instance->context['courseModel'] instanceof CourseModel ) {
			$course = $instance->context['courseModel'];
		} else {
			$course_id = 0;
			if ( ! empty( $block['attrs']['courseId'] ) ) {
				$course_id = absint( $block['attrs']['courseId'] );
			} elseif ( is_object( $instance ) && ! empty( $instance->context['lpCourseId'] ) ) {
				$course_id = absint( $instance->context['lpCourseId'] );
			} elseif ( get_the_ID() ) {
				$course_id = absint( get_the_ID() );
			}

			if ( $course_id && class_exists( CourseModel::class ) ) {
				$course = CourseModel::find( $course_id, true );
			}
		}

		if ( ! $course ) {
			return $block_content;
		}

		if ( $this->get_course_student_count( $course ) <= 0 ) {
			return '';
		}

		return $block_content;
	}
}
