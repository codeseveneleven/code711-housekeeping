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

namespace Code711\Code711Housekeeping\Sync;

use Code711\Code711Housekeeping\Configuration\HousekeepingConfiguration;
use Code711\Code711Housekeeping\Domain\Model\Release;

/**
 * Derives the dashboard colour class of a project from its TYPO3 version
 * and the latest release of its major version.
 */
class SeverityCalculator
{
    public const GREEN = 'bg-green';
    public const ORANGE = 'bg-orange';
    public const RED = 'bg-red';
    public const DARK_RED = 'bg-xdarkred';

    public function __construct(
        private readonly HousekeepingConfiguration $configuration,
    ) {}

    public function calculate(string $projectVersion, Release $latestRelease): string
    {
        $major = self::majorOf($projectVersion);

        if (in_array($major, $this->configuration->redVersions, true)) {
            return self::RED;
        }
        if (in_array($major, $this->configuration->orangeVersions, true)) {
            return self::ORANGE;
        }
        if ($projectVersion === $latestRelease->getVersion()) {
            return self::GREEN;
        }
        if ($latestRelease->getType() === 'security') {
            return self::DARK_RED;
        }
        return self::ORANGE;
    }

    private static function majorOf(string $version): string
    {
        $dot = strpos($version, '.');
        return $dot === false ? $version : substr($version, 0, $dot);
    }
}
