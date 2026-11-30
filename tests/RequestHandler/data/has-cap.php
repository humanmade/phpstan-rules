<?php

namespace Example\HasCap;

function register(): void {
	add_action( 'wp_ajax_example_has_cap', 'Example\HasCap\handle' );
}

function handle(): void {
	check_ajax_referer( 'example_has_cap' );

	if ( ! wp_get_current_user()->has_cap( 'manage_options' ) ) {
		wp_die( 'Not allowed' );
	}

	update_option( 'example_has_cap', 1 );
}
