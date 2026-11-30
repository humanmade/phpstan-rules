<?php

namespace Example\Absent;

function register(): void {
	add_action( 'wp_ajax_example_absent', 'Example\Absent\handle' );
}

function handle(): void {
	\Missing\Library::run();
}
