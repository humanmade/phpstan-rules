# Changelog

All notable changes to this package are listed here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the package uses [semantic versioning](https://semver.org/). A new rule that reports errors in working code is a major release. Before 1.0.0 it is a minor release.

## [Unreleased]

## [0.1.0] - 2026-11-30

First release.

### Added

- `hm.requestHandler.missingCapability`: AJAX, `admin_post` and `admin_init` handlers that never check the user's capability. `save_post` and `edit_post` handlers can be added through `inputWriteHooks`.
- `hm.requestHandler.missingNonce`: the same handlers when they write data but never check a nonce.
- `hm.restRoute.missingPermissionCallback` and `hm.restRoute.publicWrite`: REST routes with no permission callback, or write routes that anyone can call.
- `hm.localizeScript.duplicateObjectName`: `wp_localize_script()` object names shared by two scripts.

[Unreleased]: https://github.com/humanmade/phpstan-rules/compare/0.1.0...HEAD
[0.1.0]: https://github.com/humanmade/phpstan-rules/releases/tag/0.1.0
