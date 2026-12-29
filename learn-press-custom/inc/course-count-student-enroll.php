<?php
defined('ABSPATH') || exit;

use LearnPress\Models\CourseModel;

class Custom_Count_Student_Enroll_Archive_Course {
    private static $instance;

    private $target_themes = array(
        'eduma',
        'twentytwentyfive',
        'twentytwentyone',
    );

    public static function instance() {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        add_filter( 'learn-press/layout/list-courses/item/meta-data', array( $this, 'render_number_student_enroll_course' ), 20, 3 );
        add_filter( 'learn-press/layout/list-courses/item/section/bottom/end', array( $this, 'render_eduma_number_student_enroll_course' ), 30, 3 );
        add_filter( 'render_block', array( $this, 'render_number_student_enroll_course_twenty_twenty_five' ), 10, 3 );
    }

    private function is_target_theme(): bool {
        $stylesheet = function_exists( 'get_stylesheet' ) ? get_stylesheet() : '';
        $template   = function_exists( 'get_template' ) ? get_template() : '';

        return in_array( $stylesheet, $this->target_themes, true )
            || in_array( $template, $this->target_themes, true );
    }

    private function get_real_student_count( $course ): int {
        if ( $course instanceof LP_Course && class_exists( CourseModel::class ) ) {
            $course = CourseModel::find( $course->get_id(), true );
        }

        if ( ! is_object( $course ) ) {
            return 0;
        }

        if ( method_exists( $course, 'count_students' ) ) {
            return absint( $course->count_students( false ) );
        }

        if ( method_exists( $course, 'get_total_user_enrolled_or_purchased' ) ) {
            return absint( $course->get_total_user_enrolled_or_purchased() );
        }

        return 0;
    }

    private function get_archive_student_enroll_html( $course ): string {
        $count = $this->get_real_student_count( $course );
        $text  = ( $count > 0 )
            ? sprintf(
                esc_html__( 'Có %d học sinh tham gia', 'learn-press-custom' ),
                $count
            )
            : esc_html__( 'Chưa có học sinh tham gia', 'learn-press-custom' );

        return sprintf( '<span class="lp-course-student-enroll">%s</span>', $text );
    }

    public function render_number_student_enroll_course( $meta_data, $course, $settings ) {
        if ( ! $this->is_target_theme() || ! is_array( $meta_data ) || ! is_object( $course ) ) {
            return $meta_data;
        }

        $meta_data['student_enroll'] = $this->get_archive_student_enroll_html( $course );

        return $meta_data;
    }

    public function render_eduma_number_student_enroll_course( $section, $course, $settings ) {
        if ( ! $this->is_target_theme() || ! is_array( $section ) || ! is_object( $course ) ) {
            return $section;
        }

        if ( ! isset( $section['student'] ) && ! isset( $section['info_offline'] ) ) {
            return $section;
        }

        $wrapped_enroll = sprintf(
            '<div class="course-student-enroll">%s</div>',
            $this->get_archive_student_enroll_html( $course )
        );
        $new_section    = array();
        $inserted       = false;

        foreach ( $section as $key => $value ) {
            $new_section[ $key ] = $value;
            if ( ! $inserted && in_array( $key, array( 'student', 'info_offline' ), true ) ) {
                $new_section['student_enroll'] = $wrapped_enroll;
                $inserted                      = true;
            }
        }

        return $new_section;
    }

    public function render_number_student_enroll_course_twenty_twenty_five( $block_content, $block, $instance = null ) {
        if ( ! $this->is_target_theme() || ! is_array( $block ) || empty( $block['blockName'] ) || 'learnpress/course-student' !== $block['blockName'] ) {
            return $block_content;
        }

        if ( ! function_exists( 'learn_press_is_course_archive' ) || ! learn_press_is_course_archive() ) {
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

        return $block_content . sprintf(
            '<div class="info-meta-item info-meta-student-enroll">%s</div>',
            $this->get_archive_student_enroll_html( $course )
        );
    }
}
