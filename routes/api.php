<?php

use App\Http\Controllers\Api\AccessRequestController;
use App\Http\Controllers\Api\AppPushDeviceController;
use App\Http\Controllers\Api\Auth\MagicLinkController;
use App\Http\Controllers\Api\Auth\ReviewLoginController;
use App\Http\Controllers\Api\Auth\TokenController;
use App\Http\Controllers\Api\DataController;
use App\Http\Controllers\Api\FamilyAiController;
use App\Http\Controllers\Api\FamilyController;
use App\Http\Controllers\Api\FamilyMailController;
use App\Http\Controllers\Api\InstanceController;
use App\Http\Controllers\Api\MeController;
use App\Http\Controllers\Api\MemberAvatarController;
use App\Http\Controllers\Api\MemberController;
use App\Http\Controllers\Api\ModuleController;
use App\Http\Controllers\Api\NotificationPreferenceController;
use App\Http\Controllers\Api\PasskeyController;
use App\Http\Controllers\Api\PushSubscriptionController;
use App\Http\Controllers\Api\RecipeController;
use App\Http\Controllers\Api\RecipeImportController;
use App\Http\Controllers\Api\ShoppingController;
use App\Http\Controllers\Api\SubtaskController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\TaskImageController;
use App\Support\SecureToken;
use Illuminate\Support\Facades\Route;

// Public: what a client needs to know about this instance before sign-in.
Route::get('/instance', InstanceController::class)->middleware('throttle:api')->name('api.instance');

Route::post('/access-requests', [AccessRequestController::class, 'store'])->middleware('throttle:access-request')->name('api.access-requests.store');
Route::post('/access-requests/{token}/confirmation', [AccessRequestController::class, 'confirm'])
    ->where('token', SecureToken::PATTERN)
    ->middleware('throttle:magic-link-consume')
    ->name('api.access-requests.confirm');

// Sign-in of native apps: ask for a link, then exchange it for a token. Same rules and limits as the web.
Route::middleware('throttle:magic-link-request')->group(function () {
    Route::post('/auth/magic-link', [MagicLinkController::class, 'store'])->name('api.auth.magic-link');
    Route::post('/invitations/{token}', [MagicLinkController::class, 'invitation'])
        ->where('token', SecureToken::PATTERN)
        ->name('api.invitations.accept');
});
Route::post('/auth/token', [TokenController::class, 'store'])->middleware('throttle:magic-link-consume')->name('api.auth.token.store');

Route::post('/auth/code', [ReviewLoginController::class, 'store'])->middleware('throttle:code-login')->name('api.auth.code.store');

