<?php
defined( 'ABSPATH' ) || exit;

use LearnPress\Models\CourseModel;
use LearnPress\Models\UserItems\UserCourseModel;
use LearnPress\WooPayment\LPWooOrderHandler;
use LearnPress\WooPayment\WooGateway;

class Custom_LP_Woo_Order_Course_Access {

	private static $instance = null;

	private $profile_course_list_args = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ) );
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'render_order_courses_access' ), 15, 1 );
		add_action( 'learn_press_before_template_part', array( $this, 'start_profile_course_list_buffer' ), 20, 4 );
		add_action( 'learn_press_after_template_part', array( $this, 'add_learn_button_to_profile_course_list' ), 20, 4 );
	}

	public function enqueue_styles() {
		$is_wc_order_page = function_exists( 'is_wc_endpoint_url' ) && ( is_wc_endpoint_url( 'order-received' ) || is_wc_endpoint_url( 'view-order' ) );
		$is_lp_profile    = function_exists( 'learn_press_is_profile' ) && learn_press_is_profile();

		if ( ! $is_wc_order_page && ! $is_lp_profile ) {
			return;
		}

		wp_enqueue_style(
			'custom-lp-woo-order-course-access',
			CUSTOM_LP_URL . 'assets/css/woo-order-course-access.css',
			array(),
			CUSTOM_LP_VERSION
		);
	}

	private function get_course_ids_from_wc_order( $wc_order ): array {
		if ( ! $wc_order instanceof WC_Order ) {
			return array();
		}

		$course_ids = array();
		$course_cpt = defined( 'LP_COURSE_CPT' ) ? LP_COURSE_CPT : 'lp_course';

		foreach ( $wc_order->get_items() as $item ) {
			if ( class_exists( LPWooOrderHandler::class ) ) {
				$assigned_ids = LPWooOrderHandler::get_course_ids_of_order_item( $item );
				if ( ! empty( $assigned_ids ) ) {
					foreach ( $assigned_ids as $cid ) {
						$cid = absint( $cid );
						if ( $cid > 0 && $course_cpt === get_post_type( $cid ) ) {
							$course_ids[] = $cid;
						}
					}
				}
			}

			if ( $item instanceof WC_Order_Item_Product ) {
				$product_id = absint( $item->get_product_id() );
				if ( $product_id > 0 && $course_cpt === get_post_type( $product_id ) ) {
					$course_ids[] = $product_id;
				}
			}
		}

		if ( empty( $course_ids ) && class_exists( LPWooOrderHandler::class ) ) {
			$lp_order_id = absint( $wc_order->get_meta( LPWooOrderHandler::$KEY_META_ID ) );
			$lp_order    = $lp_order_id ? learn_press_get_order( $lp_order_id ) : false;
			if ( $lp_order instanceof LP_Order ) {
				foreach ( $lp_order->get_items() as $lp_item ) {
					$cid = isset( $lp_item['item_id'] ) ? absint( $lp_item['item_id'] ) : 0;
					if ( $cid > 0 && $course_cpt === get_post_type( $cid ) ) {
						$course_ids[] = $cid;
					}
				}
			}
		}

		return array_values( array_unique( $course_ids ) );
	}

	private function get_course_learn_url( CourseModel $course_model, int $user_id ): string {
		if ( $user_id > 0 && class_exists( UserCourseModel::class ) ) {
			$user_course = UserCourseModel::find( $user_id, $course_model->get_id(), true );
			if ( $user_course instanceof UserCourseModel ) {
				$item_continue = $user_course->get_item_continue();
				if ( ! empty( $item_continue ) && ! empty( $item_continue->ID ) ) {
					$item_link = $course_model->get_item_link( (int) $item_continue->ID );
					if ( ! empty( $item_link ) ) {
						return $item_link;
					}
				}
			}
		}

		return $course_model->get_permalink();
	}

	private function is_unpaid_offline_order( WC_Order $wc_order ): bool {
		$offline_methods = array( 'cod', 'bacs', 'cheque' );

		return in_array( $wc_order->get_payment_method(), $offline_methods, true )
			&& ! $wc_order->has_status( 'completed' );
	}

	private function is_order_unlocked_for_courses( WC_Order $wc_order ): bool {
		if ( $this->is_unpaid_offline_order( $wc_order ) ) {
			return false;
		}

		if ( $wc_order->has_status( 'completed' ) ) {
			return true;
		}

		if ( class_exists( LPWooOrderHandler::class ) ) {
			$lp_order_id = absint( $wc_order->get_meta( LPWooOrderHandler::$KEY_META_ID ) );
			$lp_order    = $lp_order_id ? learn_press_get_order( $lp_order_id ) : false;
			if ( $lp_order instanceof LP_Order && $lp_order->is_completed() ) {
				return true;
			}
		}

		if ( class_exists( WooGateway::class ) && 'completed' === WooGateway::get_lp_status_from_wc_status( $wc_order->get_status() ) ) {
			return true;
		}

		return false;
	}

	private function is_course_unlocked( WC_Order $wc_order, int $course_id, int $user_id ): bool {
		if ( $this->is_unpaid_offline_order( $wc_order ) ) {
			return false;
		}

		if ( $this->is_order_unlocked_for_courses( $wc_order ) ) {
			return true;
		}

		if ( $user_id > 0 && class_exists( UserCourseModel::class ) ) {
			$user_course = UserCourseModel::find( $user_id, $course_id, true );
			if ( $user_course instanceof UserCourseModel && $user_course->has_enrolled_or_finished() ) {
				return true;
			}
		}

		return false;
	}

	public function render_order_courses_access( $wc_order ) {
		if ( ! $wc_order instanceof WC_Order ) {
			return;
		}

		if ( $wc_order->has_status( array( 'cancelled', 'refunded', 'failed' ) ) ) {
			return;
		}

		$course_ids = $this->get_course_ids_from_wc_order( $wc_order );
		if ( empty( $course_ids ) ) {
			return;
		}

		$user_id = absint( $wc_order->get_customer_id() );
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}
		?>
		<section class="custom-lp-woo-order-courses">
			<h2 class="woocommerce-order-details__title">
				<?php esc_html_e( 'Khóa học trong đơn hàng', 'learn-press-custom' ); ?>
			</h2>
			<ul class="custom-lp-woo-order-courses__list">
				<?php
				foreach ( $course_ids as $course_id ) :
					$course_model = class_exists( CourseModel::class ) ? CourseModel::find( $course_id, true ) : null;
					$course_title = $course_model instanceof CourseModel ? $course_model->get_title() : get_the_title( $course_id );
					if ( '' === $course_title ) {
						continue;
					}

					$is_unlocked = $this->is_course_unlocked( $wc_order, $course_id, $user_id );
					?>
					<li class="custom-lp-woo-order-courses__item">
						<span class="custom-lp-woo-order-courses__name">
							<?php echo esc_html( $course_title ); ?>
						</span>

						<?php if ( $is_unlocked ) : ?>
							<?php
							$learn_url = $course_model instanceof CourseModel
								? $this->get_course_learn_url( $course_model, $user_id )
								: get_permalink( $course_id );
							?>
							<a href="<?php echo esc_url( $learn_url ); ?>" class="button lp-button custom-lp-btn-learn-now">
								<?php esc_html_e( 'Vào học ngay', 'learn-press-custom' ); ?>
							</a>
						<?php else : ?>
							<span class="custom-lp-woo-order-courses__pending-note">
								<?php esc_html_e( 'Course sẽ mở khi order hoàn thành', 'learn-press-custom' ); ?>
							</span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php
	}

	private function is_profile_course_list_template( $template_name ): bool {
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
	public function add_learn_button_to_profile_course_list( $template_name, $template_path, $located, $args ) {
		if ( ! $this->is_profile_course_list_template( $template_name ) || null === $this->profile_course_list_args ) {
			return;
		}

		$html                           = ob_get_clean();
		$saved_args                     = $this->profile_course_list_args;
		$this->profile_course_list_args = null;

		if (
			empty( $saved_args['user'] )
			|| empty( $saved_args['course_ids'] )
			|| ! is_array( $saved_args['course_ids'] )
			|| ! class_exists( CourseModel::class )
			|| ! class_exists( UserCourseModel::class )
		) {
			echo $html;
			return;
		}

		$user       = $saved_args['user'];
		$user_id    = (int) $user->get_id();
		$course_ids = array_values( array_filter( array_map( 'absint', $saved_args['course_ids'] ) ) );

		$action_cells = array();
		foreach ( $course_ids as $course_id ) {
			$course_model = CourseModel::find( $course_id, true );
			if ( ! $course_model ) {
				continue;
			}

			$user_course = UserCourseModel::find( $user_id, $course_id, true );
			if ( ! $user_course ) {
				continue;
			}

			if ( ! $user_course->has_finished() ) {
				$learn_url      = $this->get_course_learn_url( $course_model, $user_id );
				$action_cells[] = sprintf(
					'<td class="custom-lp-profile-course-action"><a href="%s" class="lp-button custom-lp-btn-learn">%s</a></td>',
					esc_url( $learn_url ),
					esc_html__( 'Vào học', 'learn-press-custom' )
				);
			} else {
				$action_cells[] = '<td class="custom-lp-profile-course-action"></td>';
			}
		}

		if ( empty( $action_cells ) ) {
			echo $html;
			return;
		}

		$html = preg_replace(
			'/(<tr class="lp_profile_course_progress__item lp_profile_course_progress__header">.*?)(<\/tr>)/s',
			'$1<th>' . esc_html__( 'Hành động', 'learn-press-custom' ) . '</th>$2',
			$html,
			1
		);

		$index = 0;
		$html  = preg_replace_callback(
			'/<tr class="lp_profile_course_progress__item">(.*?)<\/tr>/s',
			function ( $matches ) use ( $action_cells, &$index ) {
				if ( isset( $action_cells[ $index ] ) ) {
					$cell = $action_cells[ $index ];
					$index++;
					return '<tr class="lp_profile_course_progress__item">' . $matches[1] . $cell . '</tr>';
				}
				return $matches[0];
			},
			$html
		);

		echo $html;
	}
}
