<?php

namespace Example\Csv;

function register_admin(): void {
	add_action( 'admin_init', 'Example\Csv\export_admin' );
}

function export_admin(): void {
	update_option( 'example_admin_export', sanitize_text_field( $_GET['example_format'] ?? '' ) );
}
