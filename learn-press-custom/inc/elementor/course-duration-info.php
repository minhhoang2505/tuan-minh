<?php

namespace Elementor;

defined( 'ABSPATH' ) || exit;

class Thim_Ekit_Widget_Course_Duration_Info extends Widget_Base {

	public function __construct( $data = array(), $args = null ) {
		parent::__construct( $data, $args );
	}

	public function get_name() {
		return 'thim-ekits-course-duration-info';
	}

	protected function is_dynamic_content(): bool {
		return true;
	}

	public function get_title() {
		return esc_html__( 'Course Duration Info', 'custom' );
	}

	public function get_icon() {
		return 'thim-eicon eicon-clock-o';
	}

	public function get_categories() {
		return array( \Thim_EL_Kit\Elementor::CATEGORY_SINGLE_COURSE );
	}

	public function get_keywords() {
		return array( 'course', 'duration', 'duration info', 'thim', 'learnpress' );
	}

	public function get_help_url() {
		return '';
	}

	protected function register_controls() {
		$this->start_controls_section(
			'section_content',
			array(
				'label' => esc_html__( 'Content', 'custom' ),
			)
		);

		$this->add_control(
			'icon',
			array(
				'label'       => esc_html__( 'Icon', 'custom' ),
				'type'        => Controls_Manager::ICONS,
				'skin'        => 'inline',
				'label_block' => false,
			)
		);

		$this->add_control(
			'label',
			array(
				'label'       => esc_html__( 'Label', 'custom' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'placeholder' => esc_html__( 'Duration:', 'custom' ),
			)
		);

		$this->add_control(
			'fallback_text',
			array(
				'label'       => esc_html__( 'Fallback Text', 'custom' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => '',
				'description' => esc_html__( 'Hiển thị nếu khóa học chưa nhập Duration Info (thim_course_duration). Để trống sẽ ẩn widget.', 'custom' ),
			)
		);

		$this->add_control(
			'html_tag',
			array(
				'label'   => esc_html__( 'HTML Tag', 'custom' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'div'  => 'div',
					'span' => 'span',
					'p'    => 'p',
					'h1'   => 'H1',
					'h2'   => 'H2',
					'h3'   => 'H3',
					'h4'   => 'H4',
					'h5'   => 'H5',
					'h6'   => 'H6',
				),
				'default' => 'div',
			)
		);

		$this->add_responsive_control(
			'align',
			array(
				'label'     => esc_html__( 'Alignment', 'custom' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => esc_html__( 'Left', 'custom' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'     => array(
						'title' => esc_html__( 'Center', 'custom' ),
						'icon'  => 'eicon-text-align-center',
					),
					'flex-end'   => array(
						'title' => esc_html__( 'Right', 'custom' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'default'   => '',
				'selectors' => array(
					'{{WRAPPER}} .thim-ekit-single-course__duration-info' => 'justify-content: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		$this->start_controls_section(
			'section_style',
			array(
				'label' => esc_html__( 'Style', 'custom' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_responsive_control(
			'item_gap',
			array(
				'label'      => esc_html__( 'Gap', 'custom' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array(
					'px' => array(
						'min' => 0,
						'max' => 50,
					),
				),
				'default'    => array(
					'size' => 6,
					'unit' => 'px',
				),
				'selectors'  => array(
					'{{WRAPPER}} .thim-ekit-single-course__duration-info' => 'display: flex; align-items: center; flex-wrap: wrap; gap: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'heading_icon',
			array(
				'label'     => esc_html__( 'Icon', 'custom' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'icon_color',
			array(
				'label'     => esc_html__( 'Color', 'custom' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .thim-ekit-single-course__duration-info__icon'     => 'color: {{VALUE}};',
					'{{WRAPPER}} .thim-ekit-single-course__duration-info__icon svg' => 'fill: {{VALUE}};',
				),
			)
		);

		$this->add_responsive_control(
			'icon_size',
			array(
				'label'      => esc_html__( 'Size', 'custom' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px', 'em', 'rem' ),
				'range'      => array(
					'px' => array(
						'min' => 8,
						'max' => 100,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .thim-ekit-single-course__duration-info__icon i'   => 'font-size: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .thim-ekit-single-course__duration-info__icon svg' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				),
			)
		);

		$this->add_control(
			'heading_label',
			array(
				'label'     => esc_html__( 'Label', 'custom' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'label_color',
			array(
				'label'     => esc_html__( 'Color', 'custom' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .thim-ekit-single-course__duration-info__label' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'label_typography',
				'selector' => '{{WRAPPER}} .thim-ekit-single-course__duration-info__label',
			)
		);

		$this->add_control(
			'heading_value',
			array(
				'label'     => esc_html__( 'Duration Info', 'custom' ),
				'type'      => Controls_Manager::HEADING,
				'separator' => 'before',
			)
		);

		$this->add_control(
			'value_color',
			array(
				'label'     => esc_html__( 'Color', 'custom' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .thim-ekit-single-course__duration-info__value' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'value_typography',
				'selector' => '{{WRAPPER}} .thim-ekit-single-course__duration-info__value',
			)
		);

		$this->end_controls_section();
	}

	public function render() {
		do_action( 'thim-ekit/modules/single-course/before-preview-query' );

		$settings  = $this->get_settings_for_display();
		$course    = function_exists( 'learn_press_get_course' ) ? learn_press_get_course() : null;
		$course_id = $course ? $course->get_id() : get_the_ID();

		// Duration Info is stored in 'thim_course_duration', distinct from LearnPress '_lp_duration'.
		$duration_info = $course_id ? get_post_meta( $course_id, 'thim_course_duration', true ) : '';

		if ( '' === $duration_info || null === $duration_info ) {
			if ( ! empty( $settings['fallback_text'] ) ) {
				$duration_info = $settings['fallback_text'];
			} elseif ( Plugin::$instance->editor->is_edit_mode() ) {
				$duration_info = esc_html__( 'Duration Info', 'custom' );
			} else {
				do_action( 'thim-ekit/modules/single-course/after-preview-query' );
				return;
			}
		}

		$tag = ! empty( $settings['html_tag'] ) ? $settings['html_tag'] : 'div';
		?>
		<<?php Utils::print_validated_html_tag( $tag ); ?> class="thim-ekit-single-course__duration-info">
			<?php if ( ! empty( $settings['icon']['value'] ) ) : ?>
				<span class="thim-ekit-single-course__duration-info__icon">
					<?php Icons_Manager::render_icon( $settings['icon'], array( 'aria-hidden' => 'true' ) ); ?>
				</span>
			<?php endif; ?>

			<?php if ( ! empty( $settings['label'] ) ) : ?>
				<span class="thim-ekit-single-course__duration-info__label">
					<?php echo esc_html( $settings['label'] ); ?>
				</span>
			<?php endif; ?>

			<span class="thim-ekit-single-course__duration-info__value">
				<?php echo esc_html( $duration_info ); ?>
			</span>
		</<?php Utils::print_validated_html_tag( $tag ); ?>>
		<?php

		do_action( 'thim-ekit/modules/single-course/after-preview-query' );
	}
}
