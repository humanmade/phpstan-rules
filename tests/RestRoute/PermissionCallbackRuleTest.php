<?php

declare(strict_types=1);

namespace HM\PHPStan\Tests\RestRoute;

use HM\PHPStan\RestRoute\PermissionCallbackRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<PermissionCallbackRule>
 */
final class PermissionCallbackRuleTest extends RuleTestCase
{
	protected function getRule(): Rule
	{
		return new PermissionCallbackRule($this->createReflectionProvider());
	}

	public static function getAdditionalConfigFiles(): array
	{
		return [__DIR__ . '/../../vendor/szepeviktor/phpstan-wordpress/extension.neon'];
	}

	public function testRule(): void
	{
		$this->analyse([__DIR__ . '/data/routes.php'], [
			[
				'REST route "example/v1/items" accepts POST, but its permission_callback always returns true, so anyone can call it.',
				18,
				'If the route is public on purpose, ignore this line and say how the route is protected.',
			],
			[
				'REST route "example/v1/items/(?P<id>\d+)" accepts PUT, PATCH, but its permission_callback always returns true, so anyone can call it.',
				24,
				'If the route is public on purpose, ignore this line and say how the route is protected.',
			],
			[
				'REST route "example/v1/legacy" has no permission_callback, so WordPress lets anyone call it.',
				43,
				'Use \'__return_true\' if the route is public on purpose.',
			],
			[
				'REST route "example/v1/hook" accepts POST, but its permission_callback always returns true, so anyone can call it.',
				48,
				'If the route is public on purpose, ignore this line and say how the route is protected.',
			],
			[
				'REST route "(dynamic)" accepts POST, but its permission_callback always returns true, so anyone can call it.',
				61,
				'If the route is public on purpose, ignore this line and say how the route is protected.',
			],
			[
				'REST route "example/v1/named" accepts POST, but its permission_callback always returns true, so anyone can call it.',
				74,
				'If the route is public on purpose, ignore this line and say how the route is protected.',
			],
		]);
	}
}
