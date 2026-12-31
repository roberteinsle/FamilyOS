<?php

namespace App\Services\Ai;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\PaymentRequiredException;
use Anthropic\Core\Exceptions\PermissionDeniedException;
use Anthropic\Core\Exceptions\RateLimitException;
use GuzzleHttp\Client as HttpClient;
use Illuminate\Support\Facades\Log;
use Psr\Http\Client\ClientInterface;
use SensitiveParameter;
use Throwable;

/** Claude through the official SDK, always with the key of one family. */
class AnthropicProvider implements AiProvider
{
    private const TIMEOUT = 90;

    public function __construct(private readonly ?ClientInterface $http = null) {}

    public function key(): string
    {
        return 'anthropic';
    }

    public function name(): string
    {
        return 'Anthropic (Claude)';
    }

    public function console(): string
    {
        return 'platform.claude.com';
    }

    public function verify(#[SensitiveParameter] string $apiKey): void
    {
        $this->guard(fn () => $this->client($apiKey)->models->retrieve((string) config('familyos.ai.models.anthropic')));
    }

    public function extract(#[SensitiveParameter] string $apiKey, string $instructions, ?string $text, ?string $image, array $schema): array
    {
        $content = [];
        if ($image !== null) {
            $content[] = ['type' => 'image', 'source' => ['type' => 'base64', 'mediaType' => 'image/webp', 'data' => base64_encode($image)]];
        }
        if ($text !== null) {
            $content[] = ['type' => 'text', 'text' => $text];
        }

        $message = $this->guard(fn () => $this->client($apiKey)->beta->messages->create(
            maxTokens: 16000,
            messages: [['role' => 'user', 'content' => $content]],
            model: (string) config('familyos.ai.models.anthropic'),
            // A wrongly declined request is answered by another model in the same call.
            fallbacks: 'default',
            outputConfig: ['effort' => 'low', 'format' => ['type' => 'json_schema', 'schema' => $schema]],
            system: $instructions,
            betas: ['server-side-fallback-2026-07-01'],
        ));

        if ($message->stopReason !== 'end_turn') {
            Log::warning('AI answer not usable.', ['stop_reason' => $message->stopReason]);
            throw new AiException('failed');
        }

        $json = null;
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $json = json_decode($block->text, true); // The last text block holds the JSON.
            }
        }

        return is_array($json) ? $json : throw new AiException('failed');
    }

    private function client(#[SensitiveParameter] string $apiKey): Client
    {
        return new Client(apiKey: $apiKey, baseUrl: 'https://api.anthropic.com', requestOptions: [
            'transporter' => $this->http ?? new HttpClient(['timeout' => self::TIMEOUT, 'connect_timeout' => 10]),
            'maxRetries' => 1,
        ], openTelemetry: false);
    }

    /**
     * @template T
     *
     * @param  callable(): T  $request
     * @return T
     */
    private function guard(callable $request): mixed
    {
        try {
            return $request();
        } catch (AuthenticationException|PermissionDeniedException) {
            throw new AiException('invalid_key');
        } catch (PaymentRequiredException|RateLimitException) {
            throw new AiException('quota');
        } catch (APIStatusException $e) {
            // An empty balance arrives as a plain 400. Only used to pick our own message.
            $reason = str_contains(strtolower($e->getMessage()), 'credit balance') ? 'quota' : 'failed';
            Log::warning('AI request failed.', ['status' => $e->status, 'type' => $e->getType()]);
            throw new AiException($reason);
        } catch (Throwable $e) {
            Log::warning('AI request failed.', ['error' => $e::class]);
            throw new AiException('failed');
        }
    }
}
