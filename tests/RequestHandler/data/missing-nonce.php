<?php

namespace Example\Import;

function register(): void {
	add_action( 'wp_ajax_example_import', 'Example\Import\handle_import' );
}

function handle_import(): void {
	if ( ! current_user_can( 'import' ) ) {
		wp_die( 'Not allowed' );
	}

	wp_insert_post( [ 'post_title' => 'Imported' ] );
}
