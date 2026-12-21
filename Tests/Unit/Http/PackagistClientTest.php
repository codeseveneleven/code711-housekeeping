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

namespace Code711\Code711Housekeeping\Tests\Unit\Http;

use Code711\Code711Housekeeping\Configuration\HousekeepingConfiguration;
use Code711\Code711Housekeeping\Http\PackagistClient;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class PackagistClientTest extends UnitTestCase
{
    private const PACKAGIST_URL = 'https://repo.packagist.org/p2/';

    #[Test]
    public function firstReportedVersionIsReturned(): void
    {
        $requestFactory = $this->createMock(RequestFactory::class);
        $requestFactory->expects(self::once())
            ->method('request')
            ->with(self::PACKAGIST_URL . 'vendor/a.json')
            ->willReturn(new JsonResponse([
                'packages' => ['vendor/a' => [['version' => '2.0.0'], ['version' => '1.9.0']]],
            ]));

        self::assertSame('2.0.0', $this->subject($requestFactory)->getLatestVersion('vendor/a'));
    }

    public static function unusableResponseDataProvider(): array
    {
        return [
            'no json' => [new HtmlResponse('<html></html>')],
            'not found' => [new JsonResponse([], 404)],
            'package missing in payload' => [new JsonResponse(['packages' => []])],
        ];
    }

    #[Test]
    #[DataProvider('unusableResponseDataProvider')]
    public function unusableResponseYieldsNull(ResponseInterface $response): void
    {
        $requestFactory = self::createStub(RequestFactory::class);
        $requestFactory->method('request')->willReturn($response);

        self::assertNull($this->subject($requestFactory)->getLatestVersion('vendor/a'));
    }

    #[Test]
    public function failingRequestYieldsNull(): void
    {
        $requestFactory = self::createStub(RequestFactory::class);
        $requestFactory->method('request')->willThrowException(
            new ConnectException('unreachable', new Request('GET', self::PACKAGIST_URL))
        );

        self::assertNull($this->subject($requestFactory)->getLatestVersion('vendor/a'));
    }

    private function subject(RequestFactory $requestFactory): PackagistClient
    {
        return new PackagistClient($requestFactory, new HousekeepingConfiguration(packagistUrl: self::PACKAGIST_URL));
    }
}
