<?php

namespace Example\NoprivBare;

function register(): void {
	add_action( 'admin_post_nopriv', __NAMESPACE__ . '\\fallback' );
	add_action( 'admin_post_example_save', __NAMESPACE__ . '\\fallback' );
}

function fallback(): void {
	update_option( 'example_last_anonymous_post', time() );
}
