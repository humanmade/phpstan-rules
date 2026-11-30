<?php

namespace Example\Queue;

interface Dispatcher {
	public function dispatch( string $job ): void;
}

class QueueController {
	public function __construct(
		private Dispatcher $dispatcher,
	) {
	}

	public function register(): void {
		add_action( 'wp_ajax_example_queue', [ $this, 'handle' ] );
	}

	public function handle(): void {
		$this->dispatcher->dispatch( 'example_job' );
	}
}
