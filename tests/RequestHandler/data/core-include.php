<?php

namespace Example\CoreInclude;

function register(): void {
	add_action( 'wp_ajax_example_core_include', 'Example\CoreInclude\handle' );
	add_action( 'wp_ajax_example_plugin_include', 'Example\CoreInclude\handle_plugin' );
}

function handle(): void {
	check_ajax_referer( 'example_core_include' );

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . WPINC . '/pluggable.php';

	update_option( 'example_core_include', 1 );
}

function handle_plugin(): void {
	require_once __DIR__ . '/helpers.php';
}
