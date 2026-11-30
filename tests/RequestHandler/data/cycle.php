<?php

namespace Example\Cycle;

function register(): void {
	add_action( 'wp_ajax_example_cycle', 'Example\Cycle\first' );
}

function first(): void {
	second();
}

function second(): void {
	first();
}
