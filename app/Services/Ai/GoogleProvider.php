<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use SensitiveParameter;

/**
 * Gemini through Google's own API; its OpenAI-compatible one has ignored
 * schemas before. Off by default: Google's terms exclude apps that people
 * under 18 are likely to use (see handbuch/AI.md).
 */
class GoogleProvider extends HttpAiProvider
{
    private const URL = 'https://generativelanguage.googleapis.com/v1beta/models/';

    public function key(): string
    {
        return 'google';
    }

    public function name(): string
    {
        return 'Google (Gemini)';
    }

    public function console(): string
    {
        return 'aistudio.google.com';
    }

    public function verify(#[SensitiveParameter] string $apiKey): void
    {
        $this->send(fn (PendingRequest $http) => $http->withHeader('x-goog-api-key', $apiKey)->get($this->url()));
    }

    public function extract(#[SensitiveParameter] string $apiKey, string $instructions, ?string $text, ?string $image, array $schema): array
    {
        $parts = [];
        if ($image !== null) {
            $parts[] = ['inlineData' => ['mimeType' => 'image/webp', 'data' => base64_encode($image)]];
        }
        if ($text !== null) {
            $parts[] = ['text' => $text];
        }

        $candidate = $this->send(fn (PendingRequest $http) => $http->withHeader('x-goog-api-key', $apiKey)->post($this->url().':generateContent', [
            'systemInstruction' => ['parts' => [['text' => $instructions]]],
            'contents' => [['role' => 'user', 'parts' => $parts]],
            'generationConfig' => [
                'maxOutputTokens' => self::MAX_TOKENS,
                'thinkingConfig' => ['thinkingLevel' => 'LOW'],
                'responseFormat' => ['text' => ['mimeType' => 'APPLICATION_JSON', 'schema' => $schema]],
            ],
        ]))->json('candidates.0');

        $answer = collect($candidate['content']['parts'] ?? [])->reject(fn (array $part) => $part['thought'] ?? false)->pluck('text')->implode('');

        return $this->answer($candidate['finishReason'] ?? null, 'STOP', $answer);
    }

    protected function reason(Response $response): string
    {
        // A wrong key arrives as a plain 400.
        $invalid = collect((array) $response->json('error.details'))->contains(fn (mixed $detail) => ($detail['reason'] ?? null) === 'API_KEY_INVALID');

        return $invalid ? 'invalid_key' : parent::reason($response);
    }

    private function url(): string
    {
        return self::URL.config('familyos.ai.models.google');
    }
}
