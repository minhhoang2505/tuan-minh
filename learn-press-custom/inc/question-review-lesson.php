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

		$lesson_id = absint( get_post_meta( $questionPostModel->get_id(), self::META_KEY, true ) );
		if ( $lesson_id > 0 ) {
			$lesson_section_id = $courseModel->get_section_of_item( $lesson_id, LP_LESSON_CPT );
			if ( $lesson_section_id <= 0 || $lesson_section_id !== $quiz_section_id ) {
				return $section;
			}
		} else {
			$lesson_id = $this->get_lesson_id_in_section( $courseModel, $quiz_section_id );
			if ( $lesson_id <= 0 ) {
				return $section;
			}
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

	private function get_lesson_id_in_section( CourseModel $courseModel, int $section_id ): int {
		foreach ( $courseModel->get_section_items() as $section ) {
			$current_section_id = (int) ( $section->section_id ?? $section->id ?? 0 );
			if ( $current_section_id !== $section_id || empty( $section->items ) ) {
				continue;
			}

			foreach ( $section->items as $item ) {
				$item_type = (string) ( $item->item_type ?? $item->type ?? '' );
				if ( LP_LESSON_CPT !== $item_type ) {
					continue;
				}

				$item_id = (int) ( $item->item_id ?? $item->id ?? 0 );
				if ( $item_id > 0 && 'publish' === get_post_status( $item_id ) ) {
					return $item_id;
				}
			}
		}

		return 0;
	}
}
