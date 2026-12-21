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

namespace Code711\Code711Housekeeping\Configuration;

use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;

/**
 * Extension configuration of code711_housekeeping, read once.
 *
 * Building it never fails, so services depending on it can always be
 * instantiated (e.g. the DataHandler hook on every save). Missing values
 * are reported by assertComplete() when a sync actually runs.
 */
final readonly class HousekeepingConfiguration
{
    public const EXTENSION_KEY = 'code711_housekeeping';

    /**
     * @param list<string> $orangeVersions
     * @param list<string> $redVersions
     */
    public function __construct(
        public string $typo3Url = '',
        public string $packagistUrl = '',
        public array $orangeVersions = [],
        public array $redVersions = [],
        public string $gitToken = '',
        public string $defaultBranch = '',
    ) {}

    public static function fromExtensionConfiguration(ExtensionConfiguration $extensionConfiguration): self
    {
        try {
            $settings = $extensionConfiguration->get(self::EXTENSION_KEY);
        } catch (\Throwable) {
            $settings = [];
        }

        return self::fromArray(is_array($settings) ? $settings : []);
    }

    /**
     * @param array<string, mixed> $settings
     */
    public static function fromArray(array $settings): self
    {
        return new self(
            typo3Url: self::string($settings, 'typo3Url'),
            packagistUrl: self::string($settings, 'packagistUrl'),
            orangeVersions: self::list($settings, 'orangeVersions'),
            redVersions: self::list($settings, 'redVersions'),
            gitToken: self::string($settings, 'http_auth_token'),
            defaultBranch: self::string($settings, 'defaultBranch'),
        );
    }

    /**
     * @throws \InvalidArgumentException if a value needed for a sync is missing
     */
    public function assertComplete(): void
    {
        $missing = [];
        if ($this->typo3Url === '') {
            $missing[] = 'typo3Url';
        }
        if ($this->packagistUrl === '') {
            $missing[] = 'packagistUrl';
        }
        if ($this->orangeVersions === []) {
            $missing[] = 'orangeVersions';
        }
        if ($this->redVersions === []) {
            $missing[] = 'redVersions';
        }
        if ($missing !== []) {
            throw new \InvalidArgumentException(
                'Extension configuration of ' . self::EXTENSION_KEY . ' is missing: ' . implode(', ', $missing),
                1677369373
            );
        }
    }

    /**
     * @param array<string, mixed> $settings
     */
    private static function string(array $settings, string $key): string
    {
        $value = trim((string)($settings[$key] ?? ''));
        return $value === '0' ? '' : $value;
    }

    /**
     * @param array<string, mixed> $settings
     * @return list<string>
     */
    private static function list(array $settings, string $key): array
    {
        $value = self::string($settings, $key);
        if ($value === '') {
            return [];
        }
        return array_values(array_filter(
            array_map(trim(...), explode(',', $value)),
            static fn(string $item): bool => $item !== ''
        ));
    }
}
