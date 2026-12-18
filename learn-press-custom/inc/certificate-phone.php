<?php
defined( 'ABSPATH' ) || exit;


class Custom_LP_Certificate_Phone {

	const FIELD_NAME      = 'phone';
	const PLACEHOLDER_KEY = 'STUDENT_PHONE';

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_filter( 'certificates/fields', array( $this, 'register_field' ) );
		add_action( 'init', array( $this, 'declare_layer_class' ), 20 );

		add_filter( 'learn-press/certificate/builder/inserter-elements/user', array( $this, 'register_builder_element' ) );
		add_filter( 'learn-press/certificate/available-placeholders', array( $this, 'register_placeholder' ) );
		add_filter( 'learn-press/certificate/builder/preview-fields', array( $this, 'register_preview_field' ) );
		add_filter( 'learn-press/certificate/text-replacements', array( $this, 'replace_placeholder' ), 10, 2 );
	}


	public function register_field( $fields ) {
		$fields[] = array(
			'name'  => self::FIELD_NAME,
			'icon'  => 'dashicons-phone',
			'title' => __( 'Phone Number', 'custom' ),
		);

		return $fields;
	}

	public function get_user_id( $data ) {
		if ( is_array( $data ) && ! empty( $data['user_id'] ) ) {
			return (int) $data['user_id'];
		}

		return get_current_user_id();
	}


	public function get_phone( $user_id ) {
		if ( ! $user_id ) {
			return '';
		}

		$meta_key = class_exists( 'Custom_LP_Phone' ) ? Custom_LP_Phone::META_KEY : 'billing_phone';

		return trim( (string) get_user_meta( (int) $user_id, $meta_key, true ) );
	}


	public function declare_layer_class() {
		if ( ! class_exists( 'LP_Certificate_Layer' ) || class_exists( 'LP_Certificate_Phone_Layer' ) ) {
			return;
		}

		require_once CUSTOM_LP_PATH . 'inc/class-lp-certificate-phone-layer.php';
	}


	public function register_builder_element( $items ) {
		if ( ! is_array( $items ) ) {
			$items = array();
		}

		$items['student_phone'] = array(
			'class'      => 'lp-cert-insert-student-phone',c:\Users\Dell\Local Sites\demo\app\public\wp-content\plugins\learn-press-custom\inc\certificate-linkedin.php
			'label'      => __( 'Phone Number', 'custom' ),
			'icon'       => 'dashicons dashicons-phone',
			'type_layer' => 'text-static',
		);

		return $items;
	}

	public function register_placeholder( $placeholders ) {
		if ( ! is_array( $placeholders ) ) {
			$placeholders = array();
		}

		foreach ( $placeholders as $item ) {
			if ( isset( $item['key'] ) && self::PLACEHOLDER_KEY === $item['key'] ) {
				return $placeholders;
			}
		}

		$placeholders[] = array(
			'key'   => self::PLACEHOLDER_KEY,
			'label' => __( 'Phone Number', 'custom' ),
		);

		return $placeholders;
	}


	public function register_preview_field( $fields ) {
		if ( ! is_array( $fields ) ) {
			$fields = array();
		}

		$fields['student_phone'] = array(
			'label'       => __( 'Phone Number', 'custom' ),
			'placeholder' => self::PLACEHOLDER_KEY,
			'value'       => '0901234567',
		);

		return $fields;
	}


	public function replace_placeholder( $replacements, $user_id ) {
		if ( ! is_array( $replacements ) ) {
			$replacements = array();
		}

		$replacements[ '[' . self::PLACEHOLDER_KEY . ']' ] = $this->format_phone_for_json( $this->get_phone( $user_id ) );

		return $replacements;
	}

	/**
	 * Prevent LP_Helper::json_encode() from stripping quotes off numeric phone strings (e.g. "0901234567").
	 *
	 * @param string $phone
	 *
	 * @return string
	 */
	public function format_phone_for_json( $phone ) {
		if ( '' !== $phone && preg_match( '/^[0-9]+[.,]?[0-9]?$/', $phone ) ) {
			return $phone . ' ';
		}

		return $phone;
	}
}