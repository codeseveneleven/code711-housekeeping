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

namespace Code711\Code711Housekeeping\Hooks;

use Code711\Code711Housekeeping\Sync\ProjectUpdater;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Messaging\FlashMessage;
use TYPO3\CMS\Core\Messaging\FlashMessageService;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;

/**
 * Syncs a housekeeping project right after it was created or updated in the
 * backend. A failing sync never breaks the save: it is logged and shown as
 * a warning, the record stays saved.
 *
 * TYPO3 v14 has no PSR-14 event for this point, so the DataHandler hook
 * stays. The class is a public service, so the DataHandler gets it from the
 * container with its dependencies injected.
 */
class DatamapPostProcess implements LoggerAwareInterface
{
    use LoggerAwareTrait;

    private const PROJECT_TABLE = 'tx_code711housekeeping_domain_model_project';

    public function __construct(
        private readonly ProjectUpdater $projectUpdater,
        private readonly FlashMessageService $flashMessageService,
    ) {}

    /**
     * @param array<string, mixed> $fieldArray
     */
    public function processDatamap_afterDatabaseOperations(string $status, string $table, string|int $id, array $fieldArray, DataHandler $dataHandler): void
    {
        if ($table !== self::PROJECT_TABLE || ($status !== 'new' && $status !== 'update')) {
            return;
        }

        $uid = $status === 'new' ? ($dataHandler->substNEWwithIDs[$id] ?? null) : $id;
        if (!is_numeric($uid) || (int)$uid <= 0) {
            return;
        }

        try {
            $this->projectUpdater->update((int)$uid);
        } catch (\Throwable $e) {
            $this->logger?->warning('Housekeeping sync of project {uid} failed: {message}', [
                'uid' => (int)$uid,
                'message' => $e->getMessage(),
                'exception' => $e,
            ]);
            $this->flashMessageService->getMessageQueueByIdentifier()->enqueue(new FlashMessage(
                $e->getMessage(),
                'Housekeeping: sync failed, the record was saved',
                ContextualFeedbackSeverity::WARNING,
                true
            ));
        }
    }
}
