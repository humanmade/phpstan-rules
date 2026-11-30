<?php

namespace Example\Traits;

trait EnqueuesAssets {
	public function enqueue(): void {
		wp_localize_script( 'trait-one', 'traitVars', [] );
		wp_localize_script( 'trait-two', 'traitVars', [] );
	}
}
