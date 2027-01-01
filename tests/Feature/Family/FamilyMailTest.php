<?php

use App\Mail\FamilyNotificationMail;
use App\Mail\MagicLinkMail;
use App\Models\FamilyMailSettings;
use App\Models\Member;
use App\Models\Task;
use App\Models\User;
use App\Notifications\Channels\AppPushChannel;
use App\Notifications\Channels\WebPushChannel;
use App\Notifications\TaskCompletedNotification;
use App\Services\Mail\FamilyMailerFactory;
use App\Services\Mail\HostResolver;
use App\Services\Notifications\NotificationPreferenceService;
use App\Services\Push\PushSender;
use Illuminate\Mail\Mailer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Tests\Support\FakeFamilyMailerFactory;
use Tests\Support\FakeHostResolver;
use Tests\Support\FakePushSender;

beforeEach(function () {
    $this->resolver = new FakeHostResolver;
    $this->mailers = new FakeFamilyMailerFactory;
    app()->instance(HostResolver::class, $this->resolver);
    app()->instance(FamilyMailerFactory::class, $this->mailers);
});

function mailSettings(array $overrides = []): array
{
    return array_merge([
        'host' => 'smtp.example.com',
        'port' => 587,
        'username' => 'family@example.com',
        'password' => 'very-secret-password',
        'from_address' => 'family@example.com',
        'from_name' => 'Family Mustermann',
        'daily_limit' => 50,
    ], $overrides);
}

it('lets parents store the mail account with an encrypted password', function () {
    $erika = parentUser();

    $this->actingAs($erika)->putJson('/api/family/mail', mailSettings())
        ->assertOk()
        ->assertJsonPath('data.has_password', true)
        ->assertJsonPath('data.encryption', 'tls')
        ->assertJsonMissingPath('data.password')
        ->assertDontSee('very-secret-password');

    $raw = DB::table('family_mail_settings')->value('password');
    expect($raw)->not->toContain('very-secret-password')
        ->and(FamilyMailSettings::first()->password)->toBe('very-secret-password');
});

it('keeps the password when it is left empty on update', function () {
    $erika = parentUser();
    $this->actingAs($erika)->putJson('/api/family/mail', mailSettings())->assertOk();

    $this->actingAs($erika)->putJson('/api/family/mail', mailSettings(['password' => '', 'port' => 465]))
        ->assertOk()->assertJsonPath('data.encryption', 'ssl');

    expect(FamilyMailSettings::first()->password)->toBe('very-secret-password');
});

it('never shows the password in the family page', function () {
    $erika = parentUser();
    $this->actingAs($erika)->putJson('/api/family/mail', mailSettings())->assertOk();

    $this->actingAs($erika)->get('/family')->assertOk()->assertSee('smtp.example.com')->assertDontSee('very-secret-password');
    $this->actingAs($erika)->getJson('/api/family/mail')->assertOk()->assertDontSee('very-secret-password');
    $this->actingAs($erika)->getJson('/api/family/export')->assertOk()->assertDontSee('very-secret-password');
});

it('keeps children out of the mail account', function () {
    $erika = parentUser();
    $lisa = User::factory()->create();
    Member::factory()->child()->withUser($lisa)->create(['family_id' => $erika->member->family_id]);

    $this->actingAs($lisa)->getJson('/api/family/mail')->assertForbidden();
    $this->actingAs($lisa)->putJson('/api/family/mail', mailSettings())->assertForbidden();
    $this->actingAs($lisa)->postJson('/api/family/mail/test')->assertForbidden();
    $this->actingAs($lisa)->deleteJson('/api/family/mail')->assertForbidden();
    $this->actingAs($lisa)->get('/family')->assertDontSee(__('SMTP server'));
});

