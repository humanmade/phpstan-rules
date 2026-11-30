<?php

namespace Example\Shop;

function enqueue_admin(): void {
	wp_localize_script( 'shop-admin', 'shopVars', [] );
}

function enqueue_front(): void {
	wp_localize_script( 'shop-front', 'shopVars', [] );
}
