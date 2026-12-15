<?php

namespace Example\Standalone;

add_action( 'wp_ajax_example_reset', __NAMESPACE__ . '\\reset' );

function reset(): void {
	check_ajax_referer( 'example_reset' );
	update_option( 'example_settings', [] );
}
