<?php

namespace Example\TraitSplit;

trait HandlesRequests {
	public function register(): void {
		add_action( 'wp_ajax_example_trait_split', [ $this, 'handle' ] );
	}

	public function handle(): void {
		check_ajax_referer( 'example_trait_split' );
		$this->authorize();
		update_option( 'example_trait_split', 1 );
	}
}

class GuardedHandler {
	use HandlesRequests;

	private function authorize(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed' );
		}
	}
}

class OpenHandler {
	use HandlesRequests;

	private function authorize(): void {
	}
}
