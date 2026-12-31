<?php
defined( 'ABSPATH' ) || exit;

use LearnPress\Models\CourseModel;
use LearnPress\Models\Question\QuestionPostModel;
use LearnPress\Models\QuizPostModel;

class Custom_Question_Review_Lesson {
	const META_KEY = '_custom_lp_review_lesson_id';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ) );
		add_filter( 'learn-press/question/html-question', array( $this, 'render_review_lesson_link' ), 10, 3 );
		add_filter( 'lp/metabox/quiz/lists', array( $this, 'add_quiz_review_lesson_field' ), 10, 2 );
	}

	public function add_quiz_review_lesson_field( $fields, $post_id ) {
		if ( ! class_exists( 'LP_Meta_Box_Select_Field' ) ) {
			return $fields;
		}

		$options = $this->get_course_lesson_options_for_quiz( absint( $post_id ) );

		$fields[ self::META_KEY ] = new LP_Meta_Box_Select_Field(
			esc_html__( 'lesson', 'learn-press-custom' ),
			esc_html__( 'Select the lesson from the course that this quiz assesses knowledge of.', 'learn-press-custom' ),
			'',
			array(
				'options' => $options,
			)
		);

		return $fields;
	}

	private function get_course_lesson_options_for_quiz( int $quiz_id ): array {
		global $wpdb;

		$options = array(
			'' => esc_html__( 'Choose a lesson', 'learn-press-custom' ),
		);

		if ( $quiz_id <= 0 ) {
			return $options;
		}

		$query = $wpdb->prepare(
			"
			SELECT DISTINCT
				l.ID AS lesson_id,
				l.post_title AS lesson_title,
				s.section_name,
				s.section_order,
				si.item_order,
				c.ID AS course_id,
				c.post_title AS course_title
			FROM {$wpdb->learnpress_section_items} q_si
			INNER JOIN {$wpdb->learnpress_sections} q_s
				ON q_si.section_id = q_s.section_id
			INNER JOIN {$wpdb->posts} c
				ON c.ID = q_s.section_course_id
				AND c.post_type = %s
				AND c.post_status != 'trash'
			INNER JOIN {$wpdb->learnpress_sections} s
				ON s.section_course_id = c.ID
			INNER JOIN {$wpdb->learnpress_section_items} si
				ON si.section_id = s.section_id
				AND si.item_type = %s
			INNER JOIN {$wpdb->posts} l
				ON l.ID = si.item_id
				AND l.post_type = %s
				AND l.post_status = 'publish'
			WHERE q_si.item_id = %d
				AND q_si.item_type = %s
			ORDER BY c.ID ASC, s.section_order ASC, si.item_order ASC
			",
			LP_COURSE_CPT,
			LP_LESSON_CPT,
			LP_LESSON_CPT,
			$quiz_id,
			LP_QUIZ_CPT
		);

		$rows = $wpdb->get_results( $query );
		if ( empty( $rows ) ) {
			$options[''] = esc_html__( 'There are no lessons in the course', 'learn-press-custom' );
			return $options;
		}

		$multiple_courses = count( array_unique( wp_list_pluck( $rows, 'course_id' ) ) ) > 1;

		foreach ( $rows as $row ) {
			$lesson_id = (int) $row->lesson_id;
			$label     = $row->lesson_title;

			if ( ! empty( $row->section_name ) ) {
				$label = sprintf( '%s — %s', $row->section_name, $label );
			}
			if ( $multiple_courses && ! empty( $row->course_title ) ) {
				$label = sprintf( '[%s] %s', $row->course_title, $label );
			}

			$options[ $lesson_id ] = $label;
		}

		return $options;
	}

	public function enqueue_styles() {
		if ( function_exists( 'learn_press_is_course' ) && ! learn_press_is_course() ) {
			return;
		}

		wp_enqueue_style(
			'custom-lp-question-review-lesson',
			CUSTOM_LP_URL . 'assets/css/question-review-lesson.css',
			array(),
			CUSTOM_LP_VERSION
		);
	}

	public function render_review_lesson_link( $section, $questionPostModel, $args ) {
		if ( empty( $args['show_result'] ) || ! isset( $args['correct'] ) || false !== (bool) $args['correct'] ) {
			return $section;
		}

		$courseModel   = $args['courseModel'] ?? null;
		$quizPostModel = $args['quizPostModel'] ?? null;
		if ( ! $courseModel instanceof CourseModel || ! $quizPostModel instanceof QuizPostModel || ! $questionPostModel instanceof QuestionPostModel ) {
			return $section;
		}

		$quiz_section_id = $courseModel->get_section_of_item( $quizPostModel->get_id(), LP_QUIZ_CPT );
		if ( $quiz_section_id <= 0 ) {
			return $section;
		}

		$lesson_id = absint( get_post_meta( $quizPostModel->get_id(), self::META_KEY, true ) );
		if ( $lesson_id <= 0 ) {
			return $section;
		}

		$lesson_section_id = $courseModel->get_section_of_item( $lesson_id, LP_LESSON_CPT );
		if ( $lesson_section_id <= 0 ) {
			return $section;
		}

		$lesson = get_post( $lesson_id );
		if ( ! $lesson instanceof WP_Post || LP_LESSON_CPT !== $lesson->post_type || 'publish' !== $lesson->post_status ) {
			return $section;
		}

		$lesson_url = $courseModel->get_item_link( $lesson_id, LP_LESSON_CPT );
		if ( empty( $lesson_url ) ) {
			return $section;
		}

		$review_html = sprintf(
			'<div class="custom-lp-review-lesson"><a href="%s"><span class="custom-lp-review-lesson__label">%s</span> <span class="custom-lp-review-lesson__title">%s</span></a></div>',
			esc_url( $lesson_url ),
			esc_html__( 'Ôn lại bài:', 'learn-press-custom' ),
			esc_html( get_the_title( $lesson ) )
		);

		if ( isset( $section['wrapper_end'] ) ) {
			$wrapper_end = $section['wrapper_end'];
			unset( $section['wrapper_end'] );
			$section['review_lesson'] = $review_html;
			$section['wrapper_end']   = $wrapper_end;
		} else {
			$section['review_lesson'] = $review_html;
		}

		return $section;
	}

}
