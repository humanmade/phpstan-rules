<?php

declare(strict_types=1);

namespace HM\PHPStan\Tests\RequestHandler;

use HM\PHPStan\RequestHandler\MissingCapabilityRule;
use HM\PHPStan\RequestHandler\MissingNonceRule;
use PHPStan\Rules\Rule;

/**
 * Runs both request-handler rules with the opt-in save_post hooks added to the config.
 *
 * @extends RequestHandlerTestCase<MissingCapabilityRule|MissingNonceRule>
 */
final class SavePostHooksTest extends RequestHandlerTestCase
{
	private bool $nonceRule = false;

	protected function getRule(): Rule
	{
		return $this->nonceRule
			? new MissingNonceRule($this->createScanner())
			: new MissingCapabilityRule($this->createScanner());
	}

	public static function getAdditionalConfigFiles(): array
	{
		return [...parent::getAdditionalConfigFiles(), __DIR__ . '/save-post-hooks.neon'];
	}

	public function testCapability(): void
	{
		$this->assertSame([
			'save-post-meta.php:6 Handler Example\save_meta() for hook "save_post" reads request input and writes data, but never reaches a capability check.',
		], $this->errorsFor(['save-post-meta.php']));
	}

	public function testNonce(): void
	{
		$this->nonceRule = true;

		$this->assertSame([
			'save-post-meta.php:6 Handler Example\save_meta() for hook "save_post" writes data, but never reaches a nonce check.',
		], $this->errorsFor(['save-post-meta.php']));
	}
}
