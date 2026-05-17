<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Contracts;

use MonkeysLegion\HttpClient\DTO\HttpResponse;
use MonkeysLegion\HttpClient\DTO\RequestContext;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Core transport contract. Implementations handle the actual
 * network I/O (cURL, mock, PSR-18 bridge).
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
interface TransportInterface
{
    /**
     * Send a request and return the response.
     *
     * @throws \MonkeysLegion\HttpClient\Exception\ConnectionException On network failure.
     */
    public function send(RequestContext $request): HttpResponse;
}
