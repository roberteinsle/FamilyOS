<?php

namespace App\Services\Ai;

/** The AI providers a family can choose from: those in the code that the operator has not switched off. */
class AiProviders
{
    /** @var array<string, AiProvider> */
    private array $providers = [];

    /** @param  iterable<AiProvider>  $providers */
    public function __construct(iterable $providers)
    {
        foreach ($providers as $provider) {
            $this->providers[$provider->key()] = $provider;
        }
    }

    /** @return array<string, AiProvider> in the order of the setting */
    public function all(): array
    {
        $enabled = array_map(trim(...), explode(',', strtolower((string) config('familyos.ai.providers'))));

        return array_intersect_key(array_replace(array_intersect_key(array_flip($enabled), $this->providers), $this->providers), array_flip($enabled));
    }

    /** Null when the provider is unknown or switched off. */
    public function find(string $key): ?AiProvider
    {
        return $this->all()[$key] ?? null;
    }

    /** The name of a provider, also of one that has been switched off since. */
    public function name(string $key): string
    {
        return isset($this->providers[$key]) ? $this->providers[$key]->name() : $key;
    }
}
