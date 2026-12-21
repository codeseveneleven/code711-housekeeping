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

namespace Code711\Code711Housekeeping\Git;

use Code711\Code711Housekeeping\Configuration\HousekeepingConfiguration;
use Code711\Code711Housekeeping\Domain\Model\Project;
use Gitlab\Exception\RuntimeException as GitlabRuntimeException;

/**
 * Reads composer.lock of a project from its GitLab repository.
 *
 * Stateless: host, project path, token and branch are resolved per call.
 */
class GitlabLockReader
{
    public function __construct(
        private readonly GitlabClientFactory $clientFactory,
        private readonly HousekeepingConfiguration $configuration,
    ) {}

    /**
     * @return array<mixed>|null decoded composer.lock, null if the repository has none on the branch
     * @throws \InvalidArgumentException if no access token is available
     * @throws GitlabRuntimeException if the Git server rejects the request for another reason
     */
    public function read(Project $project): ?array
    {
        $gitUrl = $project->getGiturl();
        $token = $this->resolveToken($project);
        if ($token === '') {
            throw new \InvalidArgumentException('No Git access token configured for project "' . $project->getTitle() . '"', 1766059201);
        }

        $client = $this->clientFactory->create(self::hostOf($gitUrl), $token);
        try {
            $file = $client->repositoryFiles()->getRawFile(self::projectPathOf($gitUrl), 'composer.lock', $this->resolveBranch($project));
        } catch (GitlabRuntimeException $e) {
            if ($e->getCode() === 404) {
                return null;
            }
            throw $e;
        }

        if (is_array($file)) {
            return $file;
        }
        try {
            $lock = json_decode((string)$file, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        return is_array($lock) ? $lock : null;
    }

    /**
     * Token precedence: project, then group, then extension configuration.
     */
    public function resolveToken(Project $project): string
    {
        foreach ([$project->getGittoken(), $project->getGroup()?->getGittoken() ?? '', $this->configuration->gitToken] as $token) {
            $token = trim($token);
            if ($token !== '' && $token !== '0') {
                return $token;
            }
        }
        return '';
    }

    /**
     * Branch precedence: project, then extension configuration.
     */
    public function resolveBranch(Project $project): string
    {
        $branch = trim($project->getGitbranch());
        if ($branch !== '' && $branch !== '0') {
            return $branch;
        }
        return $this->configuration->defaultBranch;
    }

    public static function hostOf(string $gitUrl): string
    {
        $uri = parse_url($gitUrl);
        if (isset($uri['host'], $uri['scheme'])) {
            return $uri['scheme'] . '://' . $uri['host'] . (isset($uri['port']) ? ':' . $uri['port'] : '') . '/';
        }
        return $gitUrl;
    }

    public static function projectPathOf(string $gitUrl): string
    {
        $path = trim((string)parse_url($gitUrl, PHP_URL_PATH), '/');
        return str_ends_with($path, '.git') ? substr($path, 0, -4) : $path;
    }
}
