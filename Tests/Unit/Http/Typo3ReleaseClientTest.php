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
use Code711\Code711Housekeeping\Http\Typo3ReleaseClient;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class Typo3ReleaseClientTest extends UnitTestCase
{
    private const API_URL = 'https://get.typo3.org/v1/api/';

    public static function majorDataProvider(): array
    {
        return [
            'releaseIs60' => ['6.0', '6.0.14'],
            'releaseIs61' => ['6.1', '6.1.12'],
            'releaseIs62' => ['6.2', '6.2.31'],
            'releaseIs7' => ['7', '7.6.32'],
            'releaseIs8' => ['8', '8.7.32'],
            'releaseIs9' => ['9', '9.5.40'],
            'releaseIs10' => ['10', '10.4.36'],
            'releaseIs11' => ['11', '11.5.25'],
            'releaseIs12' => ['12', '12.4.4'],
            'releaseIs13' => ['13', '13.4.2'],
            'majorOnly' => ['14', '14'],
            'noInputGiven' => ['', ''],
        ];
    }

    #[Test]
    #[DataProvider('majorDataProvider')]
    public function majorOfReturnsLookupMajor(string $expected, string $projectVersion): void
    {
        self::assertSame($expected, Typo3ReleaseClient::majorOf($projectVersion));
    }

    #[Test]
    public function latestReleaseIsReadFromApi(): void
    {
        $requestFactory = $this->createMock(RequestFactory::class);
        $requestFactory->expects(self::once())
            ->method('request')
            ->with(self::API_URL . 'major/13/release/latest')
            ->willReturn(new JsonResponse(['version' => '13.4.20', 'type' => 'security', 'elts' => false]));

        $release = $this->subject($requestFactory)->getLatestRelease('13.4.2');

        self::assertNotNull($release);
        self::assertSame('13.4.20', $release->getVersion());
        self::assertSame('security', $release->getType());
        self::assertFalse($release->isElts());
    }

    #[Test]
    public function version62IsLookedUpWithMinor(): void
    {
        $requestFactory = $this->createMock(RequestFactory::class);
        $requestFactory->expects(self::once())
            ->method('request')
            ->with(self::API_URL . 'major/6.2/release/latest')
            ->willReturn(new JsonResponse(['version' => '6.2.31', 'type' => 'regular', 'elts' => true]));

        $release = $this->subject($requestFactory)->getLatestRelease('6.2.31');

        self::assertNotNull($release);
        self::assertTrue($release->isElts());
    }

    public static function failingResponseDataProvider(): array
    {
        return [
            'not found' => [new JsonResponse([], 404)],
            'no json' => [new HtmlResponse('<html></html>')],
        ];
    }

    #[Test]
    #[DataProvider('failingResponseDataProvider')]
    public function unusableResponseYieldsNull(ResponseInterface $response): void
    {
        $requestFactory = self::createStub(RequestFactory::class);
        $requestFactory->method('request')->willReturn($response);

        self::assertNull($this->subject($requestFactory)->getLatestRelease('13.4.2'));
    }

    #[Test]
    public function failingRequestYieldsNull(): void
    {
        $requestFactory = self::createStub(RequestFactory::class);
        $requestFactory->method('request')->willThrowException(
            new ConnectException('unreachable', new Request('GET', self::API_URL))
        );

        self::assertNull($this->subject($requestFactory)->getLatestRelease('13.4.2'));
    }

    #[Test]
    public function emptyVersionDoesNotRequest(): void
    {
        $requestFactory = $this->createMock(RequestFactory::class);
        $requestFactory->expects(self::never())->method('request');

        self::assertNull($this->subject($requestFactory)->getLatestRelease(''));
    }

    private function subject(RequestFactory $requestFactory): Typo3ReleaseClient
    {
        return new Typo3ReleaseClient($requestFactory, new HousekeepingConfiguration(typo3Url: self::API_URL));
    }
}
