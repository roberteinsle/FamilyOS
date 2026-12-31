<?php

namespace Tests\Support;

use App\Services\Ai\AiException;
use App\Services\Ai\ImageAiProvider;

/** Records requests and answers with a fixed recipe instead of asking a real AI. */
class FakeAiProvider implements ImageAiProvider
{
    /** @var list<array{key: string, instructions: string, text: string|null, image: string|null}> */
    public array $requests = [];

    /** @var array<string, mixed> */
    public array $answer = [
        'found' => true, 'title' => 'Potato soup', 'description' => null, 'category' => 'soup', 'portions' => 4, 'prep_minutes' => 30,
        'ingredients' => ['500 g potatoes (floury)', 'salt'], 'steps' => ['Peel the potatoes.', 'Simmer.'], 'tags' => ['quick'],
    ];

    /** The picture it creates; null like Claude, which creates none. */
    public ?string $picture = null;

    /** @var list<string> */
    public array $prompts = [];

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

    public function canDraw(): bool
    {
        return $this->picture !== null;
    }

    public function draw(string $apiKey, string $prompt): string
    {
        $this->prompts[] = $prompt;

        return $this->picture ?? throw new AiException('failed');
    }
}
