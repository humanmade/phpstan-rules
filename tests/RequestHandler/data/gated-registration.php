<?php

namespace Example\Gated;

function register(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	add_action( 'wp_ajax_example_gated', 'Example\Gated\handle' );
}

function register_with_nonce(): void {
	if ( ! wp_verify_nonce( 'example', 'example_gated_nonce' ) ) {
		return;
	}

	add_action( 'wp_ajax_example_gated_nonce', 'Example\Gated\handle_nonce' );
}

function register_open(): void {
	add_action( 'wp_ajax_example_open', 'Example\Gated\handle' );
}

function handle(): void {
	check_ajax_referer( 'example_gated' );
	update_option( 'example_gated', 1 );
}

function handle_nonce(): void {
	current_user_can( 'manage_options' );
	update_option( 'example_gated_nonce', 1 );
}
