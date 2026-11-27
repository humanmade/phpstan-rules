# ADR-0001: Repository layout for HM PHPStan rules

- **Status:** Accepted
- **Date:** 2026-11-27

## Context

Human Made wants shared PHPStan rules for WordPress projects. These are checks that need type information or more than one file, which PHPCS cannot do. HM projects use PHPStan with `szepeviktor/phpstan-wordpress` for static analysis.

This repo is a Composer package, `humanmade/phpstan-rules`, of type `phpstan-extension`. It requires `phpstan/phpstan ^2.1` and `szepeviktor/phpstan-wordpress ^2.0`, and it registers `extension.neon` through `extra.phpstan.includes`.

HM's project scaffolding gives every new project PHPStan, and those projects also require `humanmade/coding-standards`.

The question is where the rules should live. One choice is this repo as its own package. The other is `humanmade/coding-standards`, which already ships the HM PHPCS standard and the ESLint and Stylelint configs.

### What `humanmade/coding-standards` looks like

These facts were read from GitHub on 2026-11-27.

- **Layout.** The repo root is the Composer package `humanmade/coding-standards`, of type `phpcodesniffer-standard`. It holds `HM/`, `HM-Minimum/`, `ruleset.xml` and `tests/`. A lerna monorepo under `packages/` holds the npm packages `@humanmade/eslint-config` and `@humanmade/stylelint-config`. There is one root `composer.json`.
- **Dependencies.** It requires PHP 8.2 or later, `squizlabs/php_codesniffer ^3.13.4`, WPCS 3, VIPCS 3, PHPCompatibilityWP and `dealerdirect/phpcodesniffer-composer-installer`. It has no PHPStan dependency.
- **Publishing.** Packagist builds Composer versions from git tags. lerna publishes the npm packages. A publish script also builds archives of the PHPCS standard, ESLint and Stylelint configs for the linter bot.
- **Versions.** The Composer package and the npm packages already have separate version numbers.
- **Release policy.** This is set out in CONTRIBUTING.md. Any change that makes working production code fail is a major release. A major release is published first, and the linter bot's default moves only after a cool-off period. New rules "need to be carefully considered and balanced against the churn they may cause".

### Packaging facts that limit the options

- `phpstan/extension-installer` loads any installed package that has type `phpstan-extension` *or* an `extra.phpstan` key. The package type alone therefore does not stop the PHPCS package from also being a PHPStan extension.
- `dealerdirect/phpcodesniffer-composer-installer` finds standards by the type `phpcodesniffer-standard`. A Composer package has exactly one type.
- Packagist publishes one package per repository, from the root `composer.json`. To ship a second Composer package from a subdirectory, the subdirectory has to be split into its own read-only repo, for example with `splitsh/lite` or a subtree-split action, and that repo is registered on Packagist.

## Options

### Option 1: keep `humanmade/phpstan-rules` as its own repo and package

This repo becomes `humanmade/phpstan-rules`. It has type `phpstan-extension` and its own tags, changelog, CI and issue tracker.

Pros:

- **Packaging.** The package works with `extension-installer` with no extra setup. It uses the same type and layout as `szepeviktor/phpstan-wordpress`, which projects already install.
- **No extra load on PHPCS users.** Projects that only use PHPCS, and the linter bot's PHPCS archive, never pull in PHPStan or the WordPress stubs.
- **Versions follow PHPStan.** The package's majors can follow PHPStan's majors, as `szepeviktor/phpstan-wordpress` does. Adding a PHPStan rule never forces a new PHPCS major, and the reverse also holds.
- **No split tooling.** One repo publishes one package.
- **Simple CI.** A single PHP job runs PHPUnit with PHPStan's `RuleTestCase`, plus PHPStan on the package itself.
- **Clear issues and ownership.** Issues about PHPStan rules, false positives and stub gaps sit in one place.
- **Precedent.** ShipMonk keeps `shipmonk/coding-standard` (PHPCS) and `shipmonk/phpstan-rules` in separate repos. `phpstan/phpstan-strict-rules` and `szepeviktor/phpstan-wordpress` are each their own repo. None of the packages checked combines a PHPCS standard and a PHPStan extension in one package.

