<?php

namespace Example\Unchecked;

abstract class BaseController {
	public function handle(): void {
		check_ajax_referer( 'example_base' );
		update_option( 'example_base', 1 );
	}
}

final class ChildController extends BaseController {
	public function register(): void {
		add_action( 'wp_ajax_example_child', [ $this, 'handle' ] );
	}
}
