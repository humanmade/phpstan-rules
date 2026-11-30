<?php

namespace Example\Core;

function register(): void {
	add_action( 'wp_ajax_example_core', 'Example\Core\handle' );
}

function handle(): void {
	$term = sanitize_text_field( $_REQUEST['term'] ?? '' );
	wp_send_json_success( [ 'term' => $term, 'query' => new \WP_Query( [ 's' => $term ] ) ] );
}
