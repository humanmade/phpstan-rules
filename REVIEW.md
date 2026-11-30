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

- The localize rule does not compare calls across functions or files on purpose. Calls in different functions usually run on different pages, such as admin and front end, so comparing them gave false positives.
- A public hook (`template_redirect`, `init` and the others in `publicHooks`) exempts every handler it reaches, even when the public handler is gated by login. That false negative is accepted, because the alternative reports deliberate public exports.
- Any path containing `/vendor/` counts as external code with no facts. That is deliberate: otherwise every call into a Composer library would silence the handler.
