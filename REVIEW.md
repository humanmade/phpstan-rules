# Review

## What failure looks like here

- A diagnostic claims missing protection when the runtime handler reaches a check, or claims a write on a read-only request.
- A diagnostic is suppressed by an unrelated callback or by facts that crossed closure or method boundaries.
- REST registrations or script declarations are missed because their arguments, scopes, or file boundaries were interpreted incorrectly.

## Always check

- Check the rule against its stated reporting and silence policy, including `nopriv` twins and the one-call limit for unknown targets.
- Trace inherited, overridden, and trait methods in the receiver’s context.
- Check closure byte offsets against the source file and consuming class, especially for traits and multiple closures on one line.
- Check collected data for scalar-only payloads and consistent results across cold, warm, and parallel analysis.
- Verify REST argument handling against WordPress. Localized object names are compared only between different calls in one function, method or closure, including a call whose handle has alternative values.
- Run `composer test` and `composer analyse`. CI covers PHP 8.2 through 8.5.

## Paths that need a person

- `.github/workflows/`, `.github/CODEOWNERS`, `composer.json`, `extension.neon`, and `rules.neon` need a principal engineer’s review for CI, ownership, release, and rule policy changes.

## Skip

- Skip generated caches, `composer.lock`, and installed `vendor/` code as review targets. Read dependencies when checking a contract. Review the intentional vendor fixture under `tests/RequestHandler/data/` when relevant.

## Nits

- At most three. Flag misleading documentation and material test gaps. Skip style-only edits.

## Learned

- 2026-12-15 Six core hooks that start with `wp_ajax_`/`admin_post_` (`RequestHandlerConfig::CORE_HOOKS_WITH_HANDLER_PREFIX`) are skipped. A request naming one runs its callbacks with no arguments, so a callback with no required parameters that writes is missed. Accepted: checking them gave false positives on real plugins.
- 2026-12-15 `extension.neon` scans the stubs at `../../php-stubs/...`, so it works only from a vendor directory, and it fails loudly when they're missing. Both are deliberate. Don't report that this repo can't include it directly; tests use `rules.neon`. Don't load the stubs through `bootstrapFiles`: extension bootstraps run before the project's own, which redeclares WordPress functions.
- 2026-11-30 `save_post`, `save_post_*` and `edit_post` are opt-in `inputWriteHooks` by the owner's decision. Don't report their absence from the defaults.
- 2026-11-30 A closure passed to `add_action()`, `add_filter()` or another registration function gives nothing to the function that registers it. Other nested closures lend only capability and nonce checks to their enclosing scope.
- 2026-11-30 A closure inside a trait has one id for every class that uses the trait, so the classes share its facts. That false negative is accepted.
- 2026-11-30 A call to an abstract or interface method is unknown even when analysed implementations exist, so it can silence a handler. That false negative is accepted.
- 2026-11-30 Collected data holds absolute paths. A result cache moved to a different checkout path can point errors at the old path until the cache is cleared. CI caches that keep the same path are not affected.
- 2026-11-30 The localize rule does not compare calls across functions or files on purpose. Calls in different functions usually run on different pages, such as admin and front end, so comparing them gave false positives.
- 2026-11-30 A public hook (`template_redirect`, `init` and the others in `publicHooks`) exempts every handler it reaches, even when the public handler is gated by login. That false negative is accepted, because the alternative reports deliberate public exports.
- 2026-11-30 Any path containing `/vendor/` counts as external code with no facts. That is deliberate: otherwise every call into a Composer library would silence the handler.
- 2026-11-30 A capability or nonce check made earlier in the function or closure that registers a hook counts for that handler, whatever the shape of the code between them. A check in an unrelated earlier branch therefore also counts. That false negative is accepted: matching guard shapes produced false positives for method checks, stored results and other exit styles.
- 2026-11-30 An inherited handler's `$this->m()` can take a check from an override in a sibling of the registering class, a closure stored in a variable before being registered can still lend checks and unknowns, and a `prepare()` on a union receiver that includes wpdb makes the SQL known. These false negatives are accepted.
