<?php

use App\Models\Family;
use App\Models\Member;
use App\Models\Recipe;
use App\Models\Task;
use App\Models\User;
use App\Services\Auth\ReviewAccess;
use App\Services\Instance\SetupCheck;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\PersonalAccessToken;

const REVIEW_CODE = 'abcd-1234-efgh-5678';

beforeEach(function () {
    $this->withoutDefer();
    Mail::fake();
    config(['familyos.admin_email' => 'admin@example.com', 'familyos.registration_mode' => 'closed', 'familyos.review' => ['email' => 'review@example.com', 'code' => REVIEW_CODE]]);
});

function reviewSignIn(string $email = 'review@example.com', string $code = REVIEW_CODE, string $language = 'en'): TestResponse
{
    app('auth')->forgetGuards();

    return test()->postJson('/api/auth/code', ['email' => $email, 'code' => $code, 'device_name' => 'iPhone'], ['Accept-Language' => $language]);
}

it('opens a sample family with the code', function () {
    $real = parentUser();
    $this->getJson('/api/instance')->assertJsonPath('data.code_login', true);

    $response = reviewSignIn(' Review@Example.com', 'ABCD1234 EFGH5678')->assertCreated();
    expect($response->headers->get('Cache-Control'))->toContain('no-store');

    app('auth')->forgetGuards();
    $this->withToken($response->json('data.token'));
    $this->getJson('/api/me')->assertOk()->assertJsonPath('data.email', 'review@example.com')->assertJsonPath('data.member.role', 'parent')->assertJsonPath('data.ai', null);
    $this->getJson('/api/members')->assertJsonCount(4, 'data');
    expect($this->getJson('/api/tasks')->assertOk()->json('data'))->toHaveCount(7);
    expect($this->getJson('/api/recipes')->assertOk()->json('data'))->toHaveCount(3);
    expect(collect($this->getJson('/api/shopping')->assertOk()->json('data.products'))->whereNotNull('quantity'))->toHaveCount(4);

    expect(User::where('is_review', true)->sole()->is_admin)->toBeFalse()
        ->and($real->member->family->tasks()->count())->toBe(0);
    Mail::assertNothingSent();
});

it('speaks German to German phones and English to all others', function (string $language, string $family) {
    reviewSignIn(language: $language)->assertCreated();

    expect(Family::sole()->name)->toBe($family);
})->with([['de', 'Familie Mustermann'], ['fr', 'Sample family']]);

it('gives one answer for everything that does not fit', function (string $email, string $code) {
    parentUser();

    $response = reviewSignIn($email, $code)->assertUnprocessable();
    expect($response->json('errors.code'))->toHaveCount(1);
    $this->assertDatabaseCount('personal_access_tokens', 0);
    expect(User::where('is_review', true)->exists())->toBeFalse();
})->with([
    'wrong code' => ['review@example.com', 'abcd-1234-efgh-5679'],
    'part of the code' => ['review@example.com', 'abcd'],
    'only signs' => ['review@example.com', '----'],
    'other person' => ['erika@example.com', REVIEW_CODE],
    'unknown person' => ['nobody@example.com', REVIEW_CODE],
]);

it('is off without a long code, for the admin address and by default', function (?string $email, ?string $code) {
    config(['familyos.review' => ['email' => $email, 'code' => $code]]);

    $this->getJson('/api/instance')->assertJsonPath('data.code_login', false);
    reviewSignIn($email ?: 'review@example.com', $code ?: '-')->assertUnprocessable();
    expect(User::count())->toBe(0);
})->with([
    'default' => [null, null],
    'empty' => ['', ''],
    'no address' => ['', REVIEW_CODE],
    'short code' => ['review@example.com', 'abc-123-----------------'],
    'admin' => ['admin@example.com', REVIEW_CODE],
]);

