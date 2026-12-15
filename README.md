# Human Made PHPStan rules

PHPStan rules for WordPress projects. They find problems that need type information, or need to look across more than one function or file. PHP_CodeSniffer can't do either, so these rules sit alongside [`humanmade/coding-standards`](https://github.com/humanmade/coding-standards) rather than replacing it.

## Install

```sh
composer require --dev humanmade/phpstan-rules
```

With [phpstan/extension-installer](https://github.com/phpstan/extension-installer) the rules load automatically. Without it, add both extensions to your `phpstan.neon`:

```neon
includes:
	- vendor/szepeviktor/phpstan-wordpress/extension.neon
	- vendor/humanmade/phpstan-rules/extension.neon
```

The package needs PHPStan 2 and depends on [szepeviktor/phpstan-wordpress](https://github.com/szepeviktor/phpstan-wordpress) for the WordPress stubs.

The rules run at every PHPStan level.

## Rules

| Identifier | Finds |
|---|---|
| [`hm.requestHandler.missingCapability`](https://github.com/humanmade/phpstan-rules/wiki/Request-handler-capability-checks) | A request handler that never checks the user's capability |
| [`hm.requestHandler.missingNonce`](https://github.com/humanmade/phpstan-rules/wiki/Request-handler-nonce-checks) | A request handler that writes data but never checks a nonce |
| [`hm.restRoute.missingPermissionCallback`](https://github.com/humanmade/phpstan-rules/wiki/REST-route-permission-callbacks) | A REST route with no `permission_callback` |
| [`hm.restRoute.publicWrite`](https://github.com/humanmade/phpstan-rules/wiki/REST-route-permission-callbacks) | A REST route that accepts writes but lets anyone call it |
| [`hm.localizeScript.duplicateObjectName`](https://github.com/humanmade/phpstan-rules/wiki/Localized-script-object-names) | Two scripts that share a `wp_localize_script()` object name |

Each rule has a page in the [wiki](https://github.com/humanmade/phpstan-rules/wiki/) with examples and the cases it checks. The rules only report what they can prove, so a clean run is not a security sign-off. See [When rules stay silent](https://github.com/humanmade/phpstan-rules/wiki/When-rules-stay-silent).

## Configuration

Add your own capability and nonce helpers, or opt in to more hooks, through `parameters.hmPhpstan.requestHandlers` in your `phpstan.neon`. The [Configuration](https://github.com/humanmade/phpstan-rules/wiki/Configuration) page lists every parameter and its default.

## Development

```sh
composer install
composer test
composer analyse
```

## License

GPL-2.0-or-later.
