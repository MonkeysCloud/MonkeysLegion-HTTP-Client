<?php
declare(strict_types=1);

namespace MonkeysLegion\HttpClient\Exception;

use RuntimeException;

/** Invalid cassette data, request matching failures, or exhausted recordings. */
final class CassetteException extends RuntimeException
{
}
