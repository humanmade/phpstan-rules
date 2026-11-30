<?php

namespace Example\Registered;

function register_public(): void {
	add_action( 'init', function () {
		add_action( 'wp_ajax_example_registered_inner', function () {
			check_ajax_referer( 'example_registered' );
			update_option( 'example_registered', 1 );
		} );
	} );
}

function register(): void {
	add_action( 'wp_ajax_example_registered_shutdown', 'Example\Registered\handle' );
}

function handle(): void {
	check_ajax_referer( 'example_registered' );
	update_option( 'example_registered', 1 );

	add_action( 'shutdown', function () {
		\Missing\Library\run();
	} );
}
