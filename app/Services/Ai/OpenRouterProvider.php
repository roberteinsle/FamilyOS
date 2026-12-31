<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use SensitiveParameter;

/** OpenRouter: many models behind one key, with OpenAI's request format. */
class OpenRouterProvider extends OpenAiProvider
{
    protected const URL = 'https://openrouter.ai/api/v1';

    public function key(): string
    {
        return 'openrouter';
    }

    public function name(): string
    {
        return 'OpenRouter';
    }

    public function console(): string
    {
        return 'openrouter.ai';
    }

    public function verify(#[SensitiveParameter] string $apiKey): void
    {
        // The model list is public there; only this address checks the key.
        $this->send(fn (PendingRequest $http) => $http->withToken($apiKey)->get(self::URL.'/key'));
    }

    protected function options(): array
    {
        return [
            'reasoning' => ['effort' => 'low'],
            'max_tokens' => self::MAX_TOKENS,
            // Only hosts that honour the schema and do not collect what is sent.
            'provider' => ['require_parameters' => true, 'data_collection' => 'deny'],
        ];
    }

    protected function imageOptions(): array
    {
        // Without size and quality: not every model there knows them.
        return ['aspect_ratio' => '4:3', 'response_format' => 'b64_json', 'provider' => ['data_collection' => 'deny']]
            + (str_starts_with((string) config('familyos.ai.image_models.openrouter'), 'openai/') ? ['quality' => 'medium'] : []);
    }

    protected function reason(Response $response): string
    {
        // 403 means the content was declined there, not the key.
        return $response->status() === 403 ? 'failed' : parent::reason($response);
    }
}
