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

namespace Code711\Code711Housekeeping\Http;

use Code711\Code711Housekeeping\Configuration\HousekeepingConfiguration;
use Code711\Code711Housekeeping\Domain\Model\Release;
use TYPO3\CMS\Core\Http\RequestFactory;

/**
 * Looks up the latest release of a TYPO3 major version on the configured
 * TYPO3 API (get.typo3.org by default).
 */
class Typo3ReleaseClient
{
    public function __construct(
        private readonly RequestFactory $requestFactory,
        private readonly HousekeepingConfiguration $configuration,
    ) {}

    /**
     * Major version used for the release lookup: "13" for "13.4.2",
     * "6.2" for "6.2.31" (TYPO3 6 releases are grouped by minor version).
     */
    public static function majorOf(string $projectVersion): string
    {
        $projectVersion = trim($projectVersion);
        $dot = strpos($projectVersion, '.');
        if ($dot === false) {
            return $projectVersion;
        }
        $major = substr($projectVersion, 0, $dot);
        if ($major === '6') {
            return substr($projectVersion, 0, 3);
        }
        return $major;
    }

    public function getLatestRelease(string $projectVersion): ?Release
    {
        $major = self::majorOf($projectVersion);
        if ($major === '' || $this->configuration->typo3Url === '') {
            return null;
        }

        $result = JsonResponseReader::read(
            $this->requestFactory,
            $this->configuration->typo3Url . 'major/' . $major . '/release/latest'
        );
        if ($result === null) {
            return null;
        }

        $release = new Release();
        $release->setType((string)($result['type'] ?? ''));
        $release->setElts((bool)($result['elts'] ?? false));
        $release->setVersion((string)($result['version'] ?? ''));
        return $release;
    }
}
