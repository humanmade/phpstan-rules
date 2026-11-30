<?php

namespace Example\Network;

class NetworkSettings {
	public function save_api_key( string $key ): void {
		update_option( 'example_api_key', $key );
	}
}

function register(): void {
	add_action( 'admin_init', function () {
		$settings = new NetworkSettings();
		$settings->save_api_key( sanitize_text_field( $_POST['example_api_key'] ?? '' ) );
	} );
}
