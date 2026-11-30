<?php

namespace Example\SuperglobalCompound;

function register(): void {
	add_action( 'admin_init', 'Example\SuperglobalCompound\save' );
}

function save(): void {
	update_option( 'example_compound', $_POST['example_compound'] .= '!' );
}
