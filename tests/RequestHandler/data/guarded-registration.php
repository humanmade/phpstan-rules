<?php

namespace Example\Guarded;

function register_late(): void {
	add_action( 'wp_ajax_example_guard_late', 'Example\Guarded\handle' );

	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
}

function register_early(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed' );
	}

	add_action( 'wp_ajax_example_guard_early', 'Example\Guarded\handle' );
}

function register_inside(): void {
	if ( current_user_can( 'manage_options' ) ) {
		add_action( 'wp_ajax_example_guard_inside', 'Example\Guarded\handle' );
	}
}

function register_else(): void {
	if ( current_user_can( 'manage_options' ) ) {
		add_action( 'admin_menu', 'Example\Guarded\handle' );
	} else {
		add_action( 'wp_ajax_example_guard_else', 'Example\Guarded\handle' );
	}
}

function register_other(): void {
	add_action( 'wp_ajax_example_guard_other', 'Example\Guarded\handle' );

	if ( current_user_can( 'manage_options' ) ) {
		add_action( 'admin_menu', 'Example\Guarded\handle' );
	}
}

function handle(): void {
	wp_send_json_success();
}
