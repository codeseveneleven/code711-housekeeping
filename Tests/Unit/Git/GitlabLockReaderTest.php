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

namespace Code711\Code711Housekeeping\Tests\Unit\Git;

use Code711\Code711Housekeeping\Configuration\HousekeepingConfiguration;
use Code711\Code711Housekeeping\Domain\Model\Group;
use Code711\Code711Housekeeping\Domain\Model\Project;
use Code711\Code711Housekeeping\Git\GitlabClientFactory;
use Code711\Code711Housekeeping\Git\GitlabLockReader;
use Gitlab\Api\RepositoryFiles;
use Gitlab\Client;
use Gitlab\Exception\RuntimeException as GitlabRuntimeException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class GitlabLockReaderTest extends UnitTestCase
{
    public static function gitUrlDataProvider(): array
    {
        return [
            'plain' => ['https://git.example.org/', 'group/project', 'https://git.example.org/group/project'],
            'subgroup with slash' => ['https://git.example.org/', 'group/sub/project', 'https://git.example.org/group/sub/project/'],
            'with port' => ['https://git.example.org:8443/', 'group/project', 'https://git.example.org:8443/group/project'],
            'with .git' => ['https://git.example.org/', 'group/project', 'https://git.example.org/group/project.git'],
        ];
    }

    #[Test]
    #[DataProvider('gitUrlDataProvider')]
    public function hostAndProjectPathAreTakenFromGitUrl(string $host, string $path, string $gitUrl): void
    {
        self::assertSame($host, GitlabLockReader::hostOf($gitUrl));
        self::assertSame($path, GitlabLockReader::projectPathOf($gitUrl));
    }

    #[Test]
    public function projectTokenWins(): void
    {
        $project = $this->project(projectToken: 'project', groupToken: 'group');
        self::assertSame('project', $this->subject(gitToken: 'config')->resolveToken($project));
    }

    #[Test]
    public function groupTokenIsUsedWithoutProjectToken(): void
    {
        $project = $this->project(groupToken: 'group');
        self::assertSame('group', $this->subject(gitToken: 'config')->resolveToken($project));
    }

    #[Test]
    public function configuredTokenIsUsedForProjectWithoutGroup(): void
    {
        $project = $this->project();
        self::assertNull($project->getGroup());
        self::assertSame('config', $this->subject(gitToken: 'config')->resolveToken($project));
    }

    #[Test]
    public function projectBranchWinsOverDefaultBranch(): void
    {
        $project = $this->project(branch: 'develop');
        self::assertSame('develop', $this->subject(defaultBranch: 'main')->resolveBranch($project));
        self::assertSame('main', $this->subject(defaultBranch: 'main')->resolveBranch($this->project()));
    }

    #[Test]
    public function lockIsReadFromResolvedProjectAndBranch(): void
    {
        $files = $this->createMock(RepositoryFiles::class);
        $files->expects(self::once())
            ->method('getRawFile')
            ->with('group/project', 'composer.lock', 'main')
            ->willReturn('{"packages":[{"name":"typo3/cms-core","version":"v14.3.14"}]}');

        $lock = $this->subjectWithFiles($files, 'https://git.example.org/', 'config')
            ->read($this->project());

        self::assertSame('typo3/cms-core', $lock['packages'][0]['name'] ?? null);
    }

    #[Test]
    public function missingLockFileYieldsNull(): void
    {
        $files = self::createStub(RepositoryFiles::class);
        $files->method('getRawFile')->willThrowException(new GitlabRuntimeException('404 File Not Found', 404));

        self::assertNull($this->subjectWithFiles($files, 'https://git.example.org/', 'config')->read($this->project()));
    }

    #[Test]
    public function rejectedTokenIsReported(): void
    {
        $files = self::createStub(RepositoryFiles::class);
        $files->method('getRawFile')->willThrowException(new GitlabRuntimeException('401 Unauthorized', 401));

        $this->expectException(GitlabRuntimeException::class);
        $this->subjectWithFiles($files, 'https://git.example.org/', 'config')->read($this->project());
    }

    #[Test]
    public function missingTokenIsReported(): void
    {
        $clientFactory = $this->createMock(GitlabClientFactory::class);
        $clientFactory->expects(self::never())->method('create');

        $this->expectException(\InvalidArgumentException::class);
        (new GitlabLockReader($clientFactory, new HousekeepingConfiguration()))->read($this->project());
    }

    private function project(string $projectToken = '', ?string $groupToken = null, string $branch = ''): Project
    {
        $project = new Project();
        $project->setTitle('Project');
        $project->setGiturl('https://git.example.org/group/project');
        $project->setGittoken($projectToken);
        $project->setGitbranch($branch);
        if ($groupToken !== null) {
            $group = new Group();
            $group->setGittoken($groupToken);
            $project->setGroup($group);
        }
        return $project;
    }

    private function subject(string $gitToken = '', string $defaultBranch = 'main'): GitlabLockReader
    {
        return new GitlabLockReader(
            self::createStub(GitlabClientFactory::class),
            new HousekeepingConfiguration(gitToken: $gitToken, defaultBranch: $defaultBranch)
        );
    }

    private function subjectWithFiles(RepositoryFiles $files, string $expectedHost, string $expectedToken): GitlabLockReader
    {
        $client = self::createStub(Client::class);
        $client->method('repositoryFiles')->willReturn($files);
        $clientFactory = $this->createMock(GitlabClientFactory::class);
        $clientFactory->expects(self::once())->method('create')->with($expectedHost, $expectedToken)->willReturn($client);

        return new GitlabLockReader($clientFactory, new HousekeepingConfiguration(gitToken: 'config', defaultBranch: 'main'));
    }
}
