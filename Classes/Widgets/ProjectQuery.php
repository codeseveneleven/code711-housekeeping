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

namespace Code711\Code711Housekeeping\Widgets;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * Projects (and their packages) as shown by the dashboard widgets,
 * filtered by group codes and sorted by allowed fields only.
 */
class ProjectQuery
{
    private const PROJECT_TABLE = 'tx_code711housekeeping_domain_model_project';
    private const GROUP_TABLE = 'tx_code711housekeeping_domain_model_group';
    private const PACKAGE_TABLE = 'tx_code711housekeeping_domain_model_package';

    public const SORTABLE_FIELDS = ['title', 'version', 'latest', 'severity', 'php', 'type'];

    public function __construct(
        private readonly ConnectionPool $connectionPool,
    ) {}

    /**
     * @param array<mixed> $options widget options with optional 'groups' (list of group codes) and 'sorting' (list of "field direction")
     * @return list<array<string, mixed>>
     */
    public function findProjects(array $options): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::PROJECT_TABLE);
        $queryBuilder
            ->select('p.*')
            ->from(self::PROJECT_TABLE, 'p')
            ->join('p', self::GROUP_TABLE, 'g', $queryBuilder->expr()->eq('g.uid', $queryBuilder->quoteIdentifier('p.group')));

        $groups = array_values(array_filter((array)($options['groups'] ?? []), static fn(mixed $code): bool => is_string($code) && $code !== ''));
        if ($groups !== []) {
            $queryBuilder->where(
                $queryBuilder->expr()->in('g.code', $queryBuilder->createNamedParameter($groups, Connection::PARAM_STR_ARRAY))
            );
        }

        foreach (self::parseSorting((array)($options['sorting'] ?? [])) as [$field, $direction]) {
            $queryBuilder->addOrderBy('p.' . $field, $direction);
        }

        return $queryBuilder->executeQuery()->fetchAllAssociative();
    }

    /**
     * @param list<int> $projectUids
     * @return array<int, list<array<string, mixed>>> packages grouped by project uid
     */
    public function findPackagesByProject(array $projectUids): array
    {
        if ($projectUids === []) {
            return [];
        }
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::PACKAGE_TABLE);
        $rows = $queryBuilder
            ->select('*')
            ->from(self::PACKAGE_TABLE)
            ->where(
                $queryBuilder->expr()->in('parentid', $queryBuilder->createNamedParameter($projectUids, Connection::PARAM_INT_ARRAY))
            )
            ->orderBy('uid')
            ->executeQuery()
            ->fetchAllAssociative();

        $packages = [];
        foreach ($rows as $row) {
            $packages[(int)$row['parentid']][] = $row;
        }
        return $packages;
    }

    /**
     * Turns sort options like "severity desc" into [field, direction] pairs.
     * Unknown fields and directions other than ASC/DESC are ignored.
     *
     * @param array<mixed> $sorting
     * @return list<array{string, 'ASC'|'DESC'}>
     */
    public static function parseSorting(array $sorting): array
    {
        $result = [];
        foreach ($sorting as $option) {
            if (!is_string($option)) {
                continue;
            }
            $parts = preg_split('/\s+/', trim($option)) ?: [];
            $field = strtolower($parts[0] ?? '');
            $direction = strtoupper($parts[1] ?? 'ASC');
            if (count($parts) > 2 || !in_array($field, self::SORTABLE_FIELDS, true) || !in_array($direction, ['ASC', 'DESC'], true)) {
                continue;
            }
            $result[] = [$field, $direction];
        }
        return $result;
    }
}
