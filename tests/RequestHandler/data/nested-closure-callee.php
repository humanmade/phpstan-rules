<?php

namespace Example\Nested;

function register(): void {
	add_action( 'wp_ajax_example_nested', 'Example\Nested\handle' );
}

function handle(): void {
	check_ajax_referer( 'example_nested' );

	$ids = array_filter( [ 1, 2 ], fn ( int $id ): bool => can_edit( $id ) );

	update_option( 'example_nested', $ids );
}

function can_edit( int $id ): bool {
	return current_user_can( 'edit_post', $id );
}
