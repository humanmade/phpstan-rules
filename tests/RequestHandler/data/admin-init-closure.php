<?php

namespace Example\Settings;

function register(): void {
	add_action( 'admin_init', function () {
		if ( ! isset( $_POST['example_setting'] ) ) {
			return;
		}

		wp_verify_nonce( $_POST['_wpnonce'], 'example_settings' );
		update_option( 'example_setting', sanitize_text_field( $_POST['example_setting'] ) );
	} );
}
