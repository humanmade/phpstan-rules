<?php

namespace Example\Superglobals;

function register(): void {
	add_action( 'admin_init', 'Example\Superglobals\normalise' );
}

function normalise(): void {
	$_POST = [];
	$_POST['example'] = 'normalised';
	unset( $_GET['example'] );

	update_option( 'example_normalised', 1 );
}
