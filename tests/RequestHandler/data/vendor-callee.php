<?php

namespace Example\Remote;

use Example\Library\Client;

class Syncer {
	public function register(): void {
		add_action( 'wp_ajax_example_sync', [ $this, 'handle' ] );
	}

	public function handle(): void {
		$this->push();
	}

	private function push(): void {
		$client = new Client();
		$client->run();
	}
}
