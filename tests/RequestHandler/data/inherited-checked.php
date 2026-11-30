<?php

namespace Example\Checked;

abstract class BaseController {
	public function handle(): void {
		current_user_can( 'manage_options' );
		check_ajax_referer( 'example_base' );
		update_option( 'example_base', 1 );
	}
}

final class ChildController extends BaseController {
	public function register(): void {
		add_action( 'wp_ajax_example_child', [ $this, 'handle' ] );
	}
}
