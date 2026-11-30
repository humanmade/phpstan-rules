<?php

namespace Example\Elsewhere;

function register(): void {
	add_action( 'wp_ajax_example_elsewhere', 'Example\Elsewhere\not_in_these_files' );
}
