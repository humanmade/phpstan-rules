<?php

namespace Example\Blocks;

const OBJECT_NAME = 'themeVars';

function enqueue_map(): void {
	wp_localize_script( 'map-block', OBJECT_NAME, [ 'zoom' => 4 ] );
	wp_localize_script( 'map-block', 'mapVars', [ 'zoom' => 4 ] );
}

function enqueue_map_again( bool $wide ): void {
	// The same handle and name twice is a later override, not a collision between scripts.
	wp_localize_script( 'map-block', 'mapVars', [ 'wide' => $wide ] );
	wp_localize_script( 'map-block', get_option( 'dynamic_name' ), [] );
}
