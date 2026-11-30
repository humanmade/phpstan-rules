<?php

namespace Example\Search;

function register(): void {
	add_action( 'wp_ajax_example_search', __NAMESPACE__ . '\\handle_search' );
}

function handle_search(): void {
	wp_send_json_success( [] );
}
