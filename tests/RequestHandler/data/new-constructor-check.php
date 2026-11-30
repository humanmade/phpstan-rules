<?php

namespace Example\Ctor;

class Guard {
	public function __construct() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed' );
		}
	}
}

class Plain {
}

function register(): void {
	add_action( 'wp_ajax_example_ctor_guard', 'Example\Ctor\guarded' );
	add_action( 'wp_ajax_example_ctor_plain', 'Example\Ctor\plain' );
	add_action( 'wp_ajax_example_ctor_core', 'Example\Ctor\core' );
}

function guarded(): void {
	new Guard();
}

function plain(): void {
	new Plain();
}

function core(): void {
	new \WP_Error( 'example', 'Example' );
}
