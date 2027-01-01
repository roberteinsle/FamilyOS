<?php

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;

/*
 * Native apps must be able to do everything the browser can (#20, #24).
 * Every named web route of the app is either a pure page, or has an API
 * counterpart that exists. A new web route fails this test until it is
 * listed here.
 */

/** Web route => API route doing the same through the JSON API. */
const API_COUNTERPARTS = [
    'home' => 'api.modules.index',
    'tasks.index' => 'api.tasks.index',
    'tasks.store' => 'api.tasks.store',
    'tasks.complete' => 'api.tasks.complete',
    'tasks.reopen' => 'api.tasks.reopen',
    'tasks.destroy' => 'api.tasks.destroy',
    'tasks.pin' => 'api.tasks.update', // PATCH with "pinned"
    'tasks.repeat' => 'api.tasks.update', // PATCH with "repeat_days"
    'tasks.subtasks.complete' => 'api.subtasks.complete',
    'tasks.subtasks.reopen' => 'api.subtasks.reopen',
    'tasks.images.show' => 'api.task-images.show',
    'tasks.images.destroy' => 'api.task-images.destroy',
    'recipes.index' => 'api.recipes.index',
    'recipes.show' => 'api.recipes.show',
    'recipes.store' => 'api.recipes.store',
    'recipes.update' => 'api.recipes.update',
    'recipes.destroy' => 'api.recipes.destroy',
    'recipes.rate' => 'api.recipes.rate',
    'recipes.shop' => 'api.recipes.shop',
    'recipes.import' => 'api.recipe-imports.index',
    'recipes.import.store' => 'api.recipe-imports.store',
    'recipes.import.show' => 'api.recipe-imports.show',
    'recipes.import.image' => 'api.recipe-imports.image',
    'recipes.import.destroy' => 'api.recipe-imports.destroy',
    'recipes.image' => 'api.recipes.image.show',
    'shopping.index' => 'api.shopping.index',
    'shopping.items.update' => 'api.shopping.items.update',
    'shopping.trips.store' => 'api.shopping.trips.store',
    'family.show' => 'api.family.show',
    'family.store' => 'api.family.store',
    'family.members.store' => 'api.members.store',
    'family.members.destroy' => 'api.members.destroy',
    'family.members.avatar.show' => 'api.members.avatar.show',
    'family.members.avatar.store' => 'api.members.avatar.store',
    'family.members.avatar.destroy' => 'api.members.avatar.destroy',
    'family.members.invite' => 'api.members.invite',
    'account.export' => 'api.family.export',
    'account.notifications' => 'api.notifications.show',
    'account.notifications.update' => 'api.notifications.update',
    'family.mail.update' => 'api.family.mail.update',
    'family.mail.destroy' => 'api.family.mail.destroy',
    'family.mail.test' => 'api.family.mail.test',
    'family.ai.update' => 'api.family.ai.update',
    'family.ai.destroy' => 'api.family.ai.destroy',
    'family.ai.test' => 'api.family.ai.test',
    'account.destroy' => 'api.me.destroy',
    'family.deletion.store' => 'api.family.deletion.store',
    'family.deletion.destroy' => 'api.family.deletion.destroy',
    'account.passkeys' => 'api.passkeys.index',
    'account.apps.destroy' => 'api.auth.tokens.destroy',
    'access-request.store' => 'api.access-requests.store',
    'access-request.confirm' => 'api.access-requests.confirm',
    'login.send' => 'api.auth.magic-link',
    'magic-link.consume' => 'api.auth.token.store',
    'invitation.send' => 'api.invitations.accept',
    'logout' => 'api.auth.token.destroy',
];

/** Pages that only show a form or a confirmation; their action has its own entry. */
const PAGE_ONLY_ROUTES = [
    'login',
    'access-request.create',
    'access-request.show',
    'magic-link.show',
    'magic-link.open-app', // hands a link over to the app
    'apps.apple-association', // public file for iOS
    'invitation.show',
    'family.create',
    'family.members.avatar.edit',
    'recipes.create',
    'recipes.edit',
    'account.passkey-prompt',
    'account.passkey-prompt.dismiss', // browser-only hint to set up a passkey
    'password.confirm',
    'account.data',
    'account.deletion-info', // public explanation for app stores
    'password.reauthenticate',
    'seo.robots',   // public files for crawlers, no user flow
    'seo.sitemap',
    'seo.llms',
    'landing',      // public landing page per language
    'legal.show',   // public text; GET /api/instance lists the URLs
    'legal.redirect', // old link without a language
    'seo.og-image',
];

/** @return list<string> */
function appWebRouteNames(): array
{
    $names = [];
    foreach (RouteFacade::getRoutes()->getRoutes() as $route) {
        /** @var Route $route */
        $name = $route->getName();
        $middleware = $route->gatherMiddleware();
        $isApp = in_array('web', $middleware, true)
            && $name !== null
            && str_starts_with((string) $route->getActionName(), 'App\\Http\\Controllers\\')
            && ! str_starts_with((string) $route->getActionName(), 'App\\Http\\Controllers\\Api\\');
        if ($isApp) {
            $names[] = $name;
        }
    }
    sort($names);

    return $names;
}

it('has an API counterpart for every web route', function () {
    $known = array_merge(array_keys(API_COUNTERPARTS), PAGE_ONLY_ROUTES);
    $unlisted = array_values(array_diff(appWebRouteNames(), $known));

    expect($unlisted)->toBe([], 'Web routes without an API counterpart: add the API route, or list the page in PAGE_ONLY_ROUTES.');
});

it('only names API routes that exist', function () {
    foreach (API_COUNTERPARTS as $web => $api) {
        expect(RouteFacade::has($web))->toBeTrue("Web route {$web} does not exist")
            ->and(RouteFacade::has($api))->toBeTrue("API route {$api} does not exist");
    }
});

it('keeps the lists free of routes that are gone', function () {
    $routes = appWebRouteNames();

    expect(array_values(array_diff(PAGE_ONLY_ROUTES, $routes)))->toBe([]);
});