Cons:

- **One more repo** needs Dependabot, branch protection, Packagist registration and a release process.
- **Discoverability.** Someone who knows `humanmade/coding-standards` will not find these rules unless that README links to them.
- **Two places for HM standards.** Some rule discussions cross both tools, such as escaping, which PHPCS checks by syntax and PHPStan could check by type.

### Option 2a: add the rules to the existing `humanmade/coding-standards` package

Add `src/PHPStan/`, `extension.neon` and `extra.phpstan.includes` to the root `composer.json`. `extension-installer` would pick the package up as a PHPStan extension, and it would stay a PHPCS standard.

Pros:

- **One install.** `composer require --dev humanmade/coding-standards` gives both tools.
- **One place.** HM standards have one repo, one issue tracker and one rule-change policy.

Cons:

- **The dependencies go wrong either way.** If the package requires `phpstan/phpstan` and `szepeviktor/phpstan-wordpress`, every PHPCS user pulls in PHPStan and the WordPress stubs, and so does the linter bot's PHPCS archive. If the package leaves them out, nothing declares which PHPStan major the rules support, and a project on the wrong major fails with class errors instead of a Composer conflict.
- **One version for two tools.** Under CONTRIBUTING.md, any new rule that fails passing code is a major release. PHPStan rules would share that major with PHPCS, so a new PHPStan rule would bump the PHPCS major too, and a PHPCS major upgrade would bump the PHPStan rules. The package could not support two PHPStan majors side by side without release branches of the whole standard.

### Option 2b: a second Composer package in a subdirectory of `humanmade/coding-standards`

Put the rules in, say, `phpstan/` with their own `composer.json`, and publish them as `humanmade/phpstan-rules` through a split mirror repo.

Pros:

- **Separate packages.** PHPCS users do not pull in PHPStan, and the rules can have their own type.
- **One tracker** for HM standards.

Cons:

- **Split tooling.** It needs a split workflow, a mirror repo and a token with push rights to the mirror. The mirror is still a second GitHub repo, so this option keeps Option 1's cost and adds the split.
- **Versions still clash.** Packagist takes versions from tags, so the subdirectory package needs its own tag scheme on top of the version streams the repo already has.

## Decision

**We will keep the PHPStan rules in their own repo and Composer package, `humanmade/phpstan-rules` (Option 1).**

The deciding factor is version coupling. A Composer package has one version line. PHPStan rules need to follow PHPStan's majors, but the PHPCS standard follows PHPCS and WPCS and has its own major-release policy. A shared version line would make each upgrade harder. Option 2a also makes every PHPCS user pull in PHPStan, or leaves the PHPStan version undeclared. Option 2b keeps the packages apart, but it still needs a second repo and adds split tooling.

What Option 2 does better is discoverability and governance. We will cover both with links and one shared rule-change policy, without merging the code.

## Consequences

- **Publishing.** This repo is published as `humanmade/phpstan-rules`, with type `phpstan-extension`, and registered on Packagist. It has its own CHANGELOG, CI and Dependabot. Its majors follow PHPStan. The package ships a line for PHPStan 2 only, because every PHP version HM projects use (8.2 or later) runs PHPStan 2.
- **Adoption.** HM's project scaffolding adds `humanmade/phpstan-rules` next to `szepeviktor/phpstan-wordpress`, and `extension-installer` loads it. Existing projects on PHPStan 2 adopt it with `composer require --dev humanmade/phpstan-rules`. Projects still on PHPStan 1 upgrade PHPStan first.
- **Discoverability.** The `humanmade/coding-standards` README should link to this package, and this README links back.
- **Rule-change policy.** This repo adopts the rule-change rules from `humanmade/coding-standards` CONTRIBUTING.md. A new rule that fails passing code is a major release, and it ships with a migration note. The linter bot's cool-off step does not apply, because the bot does not run PHPStan.
- **Ownership.** The principal engineers team owns this repo through CODEOWNERS.
- **Still possible later.** If HM later wants one entry point, a small meta-package or a scaffold preset can require both packages without merging repos.
