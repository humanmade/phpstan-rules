<?php

namespace Example;

function register(): void {
	add_action( 'save_post', 'Example\save_meta' );
}

function save_meta( int $post_id ): void {
	update_post_meta( $post_id, 'example_subtitle', sanitize_text_field( $_POST['example_subtitle'] ?? '' ) );
}
