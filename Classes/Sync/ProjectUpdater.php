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
use Code711\Code711Housekeeping\Domain\Model\Project;
use Code711\Code711Housekeeping\Domain\Repository\ProjectRepository;
use Code711\Code711Housekeeping\Git\GitlabLockReader;
use Code711\Code711Housekeeping\Http\Typo3ReleaseClient;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface;

/**
 * Syncs one project with its repository and the release sources and
 * persists the result. Used by the CLI command and the DataHandler hook.
 */
class ProjectUpdater implements LoggerAwareInterface
{
    use LoggerAwareTrait;

    public function __construct(
        private readonly HousekeepingConfiguration $configuration,
        private readonly ProjectRepository $projectRepository,
        private readonly PersistenceManagerInterface $persistenceManager,
        private readonly GitlabLockReader $lockReader,
        private readonly PackageSynchronizer $packageSynchronizer,
        private readonly Typo3ReleaseClient $typo3ReleaseClient,
        private readonly SeverityCalculator $severityCalculator,
    ) {}

    /**
     * @throws \InvalidArgumentException if the extension configuration is incomplete or no Git token is available
     * @throws \Throwable if the Git server rejects the request
     */
    public function update(int $projectUid): void
    {
        $this->configuration->assertComplete();

        $project = $this->projectRepository->findByUid($projectUid);
        if (!$project instanceof Project) {
            $this->logger?->warning('Housekeeping project {uid} not found', ['uid' => $projectUid]);
            return;
        }

        if ($project->getGiturl() !== '' && $project->getGiturl() !== '0') {
            $this->logger?->info('Reading composer.lock of project {uid}', ['uid' => $projectUid]);
            $lock = $this->lockReader->read($project);
            if ($lock !== null) {
                $this->applyLock($project, $lock);
            }
        }

        if ($project->getVersion() !== '') {
            $this->logger?->info('Fetching latest TYPO3 release for project {uid}', ['uid' => $projectUid]);
            $release = $this->typo3ReleaseClient->getLatestRelease($project->getVersion());
            if ($release !== null) {
                $project->setLatest($release->getVersion());
                $project->setElts($release->isElts());
                $project->setType($release->getType());
                $project->setSeverity($this->severityCalculator->calculate($project->getVersion(), $release));
            }
        }

        $this->projectRepository->update($project);
        $this->persistenceManager->persistAll();
    }

    /**
     * @param array<mixed> $lock
     */
    private function applyLock(Project $project, array $lock): void
    {
        $php = $lock['platform-overrides']['php'] ?? null;
        if (is_string($php) && $php !== '') {
            $project->setPhp($php);
        }

        foreach ($lock['packages'] ?? [] as $item) {
            if (is_array($item) && ($item['name'] ?? '') === 'typo3/cms-core') {
                $project->setVersion(ltrim((string)($item['version'] ?? ''), 'v'));
                break;
            }
        }

        $this->packageSynchronizer->synchronize($project, $lock);
    }
}
