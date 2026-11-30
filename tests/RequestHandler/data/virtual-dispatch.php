<?php

namespace Example\Virtual;

abstract class BaseController {
	public function handle(): void {
		check_ajax_referer( 'example_virtual' );
		$this->authorize();
		update_option( 'example_virtual', 1 );
	}

	public function handle_exact(): void {
		check_ajax_referer( 'example_virtual_exact' );
		self::authorize();
		update_option( 'example_virtual_exact', 1 );
	}

	protected function authorize(): void {
	}
}

final class ChildController extends BaseController {
	public function register(): void {
		add_action( 'wp_ajax_example_virtual', [ $this, 'handle' ] );
		add_action( 'wp_ajax_example_virtual_exact', [ $this, 'handle_exact' ] );
	}

	protected function authorize(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed' );
		}
	}
}
