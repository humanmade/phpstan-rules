<?php

declare(strict_types=1);

namespace HM\PHPStan\Tests\RequestHandler;

use HM\PHPStan\RequestHandler\CallAnalyser;
use HM\PHPStan\RequestHandler\CallbackResolver;
use HM\PHPStan\RequestHandler\CallGraphCollector;
use HM\PHPStan\RequestHandler\ClosureAnalyser;
use HM\PHPStan\RequestHandler\FunctionDefinitionCollector;
use HM\PHPStan\RequestHandler\HandlerScanner;
use HM\PHPStan\RequestHandler\HookRegistrationCollector;
use HM\PHPStan\RequestHandler\MethodDefinitionCollector;
use HM\PHPStan\RequestHandler\RequestHandlerConfig;
use HM\PHPStan\RequestHandler\RequestInputCollector;
use PHPStan\Testing\RuleTestCase;

/**
 * @template TRule of \PHPStan\Rules\Rule
 * @extends RuleTestCase<TRule>
 */
abstract class RequestHandlerTestCase extends RuleTestCase
{
	/**
	 * Loads the fixtures so reflection can resolve the functions and classes they declare.
	 * They only declare symbols; nothing in them runs.
	 */
	public static function setUpBeforeClass(): void
	{
		parent::setUpBeforeClass();

		foreach (glob(__DIR__ . '/data/*.php') ?: [] as $fixture) {
			require_once $fixture;
		}
	}

	public static function getAdditionalConfigFiles(): array
	{
		return [
			__DIR__ . '/../../vendor/szepeviktor/phpstan-wordpress/extension.neon',
			__DIR__ . '/../../rules.neon',
		];
	}

	protected function getCollectors(): array
	{
		$config = $this->getConfig();
		$provider = $this->createReflectionProvider();
		$analyser = new CallAnalyser($provider, $config);

		return [
			new HookRegistrationCollector($provider, $config, new CallbackResolver($provider), new ClosureAnalyser($analyser)),
			new CallGraphCollector($analyser),
			new RequestInputCollector($analyser),
			new FunctionDefinitionCollector(),
			new MethodDefinitionCollector(),
		];
	}

	/**
	 * The scanner every rule under test is built from.
	 */
	protected function createScanner(): HandlerScanner
	{
		return new HandlerScanner($this->getConfig());
	}

	/**
	 * The defaults from rules.neon.
	 */
	protected function getConfig(): RequestHandlerConfig
	{
		return self::getContainer()->getByType(RequestHandlerConfig::class);
	}

	/**
	 * @param list<string> $fixtures File names inside data/.
	 * @return list<string> Sorted `file:line message` entries.
	 */
	protected function errorsFor(array $fixtures): array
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
