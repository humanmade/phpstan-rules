<?php

namespace Example\Csv;

function register(): void {
	add_action( 'wp_ajax_example_export_csv', 'Example\Csv\export' );
}

function export(): void {
	update_option( 'example_last_export', time() );
}
