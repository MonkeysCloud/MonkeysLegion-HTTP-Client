<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Exception;

/**
 * MonkeysLegion Framework — HTTP Client Package
 *
 * Thrown specifically on connection or read timeouts.
 *
 * @copyright 2026 MonkeysCloud Team
 * @license   MIT
 */
class TimeoutException extends ConnectionException
{
}
