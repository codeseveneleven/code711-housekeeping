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
use TYPO3\CMS\Core\Http\RequestFactory;

/**
 * Looks up the latest version of a composer package on the configured
 * Packagist metadata endpoint (repo.packagist.org/p2/ by default).
 */
class PackagistClient
{
    public function __construct(
        private readonly RequestFactory $requestFactory,
        private readonly HousekeepingConfiguration $configuration,
    ) {}

    public function getLatestVersion(string $package): ?string
    {
        if ($package === '' || $this->configuration->packagistUrl === '') {
            return null;
        }

        $result = JsonResponseReader::read(
            $this->requestFactory,
            $this->configuration->packagistUrl . $package . '.json'
        );
        $version = $result['packages'][$package][0]['version'] ?? null;

        return is_string($version) && $version !== '' ? $version : null;
    }
}
