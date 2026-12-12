<?php

namespace App\Modules\Contracts;

/**
 * A FamilyOS module (tasks, shopping, recipes …). Modules register themselves
 * in the ModuleRegistry from their own service provider and never reach into
 * another module's internals: cross-module work goes through contracts in
 * this namespace (e.g. ShoppingListSink).
 */
interface Module
{
    /** Stable key, also used in config('familyos.modules'): tasks, shopping, recipes. */
    public function key(): string;

    /** Translated label for the navigation. */
    public function label(): string;

    /**
     * Translated one or two sentences for the public landing page: what the
     * module does for a family. Keep them in lang/de|fr|es.json in sync.
     */
    public function description(): string;

    /** Blade view with the module's icon (an inline SVG, fixed markup). */
    public function icon(): string;

    /** Name of the web route the navigation links to. */
    public function routeName(): string;

    /** Prefix of the module's JSON API below /api, e.g. "tasks". */
    public function apiPrefix(): string;

    /**
     * Filament resources of the module for the admin panel.
     *
     * @return list<class-string>
     */
    public function filamentResources(): array;

    /**
     * Widgets the module shows on the home page.
     *
     * @return list<HomeWidget>
     */
    public function homeWidgets(): array;
}
