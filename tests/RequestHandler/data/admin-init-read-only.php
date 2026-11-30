<?php

namespace Example\Notices;

function register(): void {
	add_action( 'admin_init', 'Example\Notices\show_notice' );
}

function show_notice(): void {
	if ( isset( $_GET['example_notice'] ) ) {
		echo esc_html( sanitize_text_field( $_GET['example_notice'] ) );
	}
}
