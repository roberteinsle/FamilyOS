<?php

namespace Tests\Support;

use App\Services\Mail\HostResolver;

/** Resolves every host to a fixed address. */
class FakeHostResolver extends HostResolver
{
    /** @param  array<string, list<string>>  $hosts */
    public function __construct(public array $hosts = []) {}

    public function resolve(string $host): array
    {
        return $this->hosts[$host] ?? ['93.184.215.14'];
    }
}
