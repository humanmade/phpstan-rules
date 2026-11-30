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

	/**
	 * Loads the trait fixtures so reflection can resolve the classes that use the trait.
	 */
	public static function setUpBeforeClass(): void
	{
		parent::setUpBeforeClass();

		require_once __DIR__ . '/data/trait-localize.php';
		require_once __DIR__ . '/data/trait-localize-users.php';
	}

	public static function getAdditionalConfigFiles(): array
	{
		return [
			__DIR__ . '/../../vendor/szepeviktor/phpstan-wordpress/extension.neon',
			__DIR__ . '/../../rules.neon',
		];
	}

	public function testDuplicateWithinOneFunction(): void
	{
		$this->assertSame([
			'theme-setup.php:6 wp_localize_script() object name "themeVars" is also used for script handle "theme-counter". The last script printed replaces the others\' data.',
			'theme-setup.php:7 wp_localize_script() object name "themeVars" is also used for script handle "theme-main". The last script printed replaces the others\' data.',
		], $this->errorsFor(['theme-setup.php', 'map-block.php']));
	}

	public function testSameNameInDifferentFunctionsIsNotReported(): void
	{
		$this->assertSame([], $this->errorsFor(['same-name-two-functions.php']));
	}

	public function testDuplicateWithinOneClosure(): void
	{
		$this->assertSame([
			'closure-localize.php:7 wp_localize_script() object name "widgetVars" is also used for script handle "widget-b". The last script printed replaces the others\' data.',
			'closure-localize.php:8 wp_localize_script() object name "widgetVars" is also used for script handle "widget-a". The last script printed replaces the others\' data.',
		], $this->errorsFor(['closure-localize.php']));
	}

	public function testTraitCallsAreReportedOnceInTheTraitFile(): void
	{
		$this->assertSame([
			'trait-localize.php:7 wp_localize_script() object name "traitVars" is also used for script handle "trait-two". The last script printed replaces the others\' data.',
			'trait-localize.php:8 wp_localize_script() object name "traitVars" is also used for script handle "trait-one". The last script printed replaces the others\' data.',
		], $this->errorsFor(['trait-localize-users.php', 'trait-localize.php']));
	}

	public function testHandlesOfOneCallAreNotCompared(): void
	{
		$this->assertSame([], $this->errorsFor(['union-handle.php']));
	}

	public function testNamedArguments(): void
	{
		$this->assertSame([
			'named-arguments.php:6 wp_localize_script() object name "namedVars" is also used for script handle "named-two". The last script printed replaces the others\' data.',
			'named-arguments.php:7 wp_localize_script() object name "namedVars" is also used for script handle "named-one". The last script printed replaces the others\' data.',
		], $this->errorsFor(['named-arguments.php']));
	}

	/**
	 * @param list<string> $fixtures
	 * @return list<string>
	 */
	private function errorsFor(array $fixtures): array
	{
		$files = array_map(static fn (string $fixture): string => __DIR__ . '/data/' . $fixture, $fixtures);
		$actual = array_map(
			static fn ($error): string => basename($error->getFilePath()) . ':' . $error->getLine() . ' ' . $error->getMessage(),
			$this->gatherAnalyserErrors($files),
		);
		sort($actual);

		return $actual;
	}
}
