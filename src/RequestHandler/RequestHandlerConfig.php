<?php

declare(strict_types=1);

namespace HM\PHPStan\RequestHandler;

/**
 * The hook patterns and function lists that decide what counts as a request handler,
 * a capability check, a nonce check and a write.
 *
 * Function entries are `function_name` or `Class::method`. They are matched
 * case-insensitively without a leading backslash. Hook entries are exact names, or a
 * prefix ending in `*`.
 */
final class RequestHandlerConfig
{
	public const HOOK_ALWAYS_CAPABILITY = 'always';
	public const HOOK_INPUT_WRITE = 'input';

	private const NOPRIV_HOOK_PREFIXES = ['wp_ajax_nopriv_', 'admin_post_nopriv_'];

	/**
	 * Core filters and actions whose names start with `wp_ajax_` or `admin_post_`. Core
	 * fires them with arguments; a request that names them as its action runs their
	 * callbacks with none.
	 */
	private const CORE_HOOKS_WITH_HANDLER_PREFIX = [
		'admin_post_thumbnail_html',
		'admin_post_thumbnail_size',
		'wp_ajax_cropped_attachment_id',
		'wp_ajax_cropped_attachment_metadata',
		'wp_ajax_crop_image_pre_save',
		'wp_ajax_menu_quick_search_args',
	];

	/** @var list<string> */
	private array $capabilityChecks;

	/** @var list<string> */
	private array $nonceChecks;

	/** @var list<string> */
	private array $writeFunctions;

	/**
	 * @param list<string> $alwaysCapabilityHooks
	 * @param list<string> $inputWriteHooks
	 * @param list<string> $publicHooks
	 * @param list<string> $capabilityChecks
	 * @param list<string> $nonceChecks
	 * @param list<string> $writeFunctions
	 */
	public function __construct(
		private array $alwaysCapabilityHooks,
		private array $inputWriteHooks,
		private array $publicHooks,
		array $capabilityChecks,
		array $nonceChecks,
		array $writeFunctions,
	) {
		$this->capabilityChecks = self::normalise($capabilityChecks);
		$this->nonceChecks = self::normalise($nonceChecks);
		$this->writeFunctions = self::normalise($writeFunctions);
	}

	/**
	 * @return self::HOOK_*|null
	 */
	public function hookKind(string $hook): ?string
	{
		if (self::isNoprivHook($hook) || in_array($hook, self::CORE_HOOKS_WITH_HANDLER_PREFIX, true)) {
			return null;
		}

		if (self::matchesAny($hook, $this->alwaysCapabilityHooks)) {
			return self::HOOK_ALWAYS_CAPABILITY;
		}

		if (self::matchesAny($hook, $this->inputWriteHooks)) {
			return self::HOOK_INPUT_WRITE;
		}

		return null;
	}

	/**
	 * Whether the hook runs for visitors who aren't logged in: a `nopriv` hook, or one
	 * matching the public hooks list.
	 */
	public function isPublicHook(string $hook): bool
	{
		return self::isNoprivHook($hook) || self::matchesAny($hook, $this->publicHooks);
	}

	/**
	 * The public twin of a `wp_ajax_X` or `admin_post_X` hook, or null for other hooks.
	 */
	public function publicTwin(string $hook): ?string
	{
		foreach (['wp_ajax_', 'admin_post_'] as $prefix) {
			if (str_starts_with($hook, $prefix)) {
				return $prefix . 'nopriv_' . substr($hook, strlen($prefix));
			}
		}

		return null;
	}

	/**
	 * @param string $key Lowercase function name or `class::method`.
	 */
	public function isCapabilityCheck(string $key): bool
	{
		return in_array($key, $this->capabilityChecks, true);
	}

	/**
	 * @param string $key Lowercase function name or `class::method`.
	 */
	public function isNonceCheck(string $key): bool
	{
		return in_array($key, $this->nonceChecks, true);
	}

	/**
	 * @param string $key Lowercase function name or `class::method`.
	 */
	public function isWriteFunction(string $key): bool
	{
		return in_array($key, $this->writeFunctions, true);
	}

	private static function isNoprivHook(string $hook): bool
	{
		foreach (self::NOPRIV_HOOK_PREFIXES as $prefix) {
			if ($hook === rtrim($prefix, '_') || str_starts_with($hook, $prefix)) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param list<string> $patterns
	 */
	private static function matchesAny(string $hook, array $patterns): bool
	{
		foreach ($patterns as $pattern) {
			if (str_ends_with($pattern, '*')) {
				if (str_starts_with($hook, substr($pattern, 0, -1))) {
					return true;
				}
			} elseif ($pattern === $hook) {
				return true;
			}
		}

		return false;
	}

	/**
	 * @param list<string> $names
	 * @return list<string>
	 */
	private static function normalise(array $names): array
	{
		return array_map(
			static fn (string $name): string => strtolower(ltrim($name, '\\')),
			$names,
		);
	}
}
