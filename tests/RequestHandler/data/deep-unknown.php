<?php

namespace Example\Deep;

function register(): void {
	add_action( 'wp_ajax_example_sync_deep', 'Example\Deep\sync_deep' );
	add_action( 'wp_ajax_example_sync_shallow', 'Example\Deep\sync_shallow' );
}

function sync_deep(): void {
	check_ajax_referer( 'example_sync' );
	sync_all();
}

function sync_all(): void {
	push_remote( (array) get_option( 'example_items' ) );
}

/**
 * @param array<mixed> $items
 */
function push_remote( array $items ): void {
	\Missing\Remote\push( $items );
}

function sync_shallow(): void {
	check_ajax_referer( 'example_sync' );
	call_helper();
}

function call_helper(): void {
	\Missing\Auth\require_admin();
}