// JSON API for the PWA (session cookie via Sanctum) and later native apps (tokens).
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::get('/me', [MeController::class, 'show'])->name('api.me');
    Route::patch('/me', [MeController::class, 'update'])->middleware('throttle:family-write')->name('api.me.update');
    Route::put('/me/ai-consent', [MeController::class, 'aiConsent'])->middleware('throttle:family-write')->name('api.me.ai-consent');
    Route::delete('/auth/token', [TokenController::class, 'destroyCurrent'])->name('api.auth.token.destroy');
    Route::get('/auth/tokens', [TokenController::class, 'index'])->name('api.auth.tokens.index');
    Route::delete('/auth/tokens/{appToken}', [TokenController::class, 'destroy'])->name('api.auth.tokens.destroy');
    Route::get('/modules', ModuleController::class)->name('api.modules.index');
    Route::get('/passkeys', [PasskeyController::class, 'index'])->name('api.passkeys.index');

    Route::get('/family', [FamilyController::class, 'show'])->name('api.family.show');
    Route::post('/family', [FamilyController::class, 'store'])->middleware('throttle:family-write')->name('api.family.store');
    Route::patch('/family', [FamilyController::class, 'update'])->middleware('throttle:family-write')->name('api.family.update');

    // Data rights: export (parents), deleting the family (parents, grace period) and one's own account.
    Route::get('/family/export', [DataController::class, 'export'])->middleware('throttle:export')->name('api.family.export');
    Route::middleware('throttle:family-write')->group(function () {
        Route::post('/family/deletion', [DataController::class, 'requestFamilyDeletion'])->name('api.family.deletion.store');
        Route::delete('/family/deletion', [DataController::class, 'cancelFamilyDeletion'])->name('api.family.deletion.destroy');
        Route::delete('/me', [DataController::class, 'destroyAccount'])->name('api.me.destroy');
    });

    // The family's own SMTP account for family notifications (parents only; password never returned).
    Route::get('/family/ai', [FamilyAiController::class, 'show'])->name('api.family.ai.show');
    Route::middleware('throttle:ai-key')->group(function () {
        Route::put('/family/ai', [FamilyAiController::class, 'update'])->name('api.family.ai.update');
        Route::post('/family/ai/test', [FamilyAiController::class, 'test'])->name('api.family.ai.test');
    });
    Route::delete('/family/ai', [FamilyAiController::class, 'destroy'])->middleware('throttle:family-write')->name('api.family.ai.destroy');

    Route::get('/family/mail', [FamilyMailController::class, 'show'])->name('api.family.mail.show');
    Route::middleware('throttle:family-write')->group(function () {
        Route::put('/family/mail', [FamilyMailController::class, 'update'])->name('api.family.mail.update');
        Route::delete('/family/mail', [FamilyMailController::class, 'destroy'])->name('api.family.mail.destroy');
    });
    Route::post('/family/mail/test', [FamilyMailController::class, 'test'])->middleware('throttle:mail-test')->name('api.family.mail.test');

    Route::get('/me/notifications', [NotificationPreferenceController::class, 'show'])->name('api.notifications.show');
    Route::put('/me/notifications', [NotificationPreferenceController::class, 'update'])->middleware('throttle:family-write')->name('api.notifications.update');

    Route::get('/members', [MemberController::class, 'index'])->name('api.members.index');
    Route::middleware('throttle:family-write')->group(function () {
        Route::post('/members', [MemberController::class, 'store'])->name('api.members.store');
        Route::patch('/members/{member}', [MemberController::class, 'update'])->name('api.members.update');
        Route::delete('/members/{member}', [MemberController::class, 'destroy'])->name('api.members.destroy');
    });
    Route::get('/members/{member}/avatar', [MemberAvatarController::class, 'show'])->name('api.members.avatar.show');
    Route::middleware('throttle:member-avatar')->group(function () {
        Route::post('/members/{member}/avatar', [MemberAvatarController::class, 'store'])->name('api.members.avatar.store');
        Route::delete('/members/{member}/avatar', [MemberAvatarController::class, 'destroy'])->name('api.members.avatar.destroy');
    });
    Route::post('/members/{member}/invitation', [MemberController::class, 'invite'])
        ->middleware('throttle:invite')
        ->name('api.members.invite');

    Route::get('/tasks', [TaskController::class, 'index'])->name('api.tasks.index');
    Route::middleware('throttle:task-write')->group(function () {
        Route::post('/tasks', [TaskController::class, 'store'])->name('api.tasks.store');
        Route::patch('/tasks/{task}', [TaskController::class, 'update'])->name('api.tasks.update');
        Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('api.tasks.destroy');
        Route::put('/tasks/{task}/done', [TaskController::class, 'complete'])->name('api.tasks.complete');
        Route::delete('/tasks/{task}/done', [TaskController::class, 'reopen'])->name('api.tasks.reopen');

        Route::post('/tasks/{task}/subtasks', [SubtaskController::class, 'store'])->name('api.subtasks.store');
        Route::patch('/tasks/{task}/subtasks/{subtask}', [SubtaskController::class, 'update'])->name('api.subtasks.update');
        Route::delete('/tasks/{task}/subtasks/{subtask}', [SubtaskController::class, 'destroy'])->name('api.subtasks.destroy');
        Route::put('/tasks/{task}/subtasks/{subtask}/done', [SubtaskController::class, 'complete'])->name('api.subtasks.complete');
        Route::delete('/tasks/{task}/subtasks/{subtask}/done', [SubtaskController::class, 'reopen'])->name('api.subtasks.reopen');
    });

    Route::get('/tasks/{task}/images/{image}', [TaskImageController::class, 'show'])->name('api.task-images.show');
    Route::middleware('throttle:task-image')->group(function () {
        Route::post('/tasks/{task}/images', [TaskImageController::class, 'store'])->name('api.task-images.store');
        Route::delete('/tasks/{task}/images/{image}', [TaskImageController::class, 'destroy'])->name('api.task-images.destroy');
    });

    Route::get('/shopping', [ShoppingController::class, 'index'])->name('api.shopping.index');
    Route::middleware('throttle:shopping-write')->group(function () {
        Route::put('/shopping/items', [ShoppingController::class, 'update'])->name('api.shopping.items.update');
        Route::post('/shopping/trips', [ShoppingController::class, 'finish'])->name('api.shopping.trips.store');
        Route::delete('/shopping/trips/{trip}', [ShoppingController::class, 'undo'])->whereUuid('trip')->name('api.shopping.trips.destroy');
    });

    Route::get('/recipe-imports', [RecipeImportController::class, 'index'])->name('api.recipe-imports.index');
    Route::post('/recipe-imports', [RecipeImportController::class, 'store'])->middleware('throttle:recipe-import')->name('api.recipe-imports.store');
    Route::get('/recipe-imports/{import}', [RecipeImportController::class, 'show'])->name('api.recipe-imports.show');
    Route::get('/recipe-imports/{import}/image', [RecipeImportController::class, 'image'])->whereUuid('import')->name('api.recipe-imports.image');
    Route::delete('/recipe-imports/{import}', [RecipeImportController::class, 'destroy'])->middleware('throttle:recipe-write')->name('api.recipe-imports.destroy');

    Route::get('/recipes', [RecipeController::class, 'index'])->name('api.recipes.index');
    Route::get('/recipes/{recipe}', [RecipeController::class, 'show'])->name('api.recipes.show');
    Route::get('/recipes/{recipe}/image/{size}', [RecipeController::class, 'image'])->whereIn('size', ['full', 'thumb'])->name('api.recipes.image.show');
    Route::middleware('throttle:recipe-write')->group(function () {
        Route::post('/recipes', [RecipeController::class, 'store'])->name('api.recipes.store');
        Route::patch('/recipes/{recipe}', [RecipeController::class, 'update'])->name('api.recipes.update');
        Route::delete('/recipes/{recipe}', [RecipeController::class, 'destroy'])->name('api.recipes.destroy');
        Route::put('/recipes/{recipe}/rating', [RecipeController::class, 'rate'])->name('api.recipes.rate');
        Route::post('/recipes/{recipe}/shopping', [RecipeController::class, 'shop'])->name('api.recipes.shop');
        Route::delete('/recipes/{recipe}/rating', [RecipeController::class, 'unrate'])->name('api.recipes.unrate');
        // POST: PHP only reads multipart bodies of POST requests.
        Route::post('/recipes/{recipe}/image', [RecipeController::class, 'storeImage'])->name('api.recipes.image.store');
        Route::delete('/recipes/{recipe}/image', [RecipeController::class, 'destroyImage'])->name('api.recipes.image.destroy');
    });

    Route::middleware('throttle:push-subscription')->group(function () {
        Route::post('/push-subscriptions', [PushSubscriptionController::class, 'store'])->name('api.push.store');
        Route::delete('/push-subscriptions', [PushSubscriptionController::class, 'destroy'])->name('api.push.destroy');
        Route::put('/push-device', [AppPushDeviceController::class, 'update'])->name('api.push-device.update');
        Route::delete('/push-device', [AppPushDeviceController::class, 'destroy'])->name('api.push-device.destroy');
    });
});
