<?php

namespace Example\Delegating;

use function Example\Guard\require_editor;

function register(): void {
	add_action( 'wp_ajax_example_reindex', __NAMESPACE__ . '\\handle_reindex' );
}

function handle_reindex(): void {
	require_editor();
	check_ajax_referer( 'example_reindex' );
	update_option( 'example_last_reindex', time() );
}
