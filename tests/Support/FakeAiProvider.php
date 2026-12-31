<?php

namespace Tests\Support;

use App\Services\Ai\AiException;
use App\Services\Ai\AiProvider;

/** Records requests and answers with a fixed recipe instead of asking a real AI. */
class FakeAiProvider implements AiProvider
{
    /** @var list<array{key: string, instructions: string, text: string|null, image: string|null}> */
    public array $requests = [];

    /** @var array<string, mixed> */
    public array $answer = [
        'found' => true, 'title' => 'Potato soup', 'description' => null, 'category' => 'soup', 'portions' => 4, 'prep_minutes' => 30,
        'ingredients' => ['500 g potatoes (floury)', 'salt'], 'steps' => ['Peel the potatoes.', 'Simmer.'], 'tags' => ['quick'],
    ];

    public ?AiException $error = null;

    public function __construct(private string $provider = 'anthropic') {}

    public function key(): string
    {
        return $this->provider;
    }

    public function name(): string
    {
        return ucfirst($this->provider);
    }

    public function console(): string
    {
        return $this->provider.'.example.com';
    }

    public function verify(string $apiKey): void
    {
        if ($this->error !== null) {
            throw $this->error;
        }
    }

    public function extract(string $apiKey, string $instructions, ?string $text, ?string $image, array $schema): array
    {
        $this->requests[] = ['key' => $apiKey, 'instructions' => $instructions, 'text' => $text, 'image' => $image];

        return $this->error !== null ? throw $this->error : $this->answer;
    }
}
