<?php

namespace Example\Union;

function enqueue( bool $admin ): void {
	wp_localize_script( $admin ? 'union-admin' : 'union-front', 'unionVars', [] );
}
