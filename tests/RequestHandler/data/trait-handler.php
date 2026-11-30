<?php

namespace Example\Traits;

trait RegistersExport {
	public function register_export(): void {
		add_action( 'wp_ajax_example_trait', [ $this, 'export' ] );
	}

	public function export(): void {
		update_option( 'example_trait', 1 );
	}
}
