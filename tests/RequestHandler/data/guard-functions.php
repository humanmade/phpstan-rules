<?php

namespace Example\Guard;

function require_editor(): void {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_die( 'Not allowed' );
	}
}
