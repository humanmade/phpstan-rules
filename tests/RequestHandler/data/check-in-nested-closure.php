<?php

namespace Example\Bulk;

function register(): void {
	add_action( 'wp_ajax_example_bulk_feature', 'Example\Bulk\feature' );
}

function feature(): void {
	check_ajax_referer( 'example_bulk_feature' );

	$ids = array_map( 'absint', (array) ( $_POST['ids'] ?? [] ) );
	$ids = array_filter( $ids, fn ( int $id ): bool => current_user_can( 'edit_post', $id ) );

	update_option( 'example_featured', $ids );
}
