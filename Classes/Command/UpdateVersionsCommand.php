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

namespace Code711\Code711Housekeeping\Command;

use Code711\Code711Housekeeping\Sync\ProjectUpdater;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

#[AsCommand(
    name: 'housekeeping:update',
    description: 'Sync housekeeping projects with their Git repositories and the latest TYPO3 releases',
)]
class UpdateVersionsCommand extends Command
{
    private const PROJECT_TABLE = 'tx_code711housekeeping_domain_model_project';
    private const GROUP_TABLE = 'tx_code711housekeeping_domain_model_group';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly ProjectUpdater $projectUpdater,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setHelp(<<<'HELP'
Syncs all projects, or only those of the given group codes:

  vendor/bin/typo3 housekeeping:update
  vendor/bin/typo3 housekeeping:update code711 12bis3
HELP);

        $this->addArgument(
            'group',
            InputArgument::OPTIONAL | InputArgument::IS_ARRAY,
            'Group codes to sync; all projects if omitted'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var list<string> $groupCodes */
        $groupCodes = array_values(array_filter((array)$input->getArgument('group'), static fn(mixed $code): bool => is_string($code) && $code !== ''));

        $failed = 0;
        foreach ($this->findProjects($groupCodes) as $row) {
            $output->writeln(sprintf('running %s (%s)', $row['title'], $row['url']));
            try {
                $this->projectUpdater->update((int)$row['uid']);
            } catch (\Throwable $e) {
                $failed++;
                $output->writeln('<error>Error ' . $e->getMessage() . '</error>');
            }
        }

        return $failed > 0 ? Command::FAILURE : Command::SUCCESS;
    }

    /**
     * @param list<string> $groupCodes
     * @return list<array<string, mixed>>
     */
    private function findProjects(array $groupCodes): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::PROJECT_TABLE);
        $queryBuilder
            ->select('p.uid', 'p.title', 'p.url')
            ->from(self::PROJECT_TABLE, 'p')
            ->leftJoin('p', self::GROUP_TABLE, 'g', $queryBuilder->expr()->eq('g.uid', $queryBuilder->quoteIdentifier('p.group')))
            ->orderBy('p.title');

        if ($groupCodes !== []) {
            $queryBuilder->where(
                $queryBuilder->expr()->in('g.code', $queryBuilder->createNamedParameter($groupCodes, Connection::PARAM_STR_ARRAY))
            );
        }

        return $queryBuilder->executeQuery()->fetchAllAssociative();
    }
}