it('rejects mail servers on private networks', function (string $host, array $ips) {
    $this->resolver->hosts[$host] = $ips;

    $this->actingAs(parentUser())->putJson('/api/family/mail', mailSettings(['host' => $host]))
        ->assertUnprocessable()->assertJsonValidationErrors('host');
})->with([
    'loopback' => ['localhost', ['127.0.0.1']],
    'private' => ['mail.lan', ['192.168.1.10']],
    'link-local / metadata' => ['metadata.example.com', ['169.254.169.254']],
    'ipv6 loopback' => ['v6.example.com', ['::1']],
    'shared address space' => ['shared.example.com', ['100.64.0.5']],
    'private ipv4 inside ipv6' => ['mapped.example.com', ['::ffff:10.0.0.5']],
    'one private among public' => ['mixed.example.com', ['93.184.215.14', '10.0.0.5']],
    'unresolvable' => ['nowhere.example.com', []],
    'ip literal' => ['10.1.2.3', ['10.1.2.3']],
]);

it('allows private hosts when the self-hoster turns it on', function () {
    config(['familyos.family_mail.allow_private_hosts' => true]);
    $this->resolver->hosts['mail.lan'] = ['192.168.1.10'];

    $this->actingAs(parentUser())->putJson('/api/family/mail', mailSettings(['host' => 'mail.lan']))->assertOk();
});

it('requires encryption when it sends', function (int $port, string $encryption) {
    $settings = (new FamilyMailSettings)->forceFill([...mailSettings(['port' => $port]), 'encryption' => $encryption]);

    /** @var Mailer $mailer */
    $mailer = (new FamilyMailerFactory)->make($settings);
    $transport = $mailer->getSymfonyTransport();

    expect($transport)->toBeInstanceOf(EsmtpTransport::class)
        ->and($transport->isTlsRequired())->toBeTrue();
})->with([[587, 'tls'], [465, 'ssl']]);

it('only accepts the encrypted SMTP ports', function () {
    $this->actingAs(parentUser())->putJson('/api/family/mail', mailSettings(['port' => 25]))
        ->assertUnprocessable()->assertJsonValidationErrors('port');
});

it('sends a test mail to the parent and reports failures without server details', function () {
    Mail::fake();
    $erika = parentUser();
    $this->actingAs($erika)->putJson('/api/family/mail', mailSettings())->assertOk();

    $this->actingAs($erika)->postJson('/api/family/mail/test')->assertOk()->assertJsonPath('data.sent_to', 'erika@example.com');
    Mail::assertSent(FamilyNotificationMail::class, fn ($mail) => $mail->hasTo('erika@example.com') && $mail->hasFrom('family@example.com'));
    expect(FamilyMailSettings::first()->last_verified_at)->not->toBeNull();

    Log::spy();
    $this->mailers->fail = true;
    $this->actingAs($erika)->postJson('/api/family/mail/test')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('mail')
        ->assertDontSee('Connection refused')
        ->assertDontSee('secret-user');
    Log::shouldHaveReceived('warning')->withArgs(fn ($message, $context) => ! str_contains(json_encode($context), 'secret'));
});

it('never sends system mail through the family account', function () {
    Mail::fake();
    $erika = parentUser();
    FamilyMailSettings::query()->forceCreate([...mailSettings(), 'family_id' => $erika->member->family_id, 'encryption' => 'tls']);

    $this->post('/login', ['email' => 'erika@example.com'])->assertRedirect();
    Mail::assertSent(MagicLinkMail::class);

    expect($this->mailers->used)->toBe([]);
});

it('sends notifications by email when the member chose it, and push otherwise', function () {
    Mail::fake();
    $push = new FakePushSender;
    app()->instance(PushSender::class, $push);
    config(['familyos.push.public_key' => 'pub', 'familyos.push.private_key' => 'priv']);

    $erika = parentUser();
    $this->actingAs($erika)->putJson('/api/family/mail', mailSettings())->assertOk();
    $this->actingAs($erika)->putJson('/api/me/notifications', ['preferences' => ['task_completed' => 'mail']])
        ->assertOk()->assertJsonFragment(['type' => 'task_completed', 'channel' => 'mail']);

    $max = User::factory()->create();
    Member::factory()->withUser($max)->create(['family_id' => $erika->member->family_id, 'name' => 'Max']);
    $task = Task::factory()->create(['family_id' => $erika->member->family_id, 'created_by_id' => $erika->member->id, 'title' => 'Feed the cat']);

    $this->actingAs($max)->putJson("/api/tasks/{$task->id}/done")->assertOk();

    Mail::assertSent(FamilyNotificationMail::class, fn ($mail) => $mail->hasTo('erika@example.com') && $mail->body === 'Feed the cat');
});

