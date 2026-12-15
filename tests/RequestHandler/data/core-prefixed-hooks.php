<?php

namespace Example\CorePrefixed;

function register(): void {
	add_filter( 'admin_post_thumbnail_html', __NAMESPACE__ . '\\thumbnail_html', 10, 2 );
	add_filter( 'wp_ajax_cropped_attachment_metadata', __NAMESPACE__ . '\\cropped_metadata' );
	add_action( 'wp_ajax_crop_image_pre_save', __NAMESPACE__ . '\\pre_save', 10, 3 );
}

function thumbnail_html( string $html, int $post_id ): string {
	update_post_meta( $post_id, 'example_seen', 1 );
	return $html;
}

/**
 * @param array<string, mixed> $metadata
 * @return array<string, mixed>
 */
function cropped_metadata( array $metadata ): array {
	return $metadata;
}

function pre_save( string $context, int $attachment_id, string $cropped ): void {
	update_option( 'example_last_crop', time() );
}
