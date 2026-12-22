<?php
defined( 'ABSPATH' ) || exit;

class Custom_LP_Phone {

	const META_KEY = 'billing_phone';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'register_form', array( $this, 'render_register_field' ) );
		add_filter( 'registration_errors', array( $this, 'validate_register' ), 10, 3 );
		add_action( 'user_register', array( $this, 'save_register' ) );

		add_action( 'learn-press/end-profile-basic-information-fields', array( $this, 'render_profile_field' ) );
		add_filter( 'learn-press/update-profile-basic-information-data', array( $this, 'save_profile' ) );

		add_filter( 'learn-press/user/can-enroll/course', array( $this, 'require_phone_to_enroll' ), 10, 3 );
		add_filter( 'learnpress/course/can-view-content', array( $this, 'require_phone_to_view' ), 10, 3 );
	}



	private function get_phone( $user_id ) {
		return trim( (string) get_user_meta( (int) $user_id, self::META_KEY, true ) );
	}

	private function get_posted_phone() {
		if ( ! isset( $_POST[ self::META_KEY ] ) ) {
			return '';
		}
		return trim( sanitize_text_field( wp_unslash( $_POST[ self::META_KEY ] ) ) );
	}

	private function is_valid_format( $phone ) {
		return (bool) preg_match( '/^[0-9+\-\s()]{9,13}$/', $phone );
	}

	private function user_can_access( $user_id ) {
		if ( ! $user_id || user_can( $user_id, 'manage_options' ) ) {
			return true;
		}
		return '' !== $this->get_phone( $user_id );
	}


	private function is_enroll_request() {
		$lp_ajax     = isset( $_REQUEST['lp-load-ajax'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['lp-load-ajax'] ) ) : '';
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';

		if ( in_array( $lp_ajax, array( 'user_enroll_course', 'user_purchase_course' ), true ) ) {
			return true;
		}

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST
			&& ( false !== strpos( $request_uri, 'enroll' ) || false !== strpos( $request_uri, 'purchase' ) ) ) {
			return true;
		}

		return wp_doing_ajax();
	}



	public function render_register_field() {
		?>
		<p class="register-phone">
			<input
				type="tel"
				name="billing_phone"
				id="billing_phone"
				placeholder="<?php esc_attr_e( 'Số điện thoại', 'learn-press-custom' ); ?>"
				value="<?php echo esc_attr( $this->get_posted_phone() ); ?>"
				required
			/>
		</p>
		<?php
	}

	public function validate_register( $errors, $sanitized_user_login, $user_email ) {
		if ( ! ( $errors instanceof WP_Error ) ) {
			$errors = new WP_Error();
		}

		$phone = $this->get_posted_phone();

		if ( '' === $phone ) {
			$errors->add( 'billing_phone_error', __( 'Vui lòng nhập số điện thoại.', 'learn-press-custom' ) );
		} elseif ( ! $this->is_valid_format( $phone ) ) {
			$errors->add( 'invalid_phone', __( 'Số điện thoại không hợp lệ.', 'learn-press-custom' ) );
		}

		return $errors;
	}

	public function save_register( $user_id ) {
		if ( isset( $_POST[ self::META_KEY ] ) ) {
			update_user_meta( $user_id, self::META_KEY, $this->get_posted_phone() );
		}
	}



	public function render_profile_field( $profile ) {
		$user  = $profile->get_user();
		$phone = $user ? $this->get_phone( $user->get_id() ) : '';
		?>
		<li class="form-field form-field__phone form-field__50">
			<label for="billing_phone"><?php esc_html_e( 'Số điện thoại', 'learn-press-custom' ); ?></label>
			<div class="form-field-input">
				<input
					type="tel"
					name="billing_phone"
					id="billing_phone"
					value="<?php echo esc_attr( $phone ); ?>"
					class="regular-text"
				>
			</div>
		</li>
		<script>
		(function () {
			var emailInput = document.getElementById('account_email');
			var phoneInput = document.getElementById('billing_phone');
			if (!emailInput || !phoneInput) {
				return;
			}
			var emailField = emailInput.closest('li.form-field');
			var phoneField = phoneInput.closest('li.form-field');
			if (emailField && phoneField && emailField.parentNode) {
				emailField.parentNode.insertBefore(phoneField, emailField.nextSibling);
			}
		})();
		</script>
		<?php
	}

	public function save_profile( $update_data ) {
		if ( isset( $_POST[ self::META_KEY ] ) && ! empty( $update_data['ID'] ) ) {
			update_user_meta( (int) $update_data['ID'], self::META_KEY, $this->get_posted_phone() );
		}
		return $update_data;
	}


	public function require_phone_to_enroll( $can_enroll, $course_model, $user_model ) {
		if ( $can_enroll instanceof WP_Error || ! $this->is_enroll_request() ) {
			return $can_enroll;
		}

		$user_id = ( $user_model instanceof \LearnPress\Models\UserModel )
			? $user_model->get_id()
			: get_current_user_id();

		if ( ! $this->user_can_access( $user_id ) ) {
			return new WP_Error(
				'missing_phone',
				__( 'Bạn cần cập nhật số điện thoại trong phần Cài đặt tài khoản trước khi tham gia khóa học.', 'learn-press-custom' )
			);
		}

		return $can_enroll;
	}

	public function require_phone_to_view( $view, $user_id, $course ) {
		if ( ! $view->flag ) {
			return $view;
		}

		if ( ! $this->user_can_access( (int) $user_id ) ) {
			$view->flag    = false;
			$view->key     = 'missing_phone';
			$view->message = __( 'Bạn cần cập nhật số điện thoại trong phần Cài đặt tài khoản trước khi học khóa học này.', 'learn-press-custom' );
		}

		return $view;
	}
}