<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\PendingRequest;
use SensitiveParameter;

/** OpenAI through its Chat Completions and Images APIs. */
class OpenAiProvider extends HttpAiProvider implements ImageAiProvider
{
    protected const URL = 'https://api.openai.com/v1';

    public function key(): string
    {
        return 'openai';
    }

    public function name(): string
    {
        return 'OpenAI (ChatGPT)';
    }

    public function console(): string
    {
        return 'platform.openai.com';
    }

    public function verify(#[SensitiveParameter] string $apiKey): void
    {
        $this->send(fn (PendingRequest $http) => $http->withToken($apiKey)->get(static::URL.'/models/'.$this->model()));
    }

    public function extract(#[SensitiveParameter] string $apiKey, string $instructions, ?string $text, ?string $image, array $schema): array
    {
        $content = [];
        if ($image !== null) {
            $content[] = ['type' => 'image_url', 'image_url' => ['url' => 'data:image/webp;base64,'.base64_encode($image)]];
        }
        if ($text !== null) {
            $content[] = ['type' => 'text', 'text' => $text];
        }

        $choice = $this->send(fn (PendingRequest $http) => $http->withToken($apiKey)->post(static::URL.'/chat/completions', [
            'model' => $this->model(),
            'messages' => [['role' => 'system', 'content' => $instructions], ['role' => 'user', 'content' => $content]],
            'response_format' => ['type' => 'json_schema', 'json_schema' => ['name' => 'answer', 'strict' => true, 'schema' => $schema]],
            ...$this->options(),
        ]))->json('choices.0');

        return $this->answer($choice['finish_reason'] ?? null, 'stop', $choice['message']['content'] ?? null);
    }

    public function canDraw(): bool
    {
        return $this->imageModel() !== '';
    }

    public function draw(#[SensitiveParameter] string $apiKey, string $prompt): string
    {
        return $this->picture($this->send(fn (PendingRequest $http) => $http->withToken($apiKey)->post(static::URL.'/images/generations', [
            'model' => $this->imageModel(),
            'prompt' => $prompt,
            ...$this->imageOptions(),
        ]))->json('data.0.b64_json'));
    }

    /** @return array<string, mixed> */
    protected function imageOptions(): array
    {
        return ['size' => '1024x1024', 'quality' => 'medium', 'output_format' => 'jpeg'];
    }

    private function imageModel(): string
    {
        return (string) config('familyos.ai.image_models.'.$this->key());
    }

    /** @return array<string, mixed> */
    protected function options(): array
    {
        return ['reasoning_effort' => 'low', 'max_completion_tokens' => self::MAX_TOKENS, 'store' => false];
    }

    protected function model(): string
    {
        return (string) config('familyos.ai.models.'.$this->key());
    }
}
