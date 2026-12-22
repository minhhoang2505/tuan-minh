<?php
defined( 'ABSPATH' ) || exit;

class Custom_LP_Certificate_LinkedIn {
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_filter( 'learnpress/certificate/settings', array( $this, 'add_linkedin_setting' ) );
		add_filter( 'learn-press/certificates/socials-share', array( $this, 'add_linkedin_share_button' ), 10, 2 );
	}

	public function add_linkedin_setting( $settings ) {
		$linkedin_field = array(
			'id'            => 'certificates[socials_linkedin]',
			'default'       => 'no',
			'type'          => 'checkbox',
			'checkboxgroup' => '',
			'desc'          => esc_html__( 'LinkedIn', 'learn-press-custom' ),
		);

		$updated = array();
		$inserted = false;

		foreach ( $settings as $field ) {
			$updated[] = $field;

			if ( isset( $field['id'] ) && 'certificates[socials_facebook]' === $field['id'] ) {
				$updated[] = $linkedin_field;
				$inserted  = true;
			}
		}

		if ( ! $inserted ) {
			$updated[] = $linkedin_field;
		}

		return $updated;
	}

	public function add_linkedin_share_button( $socials, $certificate ) {
		if ( 'yes' !== LearnPress::instance()->settings()->get( 'certificates.socials_linkedin', 'no' ) ) {
			return $socials;
		}

		$link  = 'https://www.linkedin.com/sharing/share-offsite/?url=';
		$label = esc_html__( 'Share LinkedIn', 'learn-press-custom' );
		$icon  = CUSTOM_LP_URL . 'assets/images/linkedin.svg';

		$linkedin_button = sprintf(
			'<a href="%1$s" class="social-linkedin-svg social-cert certificate-action__button" target="_blank" rel="noopener noreferrer" aria-label="%3$s"><img src="%2$s" alt="share-certificate-linkedin"><span class="certificate-action__label">%3$s</span></a>',
			esc_url( $link ),
			esc_url( $icon ),
			$label
		);

		$new_socials = array();
		$inserted    = false;

		foreach ( $socials as $item ) {
			if ( ! $inserted && false !== strpos( $item, 'social-share-link' ) ) {
				$new_socials[] = $linkedin_button;
				$inserted      = true;
			}
			$new_socials[] = $item;
		}

		if ( ! $inserted ) {
			$new_socials[] = $linkedin_button;
		}

		return $new_socials;
	}
}
