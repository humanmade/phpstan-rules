<?php

namespace Example\NestedUnknown;

function register(): void {
	add_action( 'wp_ajax_example_nested_unknown', 'Example\NestedUnknown\handle' );
}

function handle(): void {
	array_map( fn ( int $id ): mixed => \Missing\Library\guard( $id ), [ 1 ] );
}
