<?php

namespace Example\Dynamic;

function register( string $action ): void {
	add_action( 'wp_ajax_' . $action, __NAMESPACE__ . '\\handle' );
}

function handle(): void {
	update_option( 'example_dynamic', 1 );
}
