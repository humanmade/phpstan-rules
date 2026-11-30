<?php

namespace Example\Theme;

function enqueue_assets(): void {
	wp_localize_script( 'theme-main', 'themeVars', [ 'nonce' => wp_create_nonce( 'contact' ) ] );
	wp_localize_script( 'theme-counter', 'themeVars', [ 'locale' => get_locale() ] );
	wp_localize_script( 'theme-gallery', 'galleryVars', [] );
}