it('never opens the account of a real person', function () {
    parentUser();
    config(['familyos.review.email' => 'erika@example.com']);

    reviewSignIn('erika@example.com')->assertUnprocessable();
    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('rejects SQL injection payloads', function (string $payload) {
    foreach ([$payload, rawurlencode($payload)] as $value) {
        foreach ([reviewSignIn($value), reviewSignIn(code: $value)] as $response) {
            $response->assertUnprocessable();
            expect($response->getContent())->not->toContain('SQLSTATE')->not->toContain('pgsql');
        }
        $this->travel(2)->minutes();
    }
    expect(User::count())->toBe(0);
})->with(["' OR '1'='1", "' OR 1=1 --", "admin'--", "'; DROP TABLE users; --", '" OR ""="', "1' UNION SELECT NULL--"]);

it('limits the tries', function () {
    foreach (range(1, 5) as $try) {
        reviewSignIn(code: 'wrong-code-'.$try)->assertUnprocessable();
    }
    reviewSignIn()->assertTooManyRequests();
});

it('keeps the sample data for a day and then starts afresh', function () {
    reviewSignIn();
    $family = Family::sole();
    Task::query()->first()->forceFill(['title' => 'Changed'])->save();

    $this->travel(1)->hours();
    reviewSignIn()->assertCreated();
    expect(Family::sole()->id)->toBe($family->id)->and(Task::where('title', 'Changed')->exists())->toBeTrue();

    $this->travel(24)->hours();
    reviewSignIn()->assertCreated();
    expect(Family::sole()->id)->not->toBe($family->id)
        ->and(Task::withTrashed()->where('title', 'Changed')->exists())->toBeFalse()
        ->and(PersonalAccessToken::count())->toBe(3);
});

it('lets the reviewer delete the account and come back', function () {
    $token = reviewSignIn()->json('data.token');
    app('auth')->forgetGuards();
    $this->withToken($token)->deleteJson('/api/me', ['confirmation' => 'review@example.com'])->assertSuccessful();
    expect(User::count())->toBe(0)->and(Family::count())->toBe(0);

    $this->withoutToken();
    reviewSignIn()->assertCreated();
    expect(Recipe::count())->toBe(3);
});

it('sends no mail to or from the sample account', function () {
    $token = reviewSignIn()->json('data.token');
    $this->postJson('/api/auth/magic-link', ['email' => 'review@example.com', 'code_challenge' => str_repeat('a', 64)])->assertAccepted();

    app('auth')->forgetGuards();
    $free = Member::where('role', Member::ROLE_PARENT)->whereNull('user_id')->sole();
    $this->withToken($token)->postJson("/api/members/{$free->id}/invitation", ['email' => 'max@example.com'])->assertUnprocessable();
    Mail::assertNothingSent();
});

it('deletes the account when it is switched off or gets another address', function (array $review) {
    $real = parentUser();
    reviewSignIn();
    $this->artisan('families:purge')->assertSuccessful();
    expect(User::where('is_review', true)->exists())->toBeTrue();

    config(['familyos.review' => $review]);
    $this->artisan('families:purge')->assertSuccessful();
    expect(User::sole()->id)->toBe($real->id)
        ->and(Family::sole()->id)->toBe($real->member->family_id)
        ->and(PersonalAccessToken::count())->toBe(0);
})->with([[['email' => null, 'code' => null]], [['email' => 'other@example.com', 'code' => REVIEW_CODE]]]);

it('tells the operator whether the account is ready, only once they set it up', function () {
    $item = fn () => collect(app(SetupCheck::class)->items())->firstWhere('key', 'review');
    expect($item()['ok'])->toBeTrue();

    config(['familyos.review.code' => 'short']);
    expect($item()['ok'])->toBeFalse()->and(json_encode($item()))->not->toContain('short"');

    config(['familyos.review' => ['email' => null, 'code' => null]]);
    expect($item())->toBeNull()->and(ReviewAccess::enabled())->toBeFalse();
});
