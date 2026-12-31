<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Shared by the providers without an official PHP SDK: one JSON request, and errors in our own words. */
abstract class HttpAiProvider implements AiProvider
{
    protected const MAX_TOKENS = 16000;

    private const TIMEOUT = 90;

    /**
     * @param  callable(PendingRequest): Response  $request
     *
     * @throws AiException
     */
    protected function send(callable $request): Response
    {
        try {
            $response = $request(Http::timeout(self::TIMEOUT)->connectTimeout(10)->withoutRedirecting()->acceptJson());
        } catch (Throwable $e) {
            Log::warning('AI request failed.', ['provider' => $this->key(), 'error' => $e::class]);
            throw new AiException('failed');
        }

        if (! $response->successful()) {
            $reason = $this->reason($response);
            if ($reason === 'failed') {
                Log::warning('AI request failed.', ['provider' => $this->key(), 'status' => $response->status()]);
            }
            throw new AiException($reason);
        }

        return $response;
    }

    /** @return 'invalid_key'|'quota'|'failed' */
    protected function reason(Response $response): string
    {
        return match ($response->status()) {
            401, 403 => 'invalid_key',
            402, 429 => 'quota',
            default => 'failed',
        };
    }

    /**
     * @param  mixed  $data  base64 as the provider sent it
     *
     * @throws AiException
     */
    protected function picture(mixed $data): string
    {
        $bytes = is_string($data) ? base64_decode($data, true) : false;
        if ($bytes === false || $bytes === '') {
            Log::warning('AI picture not usable.', ['provider' => $this->key()]);
            throw new AiException('failed');
        }

        return $bytes;
    }

    /**
     * @param  mixed  $stopped  why the model stopped, as the provider words it
     * @return array<string, mixed>
     *
     * @throws AiException
     */
    protected function answer(mixed $stopped, string $expected, mixed $text): array
    {
        $json = $stopped === $expected && is_string($text) ? json_decode($text, true) : null;
        if (! is_array($json)) {
            Log::warning('AI answer not usable.', ['provider' => $this->key(), 'stop_reason' => is_string($stopped) ? mb_substr($stopped, 0, 40) : null]);
            throw new AiException('failed');
        }

        return $json;
    }
}
