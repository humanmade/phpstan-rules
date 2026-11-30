<?php

namespace Example\ForeignPrepare;

class QueryBuilder {
	public function prepare( string $query ): string {
		return $query;
	}
}

function register(): void {
	add_action( 'wp_ajax_example_foreign_prepare', 'Example\ForeignPrepare\handle' );
}

function handle( QueryBuilder $builder ): void {
	global $wpdb;
	current_user_can( 'manage_options' );

	$wpdb->query( $builder->prepare( 'SELECT 1' ) );
}
