<?php

namespace Example\Csv;

function register_init(): void {
	add_action( 'init', function () {
		export_admin();
	} );
}
