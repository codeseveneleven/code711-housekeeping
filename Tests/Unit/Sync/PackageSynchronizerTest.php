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

use Code711\Code711Housekeeping\Domain\Model\Package;
use Code711\Code711Housekeeping\Domain\Model\Project;
use Code711\Code711Housekeeping\Http\PackagistClient;
use Code711\Code711Housekeeping\Sync\PackageSynchronizer;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class PackageSynchronizerTest extends UnitTestCase
{
    #[Test]
    public function newPackageFromLockIsAdded(): void
    {
        $project = new Project();

        $this->subject(['vendor/a' => '2.0.0'])->synchronize($project, $this->lock(['vendor/a' => '1.0.0']));

        self::assertSame(['vendor/a' => ['1.0.0', '2.0.0']], $this->packagesOf($project));
    }

    #[Test]
    public function changedVersionIsUpdatedOnExistingPackage(): void
    {
        $project = new Project();
        $existing = $this->package('vendor/a', '1.0.0', '1.0.0');
        $project->addPackage($existing);

        $this->subject(['vendor/a' => '1.2.0'])->synchronize($project, $this->lock(['vendor/a' => '1.2.0']));

        self::assertSame(['vendor/a' => ['1.2.0', '1.2.0']], $this->packagesOf($project));
        self::assertTrue($project->getPackages()?->contains($existing));
    }

    #[Test]
    public function packageNoLongerInLockIsRemoved(): void
    {
        $project = new Project();
        $project->addPackage($this->package('vendor/a', '1.0.0', '1.0.0'));
        $project->addPackage($this->package('vendor/b', '1.0.0', '1.0.0'));

        $this->subject([])->synchronize($project, $this->lock(['vendor/a' => '1.0.0']));

        self::assertSame(['vendor/a'], array_keys($this->packagesOf($project)));
    }

    #[Test]
    public function duplicatePackagesAreReducedToOne(): void
    {
        $project = new Project();
        $project->addPackage($this->package('vendor/a', '1.0.0', ''));
        $project->addPackage($this->package('vendor/a', '1.0.0', ''));

        $this->subject([])->synchronize($project, $this->lock(['vendor/a' => '1.0.0']));

        self::assertCount(1, $project->getPackages() ?? []);
    }

    #[Test]
    public function nonExtensionPackagesAreIgnored(): void
    {
        $project = new Project();
        $lock = ['packages' => [
            ['name' => 'typo3/cms-core', 'version' => 'v14.3.14', 'type' => 'typo3-cms-framework'],
            ['name' => 'guzzlehttp/guzzle', 'version' => '7.9.0', 'type' => 'library'],
            ['name' => 'vendor/a', 'version' => '1.0.0', 'type' => 'typo3-cms-extension'],
        ]];

        $this->subject([])->synchronize($project, $lock);

        self::assertSame(['vendor/a'], array_keys($this->packagesOf($project)));
    }

    #[Test]
    public function latestStaysWhenPackagistDoesNotAnswer(): void
    {
        $project = new Project();
        $project->addPackage($this->package('vendor/a', '1.0.0', '1.5.0'));

        $this->subject([])->synchronize($project, $this->lock(['vendor/a' => '1.1.0']));

        self::assertSame(['vendor/a' => ['1.1.0', '1.5.0']], $this->packagesOf($project));
    }

    /**
     * @param array<string, string> $latestVersions
     */
    private function subject(array $latestVersions): PackageSynchronizer
    {
        $packagistClient = self::createStub(PackagistClient::class);
        $packagistClient->method('getLatestVersion')
            ->willReturnCallback(static fn(string $name): ?string => $latestVersions[$name] ?? null);
        return new PackageSynchronizer($packagistClient);
    }

    /**
     * @param array<string, string> $extensions
     * @return array<mixed>
     */
    private function lock(array $extensions): array
    {
        $packages = [];
        foreach ($extensions as $name => $version) {
            $packages[] = ['name' => $name, 'version' => $version, 'type' => 'typo3-cms-extension'];
        }
        return ['packages' => $packages];
    }

    private function package(string $title, string $version, string $latest): Package
    {
        $package = new Package();
        $package->setTitle($title);
        $package->setVersion($version);
        $package->setLatest($latest);
        return $package;
    }

    /**
     * @return array<string, array{string, string}>
     */
    private function packagesOf(Project $project): array
    {
        $result = [];
        foreach ($project->getPackages() ?? [] as $package) {
            $result[$package->getTitle()] = [$package->getVersion(), $package->getLatest()];
        }
        return $result;
    }
}
