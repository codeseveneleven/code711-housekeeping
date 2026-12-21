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

namespace Code711\Code711Housekeeping\Tests\Unit\Sync;

use Code711\Code711Housekeeping\Configuration\HousekeepingConfiguration;
use Code711\Code711Housekeeping\Domain\Model\Release;
use Code711\Code711Housekeeping\Sync\SeverityCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class SeverityCalculatorTest extends UnitTestCase
{
    public static function severityDataProvider(): array
    {
        return [
            'redsimple' => ['bg-red', '8.7.32', '8.7.32', 'regular'],
            'orangesimple' => ['bg-orange', '10.4.36', '10.4.36', 'regular'],
            'greensimple' => ['bg-green', '11.5.25', '11.5.25', 'regular'],
            'darkred' => ['bg-xdarkred', '11.5.24', '11.5.25', 'security'],
            'test61' => ['bg-red', '6.1.12', '6.1.12', 'regular'],
            'test62' => ['bg-red', '6.2.31', '6.2.31', 'regular'],
            'test122' => ['bg-orange', '12.2.0', '12.3.0', 'regular'],
            'test123' => ['bg-green', '12.3.0', '12.3.0', 'regular'],
            'red wins over security release' => ['bg-red', '9.5.39', '9.5.40', 'security'],
        ];
    }

    #[Test]
    #[DataProvider('severityDataProvider')]
    public function severityFollowsConfiguredRules(string $expected, string $projectVersion, string $latestVersion, string $type): void
    {
        $subject = new SeverityCalculator(new HousekeepingConfiguration(
            orangeVersions: ['10'],
            redVersions: ['6', '7', '8', '9'],
        ));
        $release = new Release();
        $release->setVersion($latestVersion);
        $release->setType($type);

        self::assertSame($expected, $subject->calculate($projectVersion, $release));
    }
}
