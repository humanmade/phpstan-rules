<?php

namespace Example\Csv;

function register_public(): void {
	add_action( 'template_redirect', function () {
		\Example\Csv\export();
	} );
}
