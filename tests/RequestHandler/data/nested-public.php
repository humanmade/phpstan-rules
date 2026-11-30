<?php

namespace Example\NestedPublic;

function register(): void {
	add_action( 'wp_ajax_example_nested_public', 'Example\NestedPublic\export' );
	add_action( 'template_redirect', 'Example\NestedPublic\serve' );
}

function serve(): void {
	array_map( fn ( string $format ): bool => export() !== '', [ 'csv' ] );
}

function export(): string {
	update_option( 'example_nested_public', 1 );

	return 'csv';
}
