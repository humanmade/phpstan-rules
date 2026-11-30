<?php

namespace Example\Named;

function register(): void {
	add_action( callback: 'Example\Named\handle', hook_name: 'wp_ajax_example_named' );
	add_action( 'admin_init', 'Example\Named\read_body' );
}

function handle(): void {
	wp_send_json_success();
}

function read_body(): void {
	$body = file_get_contents( use_include_path: false, filename: 'php://input' );

	update_option( 'example_body', $body );
}
