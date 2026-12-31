<?php
/**
 * Plugin Name: Custom LearnPress
 * Description: Plugin tùy chỉnh với LearnPress.
 * Version: 1.0.0
 * Author: Trần Minh
 * Text Domain: custom
 * Requires Plugins: learnpress
 */

defined( 'ABSPATH' ) || exit;

define( 'CUSTOM_LP_VERSION', '1.0.0' );
define( 'CUSTOM_LP_FILE', __FILE__ );
define( 'CUSTOM_LP_PATH', plugin_dir_path( __FILE__ ) );
define( 'CUSTOM_LP_URL', plugin_dir_url( __FILE__ ) );

/**
 * Chạy khi ACTIVE plugin
 */
register_activation_hook( __FILE__, 'custom_lp_activate' );
function custom_lp_activate() {
    if ( ! function_exists( 'is_plugin_active' ) ) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }

    // Kiểm tra LearnPress đã được cài và bật chưa
    if ( ! is_plugin_active( 'learnpress/learnpress.php' ) ) {
        deactivate_plugins( plugin_basename( __FILE__ ) );
        wp_die(
            'Plugin này cần LearnPress được cài đặt và kích hoạt trước.',
            'Lỗi kích hoạt',
            array( 'back_link' => true )
        );
    }

    add_option( 'custom_lp_version', CUSTOM_LP_VERSION );
}

/**
 * Chạy khi DEACTIVE plugin
 */
register_deactivation_hook( __FILE__, 'custom_lp_deactivate' );
function custom_lp_deactivate() {
    flush_rewrite_rules();
}

/**
 * Khởi chạy plugin sau khi tất cả plugin đã load
 */
add_action( 'plugins_loaded', 'custom_lp_init' );
function custom_lp_init() {
    if ( ! class_exists( 'LearnPress' ) ) {
        add_action( 'admin_notices', function () {
            echo '<div class="notice notice-error"><p>Plugin Custom LearnPress cần LearnPress để hoạt động.</p></div>';
        } );
        return;
    }


    require_once CUSTOM_LP_PATH . 'inc/enroll-phone.php';
    require_once CUSTOM_LP_PATH . 'inc/course-tab.php';
    require_once CUSTOM_LP_PATH . 'inc/change-icon.php';
    require_once CUSTOM_LP_PATH . 'inc/rename-buttom.php';
    require_once CUSTOM_LP_PATH . 'inc/certificate-phone.php';
    require_once CUSTOM_LP_PATH . 'inc/certificate-linkedin.php';
    require_once CUSTOM_LP_PATH . 'inc/custom-buy-now.php';
    require_once CUSTOM_LP_PATH . 'inc/elementor-widgets.php';
    require_once CUSTOM_LP_PATH . 'inc/save-info-finished-course.php';
    require_once CUSTOM_LP_PATH . 'inc/slug-tab-wishlist.php';
    require_once CUSTOM_LP_PATH . 'inc/change-icon-wishlist.php';
    require_once CUSTOM_LP_PATH . 'inc/max-user-enroll-course.php';
    require_once CUSTOM_LP_PATH . 'inc/course-enroll-notice.php';
    require_once CUSTOM_LP_PATH . 'inc/course-count-student.php';
    require_once CUSTOM_LP_PATH . 'inc/course-count-student-enroll.php';
    require_once CUSTOM_LP_PATH . 'inc/expiration-time-notice.php';
    require_once CUSTOM_LP_PATH . 'inc/quiz_notice.php';
    require_once CUSTOM_LP_PATH . 'inc/add-info-order-detail.php';
    require_once CUSTOM_LP_PATH . 'inc/add-info-order.php';
    require_once CUSTOM_LP_PATH . 'inc/question-review-lesson.php';
    require_once CUSTOM_LP_PATH . 'inc/woo-order-course-access.php';
    


    Custom_LP_Phone::instance();
    Custom_LP_Course_Tab::instance();
    Custom_LP_Change_Icon::instance();
    Custom_LP_Rename_Button::instance();
    Custom_LP_Certificate_Phone::instance();
    Custom_LP_Certificate_LinkedIn::instance();
    Custom_LP_Buy_Now::instance();
    Custom_LP_Elementor_Widgets::instance();
    Custom_LP_Save_Time_Finished_Coursse::instance();
    Custom_Slug_Wishlist::instance();
    Custom_LP_Wishlist::instance();
    Custom_Max_User_Enroll_Course::instance();
    Custom_LP_Course_Enroll_Notice::instance();
    Custom_LP_Course_Count_Student::instance();
    Custom_Count_Student_Enroll_Archive_Course::instance();
    Custom_LP_Expiration_Time_Notice::instance();
    Custom_Quiz_Notice::instance();
    Custom_Add_info_order_detail::instance();
    Custom_Add_Info_Order::instance();
    Custom_Question_Review_Lesson::instance();
    Custom_LP_Woo_Order_Course_Access::instance();

}