<?php

namespace Example\Siblings;

class BaseController {
	public function handle_read(): void {
		current_user_can( 'manage_options' );
		$this->load();
	}

	public function authorize(): void {
	}

	protected function load(): void {
	}
}

final class ReaderController extends BaseController {
	public function register(): void {
		add_action( 'wp_ajax_example_sibling_read', [ $this, 'handle_read' ] );
	}
}

class WriterController extends BaseController {
	protected function load(): void {
		update_option( 'example_sibling', 1 );
	}
}

class PlainController extends BaseController {
}

class CheckedController extends BaseController {
	public function authorize(): void {
		current_user_can( 'manage_options' );
	}
}

function register_plain(): void {
	add_action( 'wp_ajax_example_sibling_plain', 'Example\Siblings\handle_plain' );
}

function handle_plain( PlainController $plain ): void {
	$plain->authorize();
}
