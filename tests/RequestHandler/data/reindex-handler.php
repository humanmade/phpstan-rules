<?php

namespace Example\Reindex;

class Reindexer {
	public function register(): void {
		add_action( 'wp_ajax_example_reindex', [ self::class, 'reindex' ] );
	}

	public static function reindex(): void {
		check_ajax_referer( 'example_reindex' );
		update_option( 'example_last_reindex', time() );
		wp_send_json_success();
	}
}
