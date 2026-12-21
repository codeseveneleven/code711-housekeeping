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

namespace Code711\Code711Housekeeping\Tests\Unit\Widgets;

use Code711\Code711Housekeeping\Widgets\ProjectQuery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class ProjectQueryTest extends UnitTestCase
{
    public static function sortingDataProvider(): array
    {
        return [
            'allowed, case-insensitive' => [[['severity', 'DESC']], ['severity desc']],
            'default direction' => [[['title', 'ASC']], ['title']],
            'several' => [[['severity', 'DESC'], ['version', 'ASC'], ['title', 'ASC']], ['severity desc', 'version asc', 'title asc']],
            'unknown field' => [[], ['uid; drop asc']],
            'column of other table' => [[], ['g.title asc']],
            'invalid direction' => [[], ['title sideways']],
            'too many parts' => [[], ['title asc, uid']],
            'not a string' => [[['php', 'ASC']], [null, ['x'], 'php asc']],
        ];
    }

    #[Test]
    #[DataProvider('sortingDataProvider')]
    public function onlyAllowedSortOptionsAreApplied(array $expected, array $options): void
    {
        self::assertSame($expected, ProjectQuery::parseSorting($options));
    }
}
