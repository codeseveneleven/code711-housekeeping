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
use Code711\Code711Housekeeping\Domain\Model\Project;
use Code711\Code711Housekeeping\Domain\Model\Release;
use Code711\Code711Housekeeping\Domain\Repository\ProjectRepository;
use Code711\Code711Housekeeping\Git\GitlabLockReader;
use Code711\Code711Housekeeping\Http\Typo3ReleaseClient;
use Code711\Code711Housekeeping\Sync\PackageSynchronizer;
use Code711\Code711Housekeeping\Sync\ProjectUpdater;
use Code711\Code711Housekeeping\Sync\SeverityCalculator;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class ProjectUpdaterTest extends UnitTestCase
{
    private HousekeepingConfiguration $configuration;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configuration = new HousekeepingConfiguration(
            typo3Url: 'https://get.typo3.org/v1/api/',
            packagistUrl: 'https://repo.packagist.org/p2/',
            orangeVersions: ['12'],
            redVersions: ['11'],
            gitToken: 'token',
            defaultBranch: 'main',
        );
    }

    #[Test]
    public function lockAndReleaseAreAppliedAndPersisted(): void
    {
        $project = $this->project('https://git.example.org/group/project', '13.4.1');
        $lock = [
            'platform-overrides' => ['php' => '8.4'],
            'packages' => [['name' => 'typo3/cms-core', 'version' => 'v14.3.14', 'type' => 'typo3-cms-framework']],
        ];

        $lockReader = self::createStub(GitlabLockReader::class);
        $lockReader->method('read')->willReturn($lock);
        $synchronizer = $this->createMock(PackageSynchronizer::class);
        $synchronizer->expects(self::once())->method('synchronize')->with($project, $lock);
        $releaseClient = $this->createMock(Typo3ReleaseClient::class);
        $releaseClient->expects(self::once())->method('getLatestRelease')->with('14.3.14')
            ->willReturn($this->release('14.3.14', 'regular'));

        $this->subject($project, $lockReader, $synchronizer, $releaseClient, persists: true)->update(1);

        self::assertSame('14.3.14', $project->getVersion());
        self::assertSame('8.4', $project->getPhp());
        self::assertSame('14.3.14', $project->getLatest());
        self::assertSame('regular', $project->getType());
        self::assertSame('bg-green', $project->getSeverity());
    }

    #[Test]
    public function missingLockKeepsVersionAndPackages(): void
    {
        $project = $this->project('https://git.example.org/group/project', '13.4.1');

        $lockReader = self::createStub(GitlabLockReader::class);
        $lockReader->method('read')->willReturn(null);
        $synchronizer = $this->createMock(PackageSynchronizer::class);
        $synchronizer->expects(self::never())->method('synchronize');
        $releaseClient = $this->createMock(Typo3ReleaseClient::class);
        $releaseClient->expects(self::once())->method('getLatestRelease')->with('13.4.1')
            ->willReturn($this->release('13.4.20', 'security'));

        $this->subject($project, $lockReader, $synchronizer, $releaseClient, persists: true)->update(1);

        self::assertSame('13.4.1', $project->getVersion());
        self::assertSame('bg-xdarkred', $project->getSeverity());
    }

    #[Test]
    public function projectWithoutGitUrlOnlyLooksUpRelease(): void
    {
        $project = $this->project('', '12.4.4');

        $lockReader = $this->createMock(GitlabLockReader::class);
        $lockReader->expects(self::never())->method('read');
        $releaseClient = self::createStub(Typo3ReleaseClient::class);
        $releaseClient->method('getLatestRelease')->willReturn($this->release('12.4.40', 'regular'));

        $this->subject($project, $lockReader, self::createStub(PackageSynchronizer::class), $releaseClient, persists: true)->update(1);

        self::assertSame('12.4.40', $project->getLatest());
        self::assertSame('bg-orange', $project->getSeverity());
    }

    #[Test]
    public function unavailableReleaseApiKeepsReleaseFields(): void
    {
        $project = $this->project('', '13.4.1');
        $project->setLatest('13.4.10');
        $project->setType('regular');
        $project->setSeverity('bg-orange');

        $releaseClient = self::createStub(Typo3ReleaseClient::class);
        $releaseClient->method('getLatestRelease')->willReturn(null);

        $this->subject($project, self::createStub(GitlabLockReader::class), self::createStub(PackageSynchronizer::class), $releaseClient, persists: true)->update(1);

        self::assertSame('13.4.10', $project->getLatest());
        self::assertSame('regular', $project->getType());
        self::assertSame('bg-orange', $project->getSeverity());
    }

    #[Test]
    public function incompleteConfigurationStopsBeforeAnyLookup(): void
    {
        $this->configuration = new HousekeepingConfiguration();
        $releaseClient = $this->createMock(Typo3ReleaseClient::class);
        $releaseClient->expects(self::never())->method('getLatestRelease');

        $this->expectException(\InvalidArgumentException::class);
        $this->subject($this->project('', '13.4.1'), self::createStub(GitlabLockReader::class), self::createStub(PackageSynchronizer::class), $releaseClient, persists: false)->update(1);
    }

    private function subject(
        Project $project,
        GitlabLockReader $lockReader,
        PackageSynchronizer $synchronizer,
        Typo3ReleaseClient $releaseClient,
        bool $persists,
    ): ProjectUpdater {
        $repository = $this->createMock(ProjectRepository::class);
        $repository->method('findByUid')->willReturn($project);
        $repository->expects($persists ? self::once() : self::never())->method('update')->with($project);
        $persistenceManager = $this->createMock(PersistenceManagerInterface::class);
        $persistenceManager->expects($persists ? self::once() : self::never())->method('persistAll');

        return new ProjectUpdater(
            $this->configuration,
            $repository,
            $persistenceManager,
            $lockReader,
            $synchronizer,
            $releaseClient,
            new SeverityCalculator($this->configuration),
        );
    }

    private function project(string $gitUrl, string $version): Project
    {
        $project = new Project();
        $project->setGiturl($gitUrl);
        $project->setVersion($version);
        return $project;
    }

    private function release(string $version, string $type): Release
    {
        $release = new Release();
        $release->setVersion($version);
        $release->setType($type);
        return $release;
    }
}
