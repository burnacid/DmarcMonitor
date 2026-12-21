<?php

namespace App\Services\Graph;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Throwable;

class GraphHttp
{
    /**
     * Kept low because a connection attempt can take 10 seconds to time out,
     * and "Fetch now" runs within a web request.
     */
    private const int ATTEMPTS = 2;

    private const int RETRY_DELAY_MILLISECONDS = 1000;

    /**
     * A request that is tried once more when the connection fails, such as a
     * DNS lookup timing out. Error responses are returned without a retry.
     * Only for requests that are safe to repeat: after a timeout, Microsoft
     * may already have carried out a move, delete or send.
     */
    public static function retrying(): PendingRequest
    {
        return Http::retry(
            self::ATTEMPTS,
            self::RETRY_DELAY_MILLISECONDS,
            fn (Throwable $exception): bool => $exception instanceof ConnectionException,
            throw: false,
        );
    }
}
