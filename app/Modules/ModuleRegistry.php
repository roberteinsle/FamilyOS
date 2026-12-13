<?php

namespace App\Modules;

use App\Modules\Contracts\HasFamilyData;
use App\Modules\Contracts\HomeWidget;
use App\Modules\Contracts\Module;
use InvalidArgumentException;

/**
 * All modules known to the app. Modules register here from their service
 * provider; which of them are active (and in which order) comes from
 * config('familyos.modules'). Navigation, home widgets and the admin panel
 * are built from this registry only.
 */
class ModuleRegistry
{
    /** @var array<string, Module> */
    private array $modules = [];

    public function register(Module $module): void
    {
        $key = $module->key();

        if (isset($this->modules[$key])) {
            throw new InvalidArgumentException("Module [{$key}] is already registered.");
        }

        $this->modules[$key] = $module;
    }

    public function has(string $key): bool
    {
        return isset($this->modules[$key]);
    }

    /**
     * Every registered module, active or not (data of a switched-off module
     * still belongs to the families: export and deletion use this list).
     *
     * @return list<Module>
     */
    public function all(): array
    {
        return array_values($this->modules);
    }

    /**
     * Modules that keep family data (export, deletion).
     *
     * @return list<Module&HasFamilyData>
     */
    public function withFamilyData(): array
    {
        return array_values(array_filter($this->all(), fn (Module $module) => $module instanceof HasFamilyData));
    }

    /**
     * Active modules in the configured order. Keys without a registered
     * module are skipped.
     *
     * @return list<Module>
     */
    public function active(): array
    {
        $active = [];

        foreach ((array) config('familyos.modules', []) as $key) {
            if (is_string($key) && isset($this->modules[$key])) {
                $active[] = $this->modules[$key];
            }
        }

        return $active;
    }

    public function isActive(string $key): bool
    {
        foreach ($this->active() as $module) {
            if ($module->key() === $key) {
                return true;
            }
        }

        return false;
    }

    /** @return list<HomeWidget> */
    public function homeWidgets(): array
    {
        $widgets = [];

        foreach ($this->active() as $module) {
            foreach ($module->homeWidgets() as $widget) {
                $widgets[] = $widget;
            }
        }

        return $widgets;
    }

    /** @return list<class-string> */
    public function filamentResources(): array
    {
        $resources = [];

        foreach ($this->active() as $module) {
            foreach ($module->filamentResources() as $resource) {
                $resources[] = $resource;
            }
        }

        return $resources;
    }
}
