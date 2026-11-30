<?php

namespace Example\Callable;

class Controller {
	public function register(): void {
		add_action( 'wp_ajax_example_x', $this->handle( ... ) );
	}

	public function handle(): void {
		check_ajax_referer( 'example_x' );
		update_option( 'example_x', 1 );
	}
}
