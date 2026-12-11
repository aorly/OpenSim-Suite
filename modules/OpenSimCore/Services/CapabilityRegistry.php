<?php
namespace Modules\OpenSimCore\Services;

use LogicException;

/** Modules register explicit contracts; the core never auto-enables a legacy provider. */
class CapabilityRegistry
{
    private array $providers = [];

    public function register(string $capability, string $module, object $provider): void
    {
        if (isset($this->providers[$capability])) {
            throw new LogicException('A provider is already registered for '.$capability);
        }
        $this->providers[$capability] = ['module' => $module, 'provider' => $provider];
    }

    public function resolve(string $capability): ?object
    {
        return $this->providers[$capability]['provider'] ?? null;
    }

    public function available(): array
    {
        return array_map(static fn ($entry) => $entry['module'], $this->providers);
    }
}
