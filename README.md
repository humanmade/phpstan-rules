# Human Made PHPStan rules

PHPStan rules for WordPress projects. They look for problems that need type information or more than one file to find, which PHP_CodeSniffer can't do.

## Install

```sh
composer require --dev humanmade/phpstan-rules
```

With [phpstan/extension-installer](https://github.com/phpstan/extension-installer) the rules are loaded automatically. Without it, add this to your `phpstan.neon`:

```neon
includes:
	- vendor/humanmade/phpstan-rules/extension.neon
```

The package depends on [szepeviktor/phpstan-wordpress](https://github.com/szepeviktor/phpstan-wordpress), which provides the WordPress stubs.

## Rules

No rules yet.

## Development

```sh
composer install
composer test
composer analyse
```
