<?php

namespace Example\NewStatic;

class Factory {
	public static function make(): static {
		return new static();
	}
}

final class Single {
	public static function make(): static {
		return new static();
	}
}

function register(): void {
	add_action( 'wp_ajax_example_new_static', 'Example\NewStatic\inherited' );
	add_action( 'wp_ajax_example_new_final', 'Example\NewStatic\final_factory' );
	add_action( 'wp_ajax_example_new_anonymous', 'Example\NewStatic\anonymous' );
}

function inherited(): void {
	Factory::make();
}

function final_factory(): void {
	Single::make();
}

function anonymous(): void {
	new class() {
		public function __construct() {
			current_user_can( 'manage_options' );
		}
	};
}
