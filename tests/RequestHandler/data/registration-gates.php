<?php

namespace Example\Gates;

class Auth {
	public static function require_admin(): void {
	}
}

function register_method_guard(): void {
	if ( ! wp_get_current_user()->has_cap( 'manage_options' ) ) {
		return;
	}

	add_action( 'wp_ajax_example_gate_method', 'Example\Gates\handle' );
}

function register_stored_check(): void {
	$allowed = current_user_can( 'manage_options' );
	if ( ! $allowed ) {
		return;
	}

	add_action( 'wp_ajax_example_gate_stored', 'Example\Gates\handle' );
}

function register_json_exit(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json( [ 'error' => 'Not allowed' ] );
	}

	add_action( 'wp_ajax_example_gate_json', 'Example\Gates\handle' );
}

function register_nonce_statement(): void {
	check_ajax_referer( 'example_gate' );

	add_action( 'wp_ajax_example_gate_nonce', 'Example\Gates\handle_write' );
}

function register_configured_helper(): void {
	Auth::require_admin();

	add_action( 'wp_ajax_example_gate_helper', 'Example\Gates\handle' );
}

function register_in_closure(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	add_action( 'init', function () {
		add_action( 'wp_ajax_example_gate_closure', 'Example\Gates\handle' );
	} );
}

function handle(): void {
	wp_send_json_success();
}

function handle_write(): void {
	current_user_can( 'manage_options' );
	update_option( 'example_gate', 1 );
}
