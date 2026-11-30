<?php

namespace Example\NamedLocalize;

function enqueue(): void {
	wp_localize_script( object_name: 'namedVars', handle: 'named-one', l10n: [] );
	wp_localize_script( l10n: [], object_name: 'namedVars', handle: 'named-two' );
}
