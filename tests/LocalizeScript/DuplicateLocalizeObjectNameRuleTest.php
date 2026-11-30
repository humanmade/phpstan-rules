<?php

declare(strict_types=1);

namespace HM\PHPStan\Tests\LocalizeScript;

use HM\PHPStan\LocalizeScript\DuplicateLocalizeObjectNameRule;
use HM\PHPStan\LocalizeScript\LocalizeScriptCollector;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<DuplicateLocalizeObjectNameRule>
 */
final class DuplicateLocalizeObjectNameRuleTest extends RuleTestCase
{
	protected function getRule(): Rule
	{
		return new DuplicateLocalizeObjectNameRule();
	}

	protected function getCollectors(): array
	{
		return [new LocalizeScriptCollector($this->createReflectionProvider())];
	}

	public static function getAdditionalConfigFiles(): array
	{
		return [__DIR__ . '/../../vendor/szepeviktor/phpstan-wordpress/extension.neon'];
	}

	public function testDuplicateAcrossHandlesAndFiles(): void
	{
		$setup = __DIR__ . '/data/theme-setup.php';
		$map = __DIR__ . '/data/map-block.php';

		$errors = $this->gatherAnalyserErrors([$setup, $map]);
		$actual = array_map(
			static fn ($error): string => basename($error->getFilePath()) . ':' . $error->getLine() . ' ' . $error->getMessage(),
			$errors,
		);
		sort($actual);

		$this->assertSame([
			'map-block.php:8 wp_localize_script() object name "themeVars" is also used for script handles "theme-main", "theme-counter". The last script printed replaces the others\' data.',
			'theme-setup.php:6 wp_localize_script() object name "themeVars" is also used for script handles "theme-counter", "map-block". The last script printed replaces the others\' data.',
			'theme-setup.php:7 wp_localize_script() object name "themeVars" is also used for script handles "theme-main", "map-block". The last script printed replaces the others\' data.',
		], $actual);
	}
}
