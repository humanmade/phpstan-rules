# Agent guide

`humanmade/phpstan-rules` is a PHPStan 2 extension with rules for WordPress projects. The rules live in `src/`, are registered in `rules.neon`, and are tested with PHPStan's `RuleTestCase` in `tests/`.

## Commands

```sh
composer install
composer test     # PHPUnit
composer analyse  # PHPStan at level max on src and tests
```

Both must pass before you hand back a change. The test suite needs about 900 MB of memory; `phpunit.xml.dist` sets the limit.

## Rule documentation lives in the wiki

Each rule is documented on its own page in the [GitHub wiki](https://github.com/humanmade/phpstan-rules/wiki), not in the README. The README keeps only the install steps, a table of rule identifiers that link to the wiki, and a pointer to the Configuration page. Keep it that way so the README stays short as rules are added.

When you add or change a rule:

- Add or update its wiki page. Name the page after what the rule checks, such as `REST-route-permission-callbacks`, not after the identifier.
- Add the identifier to the table on the wiki `Home` page and to `_Sidebar`, and add a row to the README table that links to the new page.
- Update the `Configuration` page if you add or change a parameter, and the `When-rules-stay-silent` page if the rule has new cases where it can't report.

The wiki is a separate git repo, `https://github.com/humanmade/phpstan-rules.wiki.git`. Its edits don't go through pull request review, so say in the pull request which wiki pages you changed and what they say, and make the wiki edit when the pull request merges.

## Review

Read `REVIEW.md` before you review a change or change a rule. It sets out what a bad result looks like here, what to check every time, and which paths need a person to review them.

The `Learned` section of `REVIEW.md` records choices that look like bugs but are deliberate, such as false negatives we accept so that a rule never reports something it can't prove. Don't report those again, and don't "fix" them without a new reason. When a review finding is answered as intentional, add a dated entry to `Learned` in the same pull request.

## Rule policy

- Report only what the rule can prove. When the analysis can't follow a call or resolve a callback, stay silent. A missed report is the cheaper mistake.
- Give every error an identifier under `hm.`, so a project can turn the rule off.
- A new rule, or a change that reports errors in code that passed before, is a major release, or a minor release before 1.0.0. Note it in `CHANGELOG.md` with a migration note.
- Collected data must be arrays of scalars, so it survives PHPStan's result cache and parallel workers.

## Tests and fixtures

- Fixtures in `tests/*/data/` use invented names in an `Example\` namespace. Never copy names, code or text from a client project.
- The request handler tests `require_once` every fixture so reflection can see its symbols. A fixture must only declare functions and classes; it can't run code at the top level.
- Write the fixture that reproduces a problem first, and check that it fails before the fix.

## Public repo

This repo is public. Code, fixtures, commit messages and pull requests must not name a client, a client site, a private repo, or counts from internal research.
