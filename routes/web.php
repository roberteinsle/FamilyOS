<?php

use App\Http\Controllers\AccessRequestController;
use App\Http\Controllers\Account\AppController;
use App\Http\Controllers\Account\ConfirmIdentityController;
use App\Http\Controllers\Account\DataController;
use App\Http\Controllers\Account\NotificationController;
use App\Http\Controllers\Account\PasskeyController;
use App\Http\Controllers\Account\PasskeyPromptController;
use App\Http\Controllers\AppleAppSiteAssociationController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\MagicLinkController;
use App\Http\Controllers\FamilyAiController;
use App\Http\Controllers\FamilyController;
use App\Http\Controllers\FamilyMailController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\MemberAvatarController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\RecipeImportController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\ShoppingController;
use App\Http\Controllers\TaskController;
use App\Http\Middleware\NoReferrer;
use App\Services\Instance\InstanceService;
use App\Support\AdminArea;
use App\Support\LandingPage;
use App\Support\SecureToken;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'send'])
        ->middleware('throttle:magic-link-request')
        ->name('login.send');

    // "Request an invitation" (REGISTRATION_MODE=invite).
    Route::get('/request-invitation', [AccessRequestController::class, 'create'])->name('access-request.create');
    Route::post('/request-invitation', [AccessRequestController::class, 'store'])
        ->middleware('throttle:access-request')
        ->name('access-request.store');

    // Token format is checked by the route constraint before any query runs: anything else is a 404.
    Route::middleware([NoReferrer::class, 'throttle:magic-link-consume'])->group(function () {
        Route::get('/login/{token}', [MagicLinkController::class, 'show'])->where('token', SecureToken::PATTERN)->name('magic-link.show');
        Route::post('/login/{token}', [MagicLinkController::class, 'consume'])->where('token', SecureToken::PATTERN)->name('magic-link.consume');
    });
});

// Links requested in a native app; works signed in too, because it only leads to the app.
Route::get('/app/login/{token}', [MagicLinkController::class, 'openApp'])
    ->where('token', SecureToken::PATTERN)
    ->middleware([NoReferrer::class, 'throttle:magic-link-consume'])
    ->name('magic-link.open-app');
Route::get('/.well-known/apple-app-site-association', AppleAppSiteAssociationController::class)->name('apps.apple-association');

// Confirms the address of a request for an invitation; works signed in or not.
Route::middleware([NoReferrer::class, 'throttle:magic-link-consume'])->group(function () {
    Route::get('/request-invitation/{token}', [AccessRequestController::class, 'show'])->where('token', SecureToken::PATTERN)->name('access-request.show');
    Route::post('/request-invitation/{token}', [AccessRequestController::class, 'confirm'])->where('token', SecureToken::PATTERN)->name('access-request.confirm');
});

// Invitation links work signed in or not; the magic link they send decides.
Route::middleware([NoReferrer::class])->group(function () {
    Route::get('/invite/{token}', [InvitationController::class, 'show'])
        ->where('token', SecureToken::PATTERN)
        ->middleware('throttle:magic-link-consume')
        ->name('invitation.show');
    Route::post('/invite/{token}', [InvitationController::class, 'send'])
        ->where('token', SecureToken::PATTERN)
        ->middleware('throttle:magic-link-request')
        ->name('invitation.send');
});

// Signed-in users see their dashboard; guests go to the landing page in their language.
Route::get('/', HomeController::class)->name('home');

// Public pages, one URL per language: /en, /de, /fr, /es and the legal pages below them.
Route::prefix('{locale}')->where(['locale' => LandingPage::localePattern()])->group(function () {
    Route::get('/', LandingController::class)->name('landing');

    // Imprint, privacy policy and terms of this instance (generated in the admin area or an external URL).
    Route::get('/legal/{type}', [LegalPageController::class, 'show'])
        ->whereIn('type', InstanceService::LEGAL_TYPES)
        ->name('legal.show');
});

// For search engines and AI crawlers (only the landing page is indexable).
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/llms.txt', [SeoController::class, 'llms'])->name('seo.llms');
Route::get('/og-image', [SeoController::class, 'ogImage'])->name('seo.og-image');

