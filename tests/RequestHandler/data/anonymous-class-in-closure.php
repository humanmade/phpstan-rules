<?php

namespace Example\Anonymous;

function register(): void {
	add_action( 'admin_init', function () {
		$importer = new class() {
			public function import(): void {
				update_option( 'example_import', sanitize_text_field( $_POST['example_import'] ?? '' ) );
			}
		};

		return $importer;
	} );
}
