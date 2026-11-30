<?php

namespace Example\Queries;

function register(): void {
	add_action( 'wp_ajax_example_query_read', 'Example\Queries\read' );
	add_action( 'wp_ajax_example_query_prepared', 'Example\Queries\prepared' );
	add_action( 'wp_ajax_example_query_comment', 'Example\Queries\commented' );
	add_action( 'wp_ajax_example_query_write', 'Example\Queries\write' );
	add_action( 'wp_ajax_example_query_dynamic', 'Example\Queries\dynamic' );
}

function read(): void {
	global $wpdb;
	current_user_can( 'manage_options' );

	$wpdb->query( 'SELECT 1' );
}

function prepared(): void {
	global $wpdb;
	current_user_can( 'manage_options' );

	$wpdb->query( $wpdb->prepare( "  select * from {$wpdb->posts} where ID = %d", 1 ) );
}

function commented(): void {
	global $wpdb;
	current_user_can( 'manage_options' );

	$wpdb->query( "/* lookup */ -- again\nSHOW TABLES" );
}

function write(): void {
	global $wpdb;
	current_user_can( 'manage_options' );

	$wpdb->query( 'DELETE FROM example' );
}

function dynamic( string $sql ): void {
	global $wpdb;
	current_user_can( 'manage_options' );

	$wpdb->query( $sql );
}
