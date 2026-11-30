<?php

namespace Example\Twins;

function register(): void {
	add_action( 'admin_init', function () { update_option( 'example_a', $_POST['a'] ?? '' ); } ); add_action( 'admin_init', function () { current_user_can( 'manage_options' ); update_option( 'example_b', $_POST['b'] ?? '' ); } );
}
