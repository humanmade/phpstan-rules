<?php

namespace Example\Export;

class ExportController {
	public function register(): void {
		add_action( 'admin_post_example_export', [ $this, 'export' ] );
	}

	public function export(): void {
		$this->guard();
		update_option( 'example_last_export', time() );
	}

	private function guard(): void {
		check_admin_referer( 'example_export' );
		if ( ! current_user_can( 'export' ) ) {
			wp_die( 'Not allowed' );
		}
	}
}
