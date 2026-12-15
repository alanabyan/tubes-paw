<?php

namespace App\Services;

use RuntimeException;
use Throwable;

/**
 * Lalamove menolak permintaan atau tidak bisa dihubungi.
 *
 * $errorIds berisi kode error dari body Lalamove (mis. ERR_QUOTATION_EXPIRED), bila ada.
 */
class LalamoveException extends RuntimeException
{
    /**
     * @param  list<string>  $errorIds
     */
    public function __construct(string $message, public readonly array $errorIds = [], ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    public function hasError(string $errorId): bool
    {
        return in_array($errorId, $this->errorIds, true);
    }
}
