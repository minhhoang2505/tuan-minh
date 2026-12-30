<?php
defined( 'ABSPATH' ) || exit;

class Cusotm_Quiz_Notice {
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function __construct() {
		add_filter( 'learn-press/quiz/meta-fields', array( $this, 'add_retake_meta_field' ), 10000, 2 );
		add_filter( 'learn-press/quiz/html-meta', array( $this, 'add_quiz_notice' ), 10, 2 );
	}

	public function add_retake_meta_field( $fields, $quizPostModel ) {
		$retake_count = $quizPostModel->get_retake_count();

		if ( -1 === $retake_count ) {
			$retake_text = __( 'Không giới hạn', 'learn-press-custom' );
		} elseif ( $retake_count > 0 ) {
			$retake_text = sprintf( __( '%d lần', 'learn-press-custom' ), $retake_count );
		} else {
			$retake_text = __( 'Không được làm lại', 'learn-press-custom' );
		}

		$fields['retake-count'] = array(
			'title'   => __( 'Số lần làm lại:', 'learn-press-custom' ),
			'content' => esc_html( $retake_text ),
		);

		return $fields;
	}

	public function add_quiz_notice( $section, $quizPostModel ) {
		$notices = array();

		if ( $quizPostModel->has_negative_marking() ) {
			$notices[] = __( 'Trả lời sai sẽ bị trừ điểm', 'learn-press-custom' );
		}

		if ( $quizPostModel->has_minus_skip_questions() ) {
			$notices[] = __( 'Bỏ qua câu hỏi cũng bị trừ điểm', 'learn-press-custom' );
		}

		if ( empty( $notices ) ) {
			return $section;
		}

		$notice_html = '';
		foreach ( $notices as $notice ) {
			$notice_html .= sprintf(
				'<div class="learn-press-message warning custom-lp-quiz-notice"><p>%s</p></div>',
				esc_html( $notice )
			);
		}

		$section['penalty_notice'] = $notice_html;

		return $section;
	}
    
}
