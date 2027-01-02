<?php

namespace App\Services\Ai;

use RuntimeException;

/** An AI request failed. The reason is one of ours; the provider's words are never shown or logged. */
class AiException extends RuntimeException
{
    /** @param  'invalid_key'|'quota'|'daily_limit'|'needs_key'|'declined'|'failed'  $reason */
    public function __construct(public readonly string $reason)
    {
        parent::__construct("AI request failed: {$reason}");
    }
}
