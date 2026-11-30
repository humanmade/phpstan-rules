<?php

namespace Example\Webhook;

function register(): void {
	add_action( 'admin_init', 'Example\Webhook\receive' );
}

function receive(): void {
	global $wpdb;

	$body = file_get_contents( 'php://input' );
	$wpdb->insert( 'example_events', [ 'body' => $body ] );
}
