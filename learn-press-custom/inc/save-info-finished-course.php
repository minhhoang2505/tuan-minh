<?php
defined( 'ABSPATH' ) || exit;

class Custom_LP_Save_Time_Finished_Coursse {

	const TABLE_OPTIONS = 'lp_options';

	private static $instance = null;

	private $profile_course_list_args = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', array( $this, 'ensure_options_table' ), 5 );
		add_action( 'init', array( $this, 'disable_finished_course_side_effects' ), 20 );
		add_action( 'learn-press/user-course-finished', array( $this, 'save_finished_date' ), 20, 3 );
		add_action( 'learn_press_before_template_part', array( $this, 'start_profile_course_list_buffer' ), 10, 4 );
		add_action( 'learn_press_after_template_part', array( $this, 'format_profile_course_list_end_date' ), 10, 4 );
	}

	private function get_options_table_name() {
		global $wpdb;
		return $wpdb->prefix . self::TABLE_OPTIONS;
	}

	public function ensure_options_table() {
		if ( get_option( 'custom_lp_options_table_version' ) === '1.0' ) {
			return;
		}

		global $wpdb;
		$table           = $this->get_options_table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			user_id bigint(20) unsigned NOT NULL,
			course_id bigint(20) unsigned NOT NULL,
			user_item_id bigint(20) unsigned NOT NULL DEFAULT 0,
			end_time date NULL DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY user_course (user_id, course_id),
			KEY user_id (user_id),
			KEY course_id (course_id)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
		if ( $table_exists === $table ) {
			update_option( 'custom_lp_options_table_version', '1.0', false );
		}
	}

    public function disable_finished_course_side_effects() {
		if ( class_exists( 'LP_Email_Hooks' ) ) {
			remove_action(
				'learn-press/user-course-finished',
				array( LP_Email_Hooks::instance(), 'handle_send_email_on_background' ),
				11
			);
		}

		if ( class_exists( 'LP_Addon_Certificates_Preload' ) && ! empty( LP_Addon_Certificates_Preload::$addon ) ) {
			remove_action(
				'learn-press/user-course-finished',
				array( LP_Addon_Certificates_Preload::$addon, 'update_user_certificate' ),
				10
			);
		} elseif ( class_exists( 'LP_Addon_Certificates' ) ) {
			remove_action(
				'learn-press/user-course-finished',
				array( LP_Addon_Certificates::instance(), 'update_user_certificate' ),
				10
			);
		}
	}
	

	public function save_finished_date( $course_id, $user_id, $user_item_id = 0 ) {
		$course_id    = absint( $course_id );
		$user_id      = absint( $user_id );
		$user_item_id = absint( $user_item_id );

		if ( ! $course_id || ! $user_id ) {
			return;
		}

		$this->ensure_options_table();

		global $wpdb;
		$options_table = $this->get_options_table_name();
		$table         = $wpdb->prefix . 'learnpress_user_items';
		$results_table = $wpdb->prefix . 'learnpress_user_item_results';
		$item_type     = defined( 'LP_COURSE_CPT' ) ? LP_COURSE_CPT : 'lp_course';
		$status        = defined( 'LP_COURSE_FINISHED' ) ? LP_COURSE_FINISHED : 'finished';

		$existing_option = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT `id`, `end_time` FROM `{$options_table}` WHERE `user_id` = %d AND `course_id` = %d LIMIT 1",
				$user_id,
				$course_id
			)
		);

		$user_course = null;
		if ( class_exists( '\LearnPress\Models\UserItems\UserCourseModel' ) ) {
			$user_course = \LearnPress\Models\UserItems\UserCourseModel::find( $user_id, $course_id, true );
		}

		$is_retake = ! empty( $existing_option ) && ! empty( $existing_option->end_time );
		if ( ! $is_retake && $user_course instanceof \LearnPress\Models\UserItems\UserCourseModel && method_exists( $user_course, 'get_retaken_count' ) ) {
			$is_retake = $user_course->get_retaken_count() > 0;
		}

		if ( $user_item_id <= 0 ) {
			$user_item_id = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT `user_item_id` FROM `{$table}` WHERE `user_id` = %d AND `item_id` = %d AND `item_type` = %s AND `status` = %s ORDER BY `user_item_id` DESC LIMIT 1",
					$user_id,
					$course_id,
					$item_type,
					$status
				)
			);
		}

		$results_table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $results_table ) ) === $results_table;
		$latest_result_id     = 0;
		if ( $results_table_exists && $user_item_id > 0 ) {
			$latest_result_id = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT `id` FROM `{$results_table}` WHERE `user_item_id` = %d ORDER BY `id` DESC LIMIT 1",
					$user_item_id
				)
			);
		}

		if ( $is_retake ) {
			if ( $user_item_id > 0 ) {
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE `{$table}` SET `end_time` = NULL WHERE `user_item_id` = %d",
						$user_item_id
					)
				);
			}

			if ( $latest_result_id > 0 ) {
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE `{$results_table}` SET `end_time` = NULL WHERE `id` = %d",
						$latest_result_id
					)
				);
			}
		} else {
			$date_to_save = gmdate( 'Y-m-d H:i:s' );

			if ( $existing_option ) {
				$wpdb->update(
					$options_table,
					array(
						'user_item_id' => $user_item_id,
						'end_time'     => $date_to_save,
					),
					array( 'id' => (int) $existing_option->id ),
					array( '%d', '%s' ),
					array( '%d' )
				);
			} else {
				$wpdb->insert(
					$options_table,
					array(
						'user_id'      => $user_id,
						'course_id'    => $course_id,
						'user_item_id' => $user_item_id,
						'end_time'     => $date_to_save,
					),
					array( '%d', '%d', '%d', '%s' )
				);
			}

			if ( $user_item_id > 0 ) {
				$wpdb->update(
					$table,
					array( 'end_time' => $date_to_save ),
					array( 'user_item_id' => $user_item_id ),
					array( '%s' ),
					array( '%d' )
				);
			}

			if ( $latest_result_id > 0 ) {
				$wpdb->update(
					$results_table,
					array( 'end_time' => $date_to_save ),
					array( 'id' => $latest_result_id ),
					array( '%s' ),
					array( '%d' )
				);
			}
		}

		if ( $user_course instanceof \LearnPress\Models\UserItems\UserCourseModel ) {
			$user_course->clean_caches();
		}

		if ( $user_item_id > 0 && class_exists( '\LearnPress\Models\UserItemResults\UserItemResultModel' ) ) {
			$user_item_result = \LearnPress\Models\UserItemResults\UserItemResultModel::find_by_user_item_id( $user_item_id );
			if ( $user_item_result instanceof \LearnPress\Models\UserItemResults\UserItemResultModel ) {
				$user_item_result->clean_caches();
			}
		}
	}


	private function is_profile_course_list_template( $template_name ) {
		return in_array(
			$template_name,
			array(
				'profile/tabs/courses/course-list',
				'profile/tabs/courses/course-list.php',
			),
			true
		);
	}

	public function start_profile_course_list_buffer( $template_name, $template_path, $located, $args ) {
		if ( ! $this->is_profile_course_list_template( $template_name ) ) {
			return;
		}

		$this->profile_course_list_args = is_array( $args ) ? $args : array();
		ob_start();
	}

	public function format_profile_course_list_end_date( $template_name, $template_path, $located, $args ) {
		if ( ! $this->is_profile_course_list_template( $template_name ) || null === $this->profile_course_list_args ) {
			return;
		}

		$html       = ob_get_clean();
		$saved_args = $this->profile_course_list_args;
		$this->profile_course_list_args = null;

		if (
			empty( $saved_args['user'] )
			|| empty( $saved_args['course_ids'] )
			|| ! is_array( $saved_args['course_ids'] )
			|| ! class_exists( '\LearnPress\Models\CourseModel' )
			|| ! class_exists( '\LearnPress\Models\UserItems\UserCourseModel' )
			|| ! class_exists( '\LearnPress\TemplateHooks\UserItem\UserCourseTemplate' )
		) {
			echo $html;
			return;
		}

		$user               = $saved_args['user'];
		$user_id            = (int) $user->get_id();
		$course_ids         = array_values( array_filter( array_map( 'absint', $saved_args['course_ids'] ) ) );
		$userCourseTemplate = \LearnPress\TemplateHooks\UserItem\UserCourseTemplate::instance();
		$replacements       = array();

		$end_times_by_course = array();
		if ( ! empty( $course_ids ) ) {
			global $wpdb;
			$options_table = $this->get_options_table_name();
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $options_table ) ) === $options_table ) {
				$placeholders = implode( ', ', array_fill( 0, count( $course_ids ), '%d' ) );
				$query_args   = array_merge( array( $user_id ), $course_ids );
				$rows         = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT `course_id`, `end_time` FROM `{$options_table}` WHERE `user_id` = %d AND `course_id` IN ({$placeholders})",
						$query_args
					)
				);

				if ( is_array( $rows ) ) {
					foreach ( $rows as $row ) {
						$end_times_by_course[ (int) $row->course_id ] = $row->end_time;
					}
				}
			}
		}

		foreach ( $course_ids as $course_id ) {
			$courseModel = \LearnPress\Models\CourseModel::find( $course_id, true );
			if ( ! $courseModel ) {
				continue;
			}

			$userCourseModel = \LearnPress\Models\UserItems\UserCourseModel::find( $user_id, $course_id, true );
			if ( ! $userCourseModel ) {
				continue;
			}

			$saved_end_time = isset( $end_times_by_course[ $course_id ] ) ? $end_times_by_course[ $course_id ] : '';
			if ( ! empty( $saved_end_time ) && '0000-00-00' !== $saved_end_time && class_exists( 'LP_Datetime' ) ) {
				$end_date       = new LP_Datetime( $saved_end_time );
				$end_date_str   = $end_date->format( LP_Datetime::I18N_FORMAT );
				$replacements[] = sprintf( '<span class="lp-user-item end-date-time">%s</span>', $end_date_str );
			} else {
				$replacements[] = $userCourseTemplate->html_end_date_time( $userCourseModel, false );
			}
		}

		if ( ! empty( $replacements ) ) {
			$index = 0;
			$html  = preg_replace_callback(
				'/<span class="lp-user-item end-date-time">.*?<\/span>/s',
				function ( $matches ) use ( $replacements, &$index ) {
					if ( isset( $replacements[ $index ] ) ) {
						$replacement = $replacements[ $index ];
						$index++;
						return $replacement;
					}
					return $matches[0];
				},
				$html
			);
		}

		echo $html;
	}
}
