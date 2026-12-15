<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'LP_Certificate_Layer' ) || class_exists( 'LP_Certificate_Phone_Layer' ) ) {
	return;
}

class LP_Certificate_Phone_Layer extends LP_Certificate_Layer {

	public function apply( $data ) {
		if ( ! empty( $data['user_id'] ) ) {
			$helper                = Custom_LP_Certificate_Phone::instance();
			$this->options['text'] = $helper->format_phone_for_json( $helper->get_phone( $data['user_id'] ) );
		}
	}
}