it('falls back to push when the family has no mail account', function () {
    $erika = parentUser();
    $this->actingAs($erika)->putJson('/api/me/notifications', ['preferences' => ['task_completed' => 'mail']])->assertOk();

    expect(app(NotificationPreferenceService::class)
        ->channels($erika, new TaskCompletedNotification(Task::factory()->create(['family_id' => $erika->member->family_id]), $erika->member)))
        ->toBe([WebPushChannel::class, AppPushChannel::class]);
});

it('stops at the daily limit and keeps the action done when mail fails', function () {
    Mail::fake();
    $erika = parentUser();
    $this->actingAs($erika)->putJson('/api/family/mail', mailSettings(['daily_limit' => 1]))->assertOk();
    $this->actingAs($erika)->putJson('/api/me/notifications', ['preferences' => ['task_completed' => 'mail']])->assertOk();
    $max = User::factory()->create();
    Member::factory()->withUser($max)->create(['family_id' => $erika->member->family_id]);
    $tasks = Task::factory()->count(2)->create(['family_id' => $erika->member->family_id, 'created_by_id' => $erika->member->id]);

    foreach ($tasks as $task) {
        $this->actingAs($max)->putJson("/api/tasks/{$task->id}/done")->assertOk();
    }
    Mail::assertSentCount(1);

    $this->mailers->fail = true;
    $third = Task::factory()->create(['family_id' => $erika->member->family_id, 'created_by_id' => $erika->member->id]);
    FamilyMailSettings::query()->update(['daily_limit' => 10]);
    $this->actingAs($max)->putJson("/api/tasks/{$third->id}/done")->assertOk();

    expect($third->fresh()->completed_at)->not->toBeNull()
        ->and(FamilyMailSettings::first()->last_failure_at)->not->toBeNull();
    $this->actingAs($erika)->get('/family')->assertSee(__('Check the settings and send a test email.'), false);
});

it('validates notification preferences', function () {
    $this->actingAs(parentUser())->putJson('/api/me/notifications', ['preferences' => ['task_completed' => 'fax']])->assertUnprocessable();
    $this->actingAs(parentUser2())->putJson('/api/me/notifications', ['preferences' => ['unknown_type' => 'push']])->assertUnprocessable();
});

it('shows the notification page in the web app', function () {
    $erika = parentUser();
    $this->actingAs($erika)->get('/account/notifications')->assertOk()->assertSee(__('Someone ticked off a task you created'));
    $this->actingAs($erika)->put('/account/notifications', ['preferences' => ['task_assigned' => 'none']])->assertRedirect(route('account.notifications'));
    $this->actingAs($erika)->getJson('/api/me/notifications')->assertJsonFragment(['type' => 'task_assigned', 'channel' => 'none']);
});

it('removes the mail account with the family', function () {
    $erika = parentUser();
    $this->actingAs($erika)->putJson('/api/family/mail', mailSettings())->assertOk();
    $erika->member->family->delete();

    expect(FamilyMailSettings::count())->toBe(0);
});

function parentUser2(): User
{
    $user = User::factory()->create();
    Member::factory()->withUser($user)->create();

    return $user;
}

it('exports mail settings without credentials and the notification preferences', function () {
    $erika = parentUser();
    $this->actingAs($erika)->putJson('/api/family/mail', mailSettings())->assertOk();
    $this->actingAs($erika)->putJson('/api/me/notifications', ['preferences' => ['task_completed' => 'both']])->assertOk();

    $export = $this->actingAs($erika)->getJson('/api/family/export')->assertOk();

    $export->assertJsonPath('mail_settings.host', 'smtp.example.com')
        ->assertJsonMissingPath('mail_settings.password')
        ->assertJsonMissingPath('mail_settings.username')
        ->assertJsonPath('notification_preferences.0.member_id', $erika->member->id)
        ->assertJsonPath('notification_preferences.0.channel', 'both');
});
