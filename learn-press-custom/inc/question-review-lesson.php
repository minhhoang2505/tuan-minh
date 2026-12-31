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
		add_action( 'learn-press/admin/edit-question/layout', array( $this, 'render_question_review_lesson_field' ), 20 );
		add_action( 'save_post_' . LP_QUESTION_CPT, array( $this, 'save_question_review_lesson_field' ) );
	}

	public function add_quiz_review_lesson_field( $fields, $post_id ) {
		if ( ! class_exists( 'LP_Meta_Box_Select_Field' ) ) {
			return $fields;
		}

		$options = $this->get_course_lesson_options(
			absint( $post_id ),
			LP_QUIZ_CPT,
			__( 'There are no lessons in the course', 'learn-press-custom' )
		);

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

	public function render_question_review_lesson_field( QuestionPostModel $questionPostModel ) {
		$question_id = absint( $questionPostModel->get_id() );
		$selected_id = absint( get_post_meta( $question_id, self::META_KEY, true ) );
		$options     = $this->get_course_lesson_options(
			$question_id,
			LP_QUESTION_CPT,
			__( 'This question is not assigned to any quiz/course with lessons', 'learn-press-custom' )
		);

		wp_nonce_field( 'custom_lp_save_question_review_lesson', 'custom_lp_question_review_lesson_nonce' );
		?>
		<div class="lp-question-field-settings" style="margin-top: 16px; padding-top: 16px; border-top: 1px solid #e5e7eb;">
			<div class="lp-question-field-settings__label">
				<label for="<?php echo esc_attr( self::META_KEY ); ?>">
					<?php esc_html_e( 'Lesson', 'learn-press-custom' ); ?>
				</label>
			</div>
			<select name="<?php echo esc_attr( self::META_KEY ); ?>" id="<?php echo esc_attr( self::META_KEY ); ?>" class="select" style="min-width: 280px;">
				<?php foreach ( $options as $lesson_id => $label ) : ?>
					<option value="<?php echo esc_attr( $lesson_id ); ?>" <?php selected( $selected_id, (int) $lesson_id ); ?>>
						<?php echo esc_html( $label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>
		<?php
	}

	public function save_question_review_lesson_field( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( empty( $_POST['custom_lp_question_review_lesson_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['custom_lp_question_review_lesson_nonce'] ) ), 'custom_lp_save_question_review_lesson' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$lesson_id = isset( $_POST[ self::META_KEY ] ) ? absint( wp_unslash( $_POST[ self::META_KEY ] ) ) : 0;
		if ( $lesson_id > 0 ) {
			update_post_meta( $post_id, self::META_KEY, $lesson_id );
		} else {
			delete_post_meta( $post_id, self::META_KEY );
		}
	}

	private function get_course_lesson_options( int $item_id, string $item_type, string $empty_message ): array {
		global $wpdb;

		$options = array(
			'' => esc_html__( 'Choose a lesson', 'learn-press-custom' ),
		);

		if ( $item_id <= 0 ) {
			return $options;
		}

		$question_join  = '';
		$where_clause   = 'q_si.item_id = %d AND q_si.item_type = %s';
		$prepare_values = array(
			LP_COURSE_CPT,
			LP_LESSON_CPT,
			LP_LESSON_CPT,
			$item_id,
			LP_QUIZ_CPT,
		);

		if ( LP_QUESTION_CPT === $item_type ) {
			$question_join = "INNER JOIN {$wpdb->learnpress_quiz_questions} qq ON qq.quiz_id = q_si.item_id";
			$where_clause  = 'qq.question_id = %d AND q_si.item_type = %s';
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
			{$question_join}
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
			WHERE {$where_clause}
			ORDER BY c.ID ASC, s.section_order ASC, si.item_order ASC
			",
			$prepare_values
		);

		$rows = $wpdb->get_results( $query );
		if ( empty( $rows ) ) {
			$options[''] = esc_html( $empty_message );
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

		$lesson_id = absint( get_post_meta( $questionPostModel->get_id(), self::META_KEY, true ) );
		if ( $lesson_id <= 0 ) {
			$lesson_id = absint( get_post_meta( $quizPostModel->get_id(), self::META_KEY, true ) );
		}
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