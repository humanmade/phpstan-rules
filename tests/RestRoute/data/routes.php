<?php

namespace Example\Api;

use WP_REST_Server;

function can_edit(): bool {
	return current_user_can( 'edit_posts' );
}

function register_routes(): void {
	register_rest_route( 'example/v1', '/items', [
		'methods'             => WP_REST_Server::READABLE,
		'callback'            => __NAMESPACE__ . '\\list_items',
		'permission_callback' => '__return_true',
	] );

	register_rest_route( 'example/v1', '/items', [
		'methods'             => WP_REST_Server::CREATABLE,
		'callback'            => __NAMESPACE__ . '\\create_item',
		'permission_callback' => '__return_true',
	] );

	register_rest_route( 'example/v1', '/items/(?P<id>\d+)', [
		[
			'methods'             => 'GET',
			'callback'            => __NAMESPACE__ . '\\get_item',
			'permission_callback' => '__return_true',
		],
		[
			'methods'             => [ 'PUT', 'PATCH' ],
			'callback'            => __NAMESPACE__ . '\\update_item',
			'permission_callback' => fn () => true,
		],
		[
			'methods'             => WP_REST_Server::DELETABLE,
			'callback'            => __NAMESPACE__ . '\\delete_item',
			'permission_callback' => __NAMESPACE__ . '\\can_edit',
		],
		'schema' => __NAMESPACE__ . '\\item_schema',
	] );

	register_rest_route( 'example/v1', '/legacy', [
		'methods'  => 'POST',
		'callback' => __NAMESPACE__ . '\\legacy',
	] );

	register_rest_route( 'example/v1', '/hook', [
		'methods'             => 'POST',
		'callback'            => __NAMESPACE__ . '\\webhook',
		'permission_callback' => static function (): bool {
			return true;
		},
	] );
}

/**
 * @param array<string, mixed> $extra
 */
function register_dynamic( string $route, array $extra ): void {
	register_rest_route( 'example/v1', $route, [
		'methods'             => 'POST',
		'callback'            => __NAMESPACE__ . '\\create_item',
		'permission_callback' => '__return_true',
	] );

	register_rest_route( 'example/v1', '/merged', $extra + [
		'methods'  => 'POST',
		'callback' => __NAMESPACE__ . '\\create_item',
	] );
}

function register_named(): void {
	register_rest_route( args: [
		'methods'             => 'POST',
		'callback'            => __NAMESPACE__ . '\\create_item',
		'permission_callback' => '__return_true',
	], route: '/named', route_namespace: 'example/v1' );
}
