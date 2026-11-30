<?php

namespace Example\Widgets;

function register(): void {
	add_action( 'wp_enqueue_scripts', function () {
		wp_localize_script( 'widget-a', 'widgetVars', [] );
		wp_localize_script( 'widget-b', 'widgetVars', [] );
	} );
}
