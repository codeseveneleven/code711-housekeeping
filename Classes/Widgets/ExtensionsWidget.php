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

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\View\BackendViewFactory;
use TYPO3\CMS\Dashboard\Widgets\AdditionalCssInterface;
use TYPO3\CMS\Dashboard\Widgets\RequestAwareWidgetInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetConfigurationInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetInterface;

class ExtensionsWidget implements WidgetInterface, RequestAwareWidgetInterface, AdditionalCssInterface
{
    private ServerRequestInterface $request;

    /**
     * @param array<mixed> $options
     */
    public function __construct(
        private readonly WidgetConfigurationInterface $configuration,
        private readonly BackendViewFactory $backendViewFactory,
        private readonly ProjectQuery $projectQuery,
        private array $options = [],
    ) {}

    public function setRequest(ServerRequestInterface $request): void
    {
        $this->request = $request;
    }

    public function renderWidgetContent(): string
    {
        $view = $this->backendViewFactory->create($this->request);
        $view->assignMultiple([
            'items' => $this->getItems(),
            'configuration' => $this->configuration,
        ]);
        return $view->render('Widget/ExtensionsWidget');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getItems(): array
    {
        $projects = $this->projectQuery->findProjects($this->options);
        $packages = $this->projectQuery->findPackagesByProject(array_map(static fn(array $project): int => (int)$project['uid'], $projects));

        $items = [];
        foreach ($projects as $project) {
            $items[] = [
                'project_title' => $project['title'],
                'project_url' => $project['url'],
                'packages' => $packages[(int)$project['uid']] ?? [],
            ];
        }
        return $items;
    }

    public function getCssFiles(): array
    {
        return [
            'EXT:code711_housekeeping/Resources/Public/Css/ExtensionWidget.css',
        ];
    }

    /**
     * @param array<mixed> $options
     */
    public function setOptions(array $options): void
    {
        $this->options = $options;
    }

    public function getOptions(): array
    {
        return $this->options;
    }
}
