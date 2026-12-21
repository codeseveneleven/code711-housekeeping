<?php

declare(strict_types=1);

/*
 * This file is part of the TYPO3 project.
 * (c) 2026 B-Factor GmbH
 *          Sudhaus7
 *          12bis3
 *          Code711.de
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 * The TYPO3 project - inspiring people to share!
 * @copyright https://code711.de/
 *
 */

namespace Code711\Code711Housekeeping\Tests\Unit\Configuration;

use Code711\Code711Housekeeping\Configuration\HousekeepingConfiguration;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class HousekeepingConfigurationTest extends UnitTestCase
{
    #[Test]
    public function fromArrayReadsAllValues(): void
    {
        $configuration = HousekeepingConfiguration::fromArray([
            'typo3Url' => 'https://get.typo3.org/v1/api/',
            'packagistUrl' => 'https://repo.packagist.org/p2/',
            'orangeVersions' => '10',
            'redVersions' => ' 8, 9 ,',
            'http_auth_token' => 'token',
            'defaultBranch' => 'main',
        ]);

        self::assertSame('https://get.typo3.org/v1/api/', $configuration->typo3Url);
        self::assertSame('https://repo.packagist.org/p2/', $configuration->packagistUrl);
        self::assertSame(['10'], $configuration->orangeVersions);
        self::assertSame(['8', '9'], $configuration->redVersions);
        self::assertSame('token', $configuration->gitToken);
        self::assertSame('main', $configuration->defaultBranch);
    }

    #[Test]
    public function completeConfigurationPassesAssertion(): void
    {
        $this->expectNotToPerformAssertions();
        HousekeepingConfiguration::fromArray([
            'typo3Url' => 'https://get.typo3.org/v1/api/',
            'packagistUrl' => 'https://repo.packagist.org/p2/',
            'orangeVersions' => '10',
            'redVersions' => '8,9',
        ])->assertComplete();
    }

    #[Test]
    public function gitTokenIsNotRequiredForAssertion(): void
    {
        $this->expectNotToPerformAssertions();
        HousekeepingConfiguration::fromArray([
            'typo3Url' => 'u',
            'packagistUrl' => 'p',
            'orangeVersions' => '10',
            'redVersions' => '9',
            'http_auth_token' => '',
        ])->assertComplete();
    }

    #[Test]
    public function missingValuesAreNamedInException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionCode(1677369373);
        $this->expectExceptionMessage('typo3Url, packagistUrl, orangeVersions, redVersions');
        HousekeepingConfiguration::fromArray(['typo3Url' => '0'])->assertComplete();
    }

    #[Test]
    public function unreadableExtensionConfigurationYieldsEmptyConfiguration(): void
    {
        $extensionConfiguration = self::createStub(ExtensionConfiguration::class);
        $extensionConfiguration->method('get')->willThrowException(new \RuntimeException('not configured'));

        $configuration = HousekeepingConfiguration::fromExtensionConfiguration($extensionConfiguration);

        self::assertSame('', $configuration->typo3Url);
        self::assertSame([], $configuration->redVersions);
    }
}
