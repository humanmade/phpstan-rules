<?php

namespace Example\Search;

function register_public(): void {
	add_action( 'wp_ajax_nopriv_example_search', 'Example\Search\handle_search' );
}
