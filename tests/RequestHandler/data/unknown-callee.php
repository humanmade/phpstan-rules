<?php

namespace Example\Unknown;

function register(): void {
	add_action( 'wp_ajax_example_unknown', 'Example\Unknown\handle' );
}

function handle(): void {
	\Vendor\Library\guard();
}