// Old links without a language (mails, bookmarks) go to the page in the visitor's language.
Route::get('/legal/{type}', [LegalPageController::class, 'redirect'])
    ->whereIn('type', InstanceService::LEGAL_TYPES)
    ->name('legal.redirect');

// Public: how to delete an account (linked from the app stores). Signed in: straight to the form.
Route::get('/delete-account', [DataController::class, 'deletionInfo'])->name('account.deletion-info');

Route::middleware('auth')->group(function () {
    Route::get('/account/data', [DataController::class, 'show'])->name('account.data');
    Route::get('/account/data/export', [DataController::class, 'export'])->middleware('throttle:export')->name('account.export');
    Route::middleware('throttle:family-write')->group(function () {
        Route::delete('/account', [DataController::class, 'destroy'])->name('account.destroy');
        Route::post('/family/deletion', [DataController::class, 'requestFamilyDeletion'])->name('family.deletion.store');
        Route::delete('/family/deletion', [DataController::class, 'cancelFamilyDeletion'])->name('family.deletion.destroy');
    });

    Route::get('/account/notifications', [NotificationController::class, 'show'])->name('account.notifications');
    Route::put('/account/notifications', [NotificationController::class, 'update'])->middleware('throttle:family-write')->name('account.notifications.update');
    Route::middleware('throttle:family-write')->group(function () {
        Route::put('/family/mail', [FamilyMailController::class, 'update'])->name('family.mail.update');
        Route::delete('/family/mail', [FamilyMailController::class, 'destroy'])->name('family.mail.destroy');
    });
    Route::post('/family/mail/test', [FamilyMailController::class, 'test'])->middleware('throttle:mail-test')->name('family.mail.test');

    Route::middleware('throttle:ai-key')->group(function () {
        Route::put('/family/ai', [FamilyAiController::class, 'update'])->name('family.ai.update');
        Route::post('/family/ai/test', [FamilyAiController::class, 'test'])->name('family.ai.test');
    });
    Route::delete('/family/ai', [FamilyAiController::class, 'destroy'])->middleware('throttle:family-write')->name('family.ai.destroy');

    Route::post('/logout', LogoutController::class)->name('logout');

    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::get('/tasks/{task}/images/{image}', [TaskController::class, 'image'])->name('tasks.images.show');
    Route::delete('/tasks/{task}/images/{image}', [TaskController::class, 'destroyImage'])
        ->middleware('throttle:task-image')->name('tasks.images.destroy');
    Route::middleware('throttle:task-write')->group(function () {
        Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
        Route::put('/tasks/{task}/done', [TaskController::class, 'complete'])->name('tasks.complete');
        Route::delete('/tasks/{task}/done', [TaskController::class, 'reopen'])->name('tasks.reopen');
        Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
        Route::match(['put', 'delete'], '/tasks/{task}/pin', [TaskController::class, 'pin'])->name('tasks.pin');
        Route::put('/tasks/{task}/repeat', [TaskController::class, 'repeat'])->name('tasks.repeat');
        Route::put('/tasks/{task}/subtasks/{subtask}/done', [TaskController::class, 'completeSubtask'])->name('tasks.subtasks.complete');
        Route::delete('/tasks/{task}/subtasks/{subtask}/done', [TaskController::class, 'reopenSubtask'])->name('tasks.subtasks.reopen');
    });

    Route::get('/recipes', [RecipeController::class, 'index'])->name('recipes.index');
    Route::get('/recipes/new', [RecipeController::class, 'create'])->name('recipes.create');
    Route::get('/recipes/import', [RecipeImportController::class, 'create'])->name('recipes.import');
    Route::post('/recipes/import', [RecipeImportController::class, 'store'])->middleware('throttle:recipe-import')->name('recipes.import.store');
    Route::get('/recipes/import/{import}', [RecipeImportController::class, 'show'])->name('recipes.import.show');
    Route::get('/recipes/import/{import}/image', [RecipeImportController::class, 'image'])->whereUuid('import')->name('recipes.import.image');
    Route::delete('/recipes/import/{import}', [RecipeImportController::class, 'destroy'])->middleware('throttle:recipe-write')->name('recipes.import.destroy');
    Route::get('/recipes/{recipe}', [RecipeController::class, 'show'])->name('recipes.show');
    Route::get('/recipes/{recipe}/edit', [RecipeController::class, 'edit'])->name('recipes.edit');
    Route::get('/recipes/{recipe}/image/{size}', [RecipeController::class, 'image'])->whereIn('size', ['full', 'thumb'])->name('recipes.image');
    Route::middleware('throttle:recipe-write')->group(function () {
        Route::post('/recipes', [RecipeController::class, 'store'])->name('recipes.store');
        Route::put('/recipes/{recipe}', [RecipeController::class, 'update'])->name('recipes.update');
        Route::delete('/recipes/{recipe}', [RecipeController::class, 'destroy'])->name('recipes.destroy');
        Route::put('/recipes/{recipe}/rating', [RecipeController::class, 'rate'])->name('recipes.rate');
        Route::post('/recipes/{recipe}/shopping', [RecipeController::class, 'shop'])->name('recipes.shop');
    });

    Route::get('/shopping', [ShoppingController::class, 'index'])->name('shopping.index');
    Route::middleware('throttle:shopping-write')->group(function () {
        Route::put('/shopping/items', [ShoppingController::class, 'update'])->name('shopping.items.update');
        Route::post('/shopping/trips', [ShoppingController::class, 'finish'])->name('shopping.trips.store');
    });

    Route::get('/family/new', [FamilyController::class, 'create'])->name('family.create');
    Route::post('/family', [FamilyController::class, 'store'])->middleware('throttle:family-write')->name('family.store');
    Route::get('/family', [FamilyController::class, 'show'])->name('family.show');
    Route::middleware('throttle:family-write')->group(function () {
        Route::post('/family/members', [FamilyController::class, 'storeMember'])->name('family.members.store');
        Route::delete('/family/members/{member}', [FamilyController::class, 'destroyMember'])->name('family.members.destroy');
    });
    // Profile picture: page, private image, upload and removal (oneself or a parent).
    Route::get('/family/members/{member}/picture', [MemberAvatarController::class, 'edit'])->name('family.members.avatar.edit');
    Route::get('/family/members/{member}/avatar', [MemberAvatarController::class, 'show'])->name('family.members.avatar.show');
    Route::middleware('throttle:member-avatar')->group(function () {
        Route::post('/family/members/{member}/avatar', [MemberAvatarController::class, 'store'])->name('family.members.avatar.store');
        Route::delete('/family/members/{member}/avatar', [MemberAvatarController::class, 'destroy'])->name('family.members.avatar.destroy');
    });
    Route::post('/family/members/{member}/invite', [FamilyController::class, 'invite'])
        ->middleware('throttle:invite')
        ->name('family.members.invite');

    Route::get('/account/passkeys', [PasskeyController::class, 'index'])->name('account.passkeys');
    Route::delete('/account/apps/{appToken}', [AppController::class, 'destroy'])->middleware('throttle:family-write')->name('account.apps.destroy');
    Route::get('/account/passkey', [PasskeyPromptController::class, 'show'])->name('account.passkey-prompt');
    Route::post('/account/passkey/dismiss', [PasskeyPromptController::class, 'dismiss'])->name('account.passkey-prompt.dismiss');

    // Laravel's password.confirm without passwords: passkey or sign in again.
    Route::get('/account/confirm', [ConfirmIdentityController::class, 'show'])->name('password.confirm');
    Route::post('/account/confirm/sign-in-again', [ConfirmIdentityController::class, 'reauthenticate'])->name('password.reauthenticate');
});

// The admin area moved to config('familyos.admin_path'); old bookmarks still work.
if (AdminArea::path() !== 'admin') {
    Route::redirect('/admin', '/'.AdminArea::path());
    Route::redirect('/admin/{rest}', '/'.AdminArea::path().'/{rest}')->where('rest', '.*');
}
