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

use Code711\Code711Housekeeping\Domain\Model\Package;
use Code711\Code711Housekeeping\Domain\Model\Project;
use Code711\Code711Housekeeping\Http\PackagistClient;
use TYPO3\CMS\Extbase\Persistence\ObjectStorage;

/**
 * Mirrors the TYPO3 extensions of a composer.lock into the packages of a
 * project: missing ones are added, existing ones updated, packages no longer
 * in the lock removed. Packages are matched by name.
 */
class PackageSynchronizer
{
    public const EXTENSION_TYPE = 'typo3-cms-extension';

    public function __construct(
        private readonly PackagistClient $packagistClient,
    ) {}

    /**
     * @param array<mixed> $lock decoded composer.lock
     */
    public function synchronize(Project $project, array $lock): void
    {
        $lockVersions = self::extensionVersions($lock);

        $packages = $project->getPackages();
        if ($packages === null) {
            $packages = new ObjectStorage();
            $project->setPackages($packages);
        }

        $existing = [];
        foreach ($packages->toArray() as $package) {
            $name = $package->getTitle();
            if (!isset($lockVersions[$name]) || isset($existing[$name])) {
                $packages->detach($package);
                continue;
            }
            $existing[$name] = $package;
        }

        foreach ($lockVersions as $name => $version) {
            $package = $existing[$name] ?? null;
            if ($package === null) {
                $package = new Package();
                $package->setTitle($name);
                $packages->attach($package);
            }
            $package->setVersion($version);

            $latest = $this->packagistClient->getLatestVersion($name);
            if ($latest !== null) {
                $package->setLatest($latest);
            }
        }
    }

    /**
     * @param array<mixed> $lock
     * @return array<string, string> extension package name => locked version
     */
    public static function extensionVersions(array $lock): array
    {
        $versions = [];
        foreach ($lock['packages'] ?? [] as $item) {
            if (!is_array($item) || ($item['type'] ?? '') !== self::EXTENSION_TYPE) {
                continue;
            }
            $name = (string)($item['name'] ?? '');
            if ($name !== '') {
                $versions[$name] = (string)($item['version'] ?? '');
            }
        }
        return $versions;
    }
}
