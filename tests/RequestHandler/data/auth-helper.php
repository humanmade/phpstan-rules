<?php

namespace Example;

class Auth {
	public static function require_admin(): void {
		if ( ! is_admin() ) {
			wp_die( 'Not allowed' );
		}
	}
}

class AdminPage {
	public function register(): void {
		add_action( 'wp_ajax_example_admin', [ $this, 'handle' ] );
	}

	public function handle(): void {
		Auth::require_admin();
		check_ajax_referer( 'example_admin' );
		update_option( 'example_admin', 1 );
	}
}
