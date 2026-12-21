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

namespace Code711\Code711Housekeeping\Http;

use GuzzleHttp\Exception\GuzzleException;
use TYPO3\CMS\Core\Http\RequestFactory;

/**
 * GET request that yields the decoded JSON object, or null when the
 * request fails, the status is not 200 or the body is no JSON object.
 */
final class JsonResponseReader
{
    /**
     * @return array<mixed>|null
     */
    public static function read(RequestFactory $requestFactory, string $url): ?array
    {
        try {
            $response = $requestFactory->request($url, 'GET', ['headers' => ['Accept' => 'application/json']]);
        } catch (GuzzleException) {
            return null;
        }

        if ($response->getStatusCode() !== 200
            || !str_starts_with(strtolower($response->getHeaderLine('Content-Type')), 'application/json')
        ) {
            return null;
        }

        try {
            $result = json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }

        return is_array($result) ? $result : null;
    }
}
