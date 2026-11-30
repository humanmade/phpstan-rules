<?php

namespace Example\CtorUnknown;

function register(): void {
	add_action( 'wp_ajax_example_ctor_missing', 'Example\CtorUnknown\missing' );
	add_action( 'wp_ajax_example_ctor_dynamic', 'Example\CtorUnknown\dynamic' );
	add_action( 'wp_ajax_example_ctor_include', 'Example\CtorUnknown\including' );
}

function missing(): void {
	new \Missing\Library\Thing();
}

function dynamic( string $class ): void {
	new $class();
}

function including(): void {
	require __DIR__ . '/guard.php';
}
