<?php
defined('ABSPATH') || exit;

use LearnPress\Models\CourseModel;
use LearnPress\Models\CoursePostModel;
use LearnPress\Models\UserItems\UserCourseModel;
use LearnPress\Models\UserModel;

class Custom_Max_User_Enroll_Course
{

	private static $instance = null;

	public static function instance()
	{
		if (null === self::$instance) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct()
	{
		add_filter('learn-press/user/can-enroll/course', array($this, 'check_max_enroll'), 10, 3);
		add_filter('learn-press/course/html-button-enroll', array($this, 'render_button_slots'), 20, 3);
		add_filter('learn-press/course/html-button-purchase', array($this, 'render_button_slots'), 20, 3);
		add_filter('learn-press/layout/list-courses/item/meta-data', array($this, 'render_archive_course_slot'), 20, 3);
		add_filter('learn-press/layout/list-courses/item/section/bottom/end', array($this, 'render_eduma_archive_course_slot'), 30, 3);
		add_filter('learn-press/layout/list-courses/item/section/bottom/end', array($this, 'disable_archive_full_button'), 20, 3);
		add_filter('elementor/widget/render_content', array($this, 'render_elementor_course_slots'), 2, 2);
		add_filter('render_block', array($this, 'render_twenty_twenty_five_archive_course_slot'), 20, 3);
		add_filter('render_block', array($this, 'disable_twenty_twenty_five_archive_full_button'), 20, 3);
		add_filter('render_block', array($this, 'disable_twenty_twenty_five_single_full_button'), 20, 3);
		add_action('template_redirect', array($this, 'block_direct_enroll_link'));
	}

	private function get_max_students(CourseModel $course_model): int
	{
		return (int) $course_model->get_meta_value_by_key(CoursePostModel::META_KEY_MAX_STUDENTS, 0);
	}

	private function get_remaining_slots(CourseModel $course_model): int
	{
		$max_students = $this->get_max_students($course_model);
		if ($max_students <= 0) {
			return 0;
		}

		$enrolled = $course_model->get_total_user_enrolled_or_purchased();
		return max(0, $max_students - $enrolled);
	}

	private function is_user_already_enrolled(CourseModel $course_model, $user_model): bool
	{
		$user_id = ($user_model instanceof UserModel) ? $user_model->get_id() : get_current_user_id();
		if ($user_id <= 0) {
			return false;
		}

		$user_course = UserCourseModel::find($user_id, $course_model->get_id(), true);
		return $user_course instanceof UserCourseModel && $user_course->has_enrolled_or_finished();
	}

	private function insert_slots_before_key(array $section, int $remaining, array $target_keys): array
	{
		$slots_html  = sprintf(
			'<p class="lp-course-slots-remaining">%s</p>',
			sprintf(esc_html__('Còn %d chỗ', 'learn-press-custom'), $remaining)
		);
		$new_section = array();
		$inserted    = false;

		foreach ($section as $key => $value) {
			if (! $inserted && in_array($key, $target_keys, true) && ! empty($value)) {
				$new_section['slots_remaining'] = $slots_html;
				$inserted                       = true;
			}
			$new_section[$key] = $value;
		}

		return $new_section;
	}
	public function check_max_enroll($can_enroll, $course_model, $user_model)
	{
		if (! ($course_model instanceof CourseModel)) {
			return $can_enroll;
		}

		$max_students = $this->get_max_students($course_model);
		if ($max_students <= 0) {
			return $can_enroll;
		}

		if ($this->get_remaining_slots($course_model) <= 0) {
			if ($can_enroll instanceof WP_Error && in_array($can_enroll->get_error_code(), array('course_is_enrolled', 'course_is_finished', 'course_can_retry'), true)) {
				return $can_enroll;
			}

			if ($this->is_user_already_enrolled($course_model, $user_model)) {
				return $can_enroll;
			}

			return new WP_Error(
				'course_out_of_stock',
				__('Course đã đủ user', 'learn-press-custom')
			);
		}

		return $can_enroll;
	}

	public function render_button_slots($section, $course_model, $user_model)
	{
		if (! ($course_model instanceof CourseModel) || ! is_array($section)) {
			return $section;
		}

		$max_students = $this->get_max_students($course_model);
		if ($max_students <= 0) {
			return $section;
		}

		$remaining = $this->get_remaining_slots($course_model);

		if ($remaining > 0) {
			if (! empty($section['button_add_to_cart']) || ! empty($section['message_buy_via_product'])) {
				return $this->insert_slots_before_key($section, $remaining, array('button_add_to_cart', 'message_buy_via_product'));
			}

			if (! empty($section['btn']) && (false !== strpos($section['btn'], 'button-enroll-course') || false !== strpos($section['btn'], 'button-purchase-course'))) {
				return $this->insert_slots_before_key($section, $remaining, array('btn'));
			}

			return $section;
		}

		if ($this->is_user_already_enrolled($course_model, $user_model)) {
			return $section;
		}

		$filter = current_filter();
		if (! in_array($filter, array('learn-press/course/html-button-enroll', 'learn-press/course/html-button-purchase'), true)) {
			return $section;
		}

		$is_purchase  = ('learn-press/course/html-button-purchase' === $filter);
		$wrapper_cls  = $is_purchase ? 'purchase-course purchase-course-full' : 'enroll-course enroll-course-full';
		$btn_cls      = $is_purchase ? 'button-purchase-course' : 'button-enroll-course';
		$btn_text     = $is_purchase
			? apply_filters('learn-press/purchase-course-button-text', __('Buy Now', 'learnpress'))
			: apply_filters('learn-press/enroll-course-button-text', __('Start Now', 'learnpress'));
		$message_html = sprintf(
			'<p class="lp-course-full-message">%s</p>',
			esc_html__('Course đã đủ user', 'learn-press-custom')
		);
		$disabled_btn = sprintf(
			'<button type="button" class="lp-button %s" disabled="disabled" aria-disabled="true" style="opacity:0.6;cursor:not-allowed;">%s</button>',
			esc_attr($btn_cls),
			esc_html($btn_text)
		);

		return array(
			'form'         => sprintf('<div class="%s">', esc_attr($wrapper_cls)),
			'full_message' => $message_html,
			'btn'          => $disabled_btn,
			'form_end'     => '</div>',
		);
	}


	private function get_archive_slot_html(CourseModel $course_model): string
	{
		$max_students = $this->get_max_students($course_model);
		if ($max_students <= 0) {
			return '';
		}

		$remaining  = $this->get_remaining_slots($course_model);
		$slot_text  = ($remaining > 0)
			? sprintf(esc_html__('Còn %d chỗ', 'learn-press-custom'), $remaining)
			: esc_html__('Course đã đủ user', 'learn-press-custom');
		$slot_class = ($remaining > 0) ? 'lp-course-slots-remaining' : 'lp-course-full-message';

		return sprintf('<span class="%s">%s</span>', esc_attr($slot_class), $slot_text);
	}

	public function render_archive_course_slot($meta_data, $course, $settings)
	{
		if (! is_array($meta_data) || ! ($course instanceof CourseModel)) {
			return $meta_data;
		}

		$slot_html = $this->get_archive_slot_html($course);
		if ('' === $slot_html) {
			return $meta_data;
		}

		$new_meta = array();
		$inserted = false;
		foreach ($meta_data as $key => $value) {
			$new_meta[$key] = $value;
			if ('level' === $key) {
				$new_meta['slots'] = $slot_html;
				$inserted          = true;
			}
		}

		if (! $inserted) {
			$new_meta['slots'] = $slot_html;
		}

		return $new_meta;
	}

	public function render_eduma_archive_course_slot($section, $course, $settings)
	{
		if (! is_array($section) || ! ($course instanceof CourseModel)) {
			return $section;
		}

		if (! isset($section['student']) && ! isset($section['info_offline'])) {
			return $section;
		}

		$slot_html = $this->get_archive_slot_html($course);
		if ('' === $slot_html) {
			return $section;
		}

		$wrapped_slot = sprintf('<div class="course-slots">%s</div>', $slot_html);
		$new_section  = array();
		$inserted     = false;

		foreach ($section as $key => $value) {
			$new_section[$key] = $value;
			if (! $inserted && in_array($key, array('student', 'info_offline'), true)) {
				$new_section['slots'] = $wrapped_slot;
				$inserted             = true;
			}
		}

		return $new_section;
	}


	public function render_elementor_course_slots($content, $widget)
	{
		if (! is_object($widget) || ! method_exists($widget, 'get_name')) {
			return $content;
		}
		$course    = function_exists('learn_press_get_course') ? learn_press_get_course() : false;
		$course_id = $course ? $course->get_id() : get_the_ID();
		if (! $course_id || LP_COURSE_CPT !== get_post_type($course_id)) {
			return $content;
		}

		$course_model = CourseModel::find($course_id, true);
		if (! ($course_model instanceof CourseModel)) {
			return $content;
		}

		$max_students = $this->get_max_students($course_model);
		if ($max_students <= 0) {
			return $content;
		}

		$widget_name = $widget->get_name();
		$remaining   = $this->get_remaining_slots($course_model);

		if (in_array($widget_name, array('thim-loop-course-meta', 'thim-ekits-course-meta'), true)) {
			if (false === strpos($content, 'thim-ekit-single-course__meta__level')) {
				return $content;
			}

			$slot_text  = ($remaining > 0)
				? sprintf(esc_html__('Còn %d chỗ', 'learn-press-custom'), $remaining)
				: esc_html__('Course đã đủ user', 'learn-press-custom');
			$slot_class = ($remaining > 0) ? 'lp-course-slots-remaining' : 'lp-course-full-message';
			$slot_html  = sprintf(
				'<div class="thim-ekit-single-course__meta__slots %s" style="margin-top:4px;"><span class="value">%s</span></div>',
				esc_attr($slot_class),
				$slot_text
			);

			return $content . $slot_html;
		}

		if ($remaining <= 0 && ! $this->is_user_already_enrolled($course_model, false)) {
			$is_register_btn = ('thim-loop-course-buttons' === $widget_name)
				|| ('button' === $widget_name && false !== strpos($content, get_permalink($course_id)));

			if ($is_register_btn) {
				$content = preg_replace('/\shref=(["\']).*?\1/i', '', $content);
				$content = preg_replace(
					'/(<a\b[^>]*class=(["\'])[^"\']*elementor-button[^"\']*\2)/i',
					'$1 aria-disabled="true" tabindex="-1" style="pointer-events:none;opacity:0.6;cursor:not-allowed;"',
					$content
				);
				$content = preg_replace(
					'/(<button\b)/i',
					'$1 disabled="disabled" aria-disabled="true" style="opacity:0.6;cursor:not-allowed;"',
					$content
				);
			}
		}

		return $content;
	}



	private function append_inline_style(string $tag, string $extra_style): string
	{
		if (preg_match('/\sstyle=(["\'])(.*?)\1/i', $tag, $matches)) {
			$existing = rtrim(trim($matches[2]), ';');
			$merged   = ('' !== $existing) ? $existing . ';' . $extra_style : $extra_style;
			return preg_replace('/\sstyle=(["\']).*?\1/i', ' style="' . esc_attr($merged) . '"', $tag, 1);
		}

		return preg_replace('/^(<[a-z]+)/i', '$1 style="' . esc_attr($extra_style) . '"', $tag, 1);
	}

	private function disable_html_buttons(string $html): string
	{
		$has_anchor = (false !== stripos($html, '<a'));

		$html = preg_replace('/\shref=(["\']).*?\1/i', '', $html);
		$html = preg_replace_callback(
			'/<a\b[^>]*>/i',
			function ($matches) {
				$tag = $matches[0];
				if (false === stripos($tag, 'aria-disabled=')) {
					$tag = preg_replace('/^(<a\b)/i', '$1 aria-disabled="true"', $tag, 1);
				}
				if (false === stripos($tag, 'tabindex=')) {
					$tag = preg_replace('/^(<a\b)/i', '$1 tabindex="-1"', $tag, 1);
				}
				return $this->append_inline_style($tag, 'pointer-events:none;opacity:0.6;cursor:not-allowed;');
			},
			$html
		);

		$html      = preg_replace('/\stype=(["\'])submit\1/i', ' type="button"', $html);
		$btn_style = $has_anchor ? 'cursor:not-allowed;' : 'opacity:0.6;cursor:not-allowed;';
		$html      = preg_replace_callback(
			'/<button\b[^>]*>/i',
			function ($matches) use ($btn_style) {
				$tag = $matches[0];
				if (false === stripos($tag, 'disabled=')) {
					$tag = preg_replace('/^(<button\b)/i', '$1 disabled="disabled"', $tag, 1);
				}
				if (false === stripos($tag, 'aria-disabled=')) {
					$tag = preg_replace('/^(<button\b)/i', '$1 aria-disabled="true"', $tag, 1);
				}
				return $this->append_inline_style($tag, $btn_style);
			},
			$html
		);

		return $html;
	}

	public function disable_archive_full_button($section, $course, $settings)
	{
		if (! is_array($section) || ! ($course instanceof CourseModel) || empty($section['btn_read_more'])) {
			return $section;
		}

		if (
			$this->get_max_students($course) > 0
			&& $this->get_remaining_slots($course) <= 0
			&& ! $this->is_user_already_enrolled($course, false)
		) {
			$section['btn_read_more'] = $this->disable_html_buttons($section['btn_read_more']);
		}

		return $section;
	}


	public function render_twenty_twenty_five_archive_course_slot($block_content, $block, $instance)
	{
		if (! is_array($block) || empty($block['blockName']) || 'learnpress/course-student' !== $block['blockName']) {
			return $block_content;
		}

		if (is_singular(LP_COURSE_CPT)) {
			return $block_content;
		}

		$course_model = (is_object($instance) && isset($instance->context['courseModel']))
			? $instance->context['courseModel']
			: null;

		if (! ($course_model instanceof CourseModel)) {
			$course_id    = get_the_ID();
			$course_model = ($course_id && LP_COURSE_CPT === get_post_type($course_id))
				? CourseModel::find($course_id, true)
				: null;
		}

		if (! ($course_model instanceof CourseModel)) {
			return $block_content;
		}

		$slot_html = $this->get_archive_slot_html($course_model);
		if ('' === $slot_html) {
			return $block_content;
		}

		return $block_content . sprintf('<div class="info-meta-item info-meta-slots">%s</div>', $slot_html);
	}

	public function disable_twenty_twenty_five_archive_full_button($block_content, $block, $instance)
	{
		if (! is_array($block) || empty($block['blockName']) || 'learnpress/course-button-read-more' !== $block['blockName']) {
			return $block_content;
		}

		if (is_singular(LP_COURSE_CPT)) {
			return $block_content;
		}

		$course_model = (is_object($instance) && isset($instance->context['courseModel']))
			? $instance->context['courseModel']
			: null;

		if (! ($course_model instanceof CourseModel)) {
			$course_id    = get_the_ID();
			$course_model = ($course_id && LP_COURSE_CPT === get_post_type($course_id))
				? CourseModel::find($course_id, true)
				: null;
		}

		if (! ($course_model instanceof CourseModel)) {
			return $block_content;
		}

		if (
			$this->get_max_students($course_model) > 0
			&& $this->get_remaining_slots($course_model) <= 0
			&& ! $this->is_user_already_enrolled($course_model, false)
		) {
			return $this->disable_html_buttons($block_content);
		}

		return $block_content;
	}

	public function disable_twenty_twenty_five_single_full_button($block_content, $block, $instance)
	{
		if (! is_array($block) || empty($block['blockName']) || 'learnpress/course-button' !== $block['blockName']) {
			return $block_content;
		}

		$course_model = (is_object($instance) && isset($instance->context['courseModel']))
			? $instance->context['courseModel']
			: null;

		if (! ($course_model instanceof CourseModel)) {
			$course_id    = get_the_ID();
			$course_model = ($course_id && LP_COURSE_CPT === get_post_type($course_id))
				? CourseModel::find($course_id, true)
				: null;
		}

		if (! ($course_model instanceof CourseModel)) {
			return $block_content;
		}

		if (
			$this->get_max_students($course_model) > 0
			&& $this->get_remaining_slots($course_model) <= 0
			&& ! $this->is_user_already_enrolled($course_model, false)
		) {
			$block_content = preg_replace('/\sstyle=(["\'])opacity:0\.6;cursor:not-allowed;\1/i', '', $block_content);
			return $this->disable_html_buttons($block_content);
		}

		return $block_content;
	}

	public function block_direct_enroll_link()
	{
		if (wp_doing_ajax() || ! isset($_REQUEST['enroll-course'])) {
			return;
		}
		$course_id = absint($_REQUEST['enroll-course']);
		if ($course_id <= 0) {
			return;
		}
		$course_model = CourseModel::find($course_id, true);
		if (! ($course_model instanceof CourseModel)) {
			return;
		}

		$max_students = $this->get_max_students($course_model);
		if ($max_students <= 0) {
			return;
		}

		if ($this->get_remaining_slots($course_model) <= 0 && ! $this->is_user_already_enrolled($course_model, false)) {
			wp_die(
				esc_html__('Course đã đủ user', 'learn-press-custom'),
				esc_html__('Thông báo', 'learn- press-custom'),
				array(
					'response'  => 403,
					'back_link' => true,
				)
			);
		}
	}
}
