<?php

namespace Example\UnionPublic;

function register(): void {
	foreach ( [ 'example_union_a', 'example_union_b' ] as $action ) {
		add_action( "wp_ajax_nopriv_{$action}", 'Example\UnionPublic\handle' );
	}

	add_action( 'wp_ajax_example_union_a', 'Example\UnionPublic\handle' );
	add_action( 'wp_ajax_example_union_b', 'Example\UnionPublic\handle' );
}

function handle(): void {
	wp_send_json_success();
}
