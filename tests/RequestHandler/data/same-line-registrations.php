<?php

namespace Example\Pair;

function register(): void {
	add_action( 'wp_ajax_example_pair', 'Example\Pair\guarded' ); add_action( 'wp_ajax_example_pair', 'Example\Pair\open' );
}

function guarded(): void {
	current_user_can( 'manage_options' );
}

function open(): void {
	wp_send_json_success();
}
