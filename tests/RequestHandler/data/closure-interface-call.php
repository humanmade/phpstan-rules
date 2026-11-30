<?php

namespace Example\Mailing;

interface Mailer {
	public function send( string $message ): void;
}

function register(): void {
	add_action( 'admin_init', function ( Mailer $mailer ) {
		update_option( 'example_last_message', sanitize_text_field( $_POST['example_message'] ?? '' ) );
		$mailer->send( 'hello' );
	} );
}
