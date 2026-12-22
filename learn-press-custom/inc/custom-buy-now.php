<?php
defined( 'ABSPATH' ) || exit;

class Custom_LP_Buy_Now {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_filter( 'learn-press/lp-woo/html-btn-add-item-to-cart', array( $this, 'add_buy_now_button' ), 10, 4 );
		add_filter( 'learn-press/woo/add-item-to-cart', array( $this, 'empty_cart_for_buy_now' ), 99, 3 );
		add_filter( 'learn-press/woo/add-course-to-cart', array( $this, 'handle_buy_now_redirect' ) );
	}

	public function register_assets() {
		wp_register_style(
			'custom-lp-buy-now',
			CUSTOM_LP_URL . 'assets/css/custom-buy-now.css',
			array(),
			CUSTOM_LP_VERSION
		);

		wp_register_script(
			'custom-lp-buy-now',
			CUSTOM_LP_URL . 'assets/js/custom-buy-now.js',
			array( 'lp-woo-payment-js' ),
			CUSTOM_LP_VERSION,
			true
		);

		if ( function_exists( 'learn_press_is_course' ) && learn_press_is_course() ) {
			wp_enqueue_style( 'custom-lp-buy-now' );
			wp_enqueue_script( 'custom-lp-buy-now' );
		}
	}


	public function add_buy_now_button( $section, $item, $is_added_to_cart, $html_btn_cart ) {
		if ( empty( $item['id'] ) || empty( $item['type'] ) || ! function_exists( 'wc_get_checkout_url' ) ) {
			return $section;
		}

		wp_enqueue_style( 'custom-lp-buy-now' );
		wp_enqueue_script( 'custom-lp-buy-now' );

		$buy_now_html = sprintf(
			'<form name="form-buy-now-course" class="custom-lp-buy-now-form" method="post">'
			. '<button type="submit" class="lp-button custom-lp-btn-buy-now">%s</button>'
			. '<input type="hidden" name="item-id" value="%s"/>'
			. '<input type="hidden" name="item-type" value="%s"/>'
			. '<input type="hidden" name="buy-now" value="1"/>'
			. '</form>',
			esc_html__( 'Mua ngay', 'custom' ),
			esc_attr( $item['id'] ),
			esc_attr( $item['type'] )
		);

		$new_section = array();
		foreach ( $section as $key => $value ) {
			if ( 'wrapper' === $key ) {
				$new_section[ $key ] = '<div class="wrap-btn-add-course-to-cart custom-lp-has-buy-now">';
				continue;
			}

			if ( 'btn_cart' === $key ) {
				$new_section['btn_buy_now'] = $buy_now_html;
			}

			$new_section[ $key ] = $value;
		}

		if ( ! isset( $new_section['btn_buy_now'] ) ) {
			$new_section = array_merge( array( 'btn_buy_now' => $buy_now_html ), $new_section );
		}

		return $new_section;
	}

	public function empty_cart_for_buy_now( $can_add_to_cart, $item_id, $item_type ) {
		if ( ! $can_add_to_cart || empty( $_POST['buy_now'] ) ) {
			return $can_add_to_cart;
		}

		if ( function_exists( 'WC' ) && WC()->cart ) {
			WC()->cart->empty_cart();
		}

		return $can_add_to_cart;
	}

	public function handle_buy_now_redirect( $response ) {
		if ( empty( $_POST['buy_now'] ) || ! function_exists( 'wc_get_checkout_url' ) ) {
			return $response;
		}

		$item_id = isset( $_POST['item-id'] ) ? absint( $_POST['item-id'] ) : 0;

		if ( 'success' === $response->status ) {
			$response->data->redirect_to = wc_get_checkout_url();
		} elseif ( $item_id > 0 && class_exists( 'LP_WC_Hooks' ) && LP_WC_Hooks::instance()->is_added_in_cart( $item_id ) ) {
			$response->status            = 'success';
			$response->message           = '';
			$response->data->redirect_to = wc_get_checkout_url();
		}

		return $response;
	}
}
