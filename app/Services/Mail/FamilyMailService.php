<?php

namespace App\Services\Mail;

use App\Mail\FamilyNotificationMail;
use App\Models\Family;
use App\Models\FamilyMailSettings;
use App\Models\User;
use App\Services\Family\FamilyService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\IpUtils;
use Throwable;

/**
 * Optional SMTP account of a family for family notifications (task done,
 * task assigned …). Only parents set, test and delete it. System mail
 * (sign-in, invitations) never goes through it. The password is stored
 * encrypted and never returned, rendered, logged or exported.
 */
class FamilyMailService
{
    /** Ports with transport encryption: 587 STARTTLS, 465 implicit TLS. */
    public const PORTS = [587 => 'tls', 465 => 'ssl'];

    /** Not public although PHP's filter flags let them pass: shared address space (CGNAT, VPNs), benchmarking, multicast, IPv4 inside IPv6. */
    private const BLOCKED_RANGES = [
        '100.64.0.0/10', '192.0.0.0/24', '198.18.0.0/15', '224.0.0.0/4',
        '::ffff:0:0/96', '64:ff9b::/96', '64:ff9b:1::/48', '2002::/16', 'ff00::/8',
    ];

    public function __construct(
        private readonly FamilyService $families,
        private readonly HostResolver $resolver,
        private readonly FamilyMailerFactory $mailers,
    ) {}

    public function settingsFor(User $actor): ?FamilyMailSettings
    {
        $family = $this->families->parentOf($actor)->family;

        return FamilyMailSettings::query()->where('family_id', $family->id)->first();
    }

    /**
     * @param  array{host: string, port: int, username: string, password?: string|null, from_address: string, from_name?: string|null, enabled?: bool, daily_limit?: int}  $data
     */
    public function save(User $actor, array $data): FamilyMailSettings
    {
        $family = $this->families->parentOf($actor)->family;
        $host = strtolower(trim($data['host']));
        $this->assertAllowedHost($host);

        $settings = FamilyMailSettings::query()->firstOrNew(['family_id' => $family->id]);
        if (! $settings->exists && blank($data['password'] ?? null)) {
            throw ValidationException::withMessages(['password' => __('Enter the password of the mail account.')]);
        }

        $settings->fill([
            'host' => $host,
            'port' => $data['port'],
            'username' => $data['username'],
            'from_address' => $data['from_address'],
            'from_name' => $data['from_name'] ?? null,
            'enabled' => $data['enabled'] ?? true,
            'daily_limit' => $data['daily_limit'] ?? 50,
        ]);
        // An empty password on update keeps the stored one (the form never shows it).
        if (filled($data['password'] ?? null)) {
            $settings->password = (string) $data['password'];
        }
        $settings->forceFill([
            'family_id' => $family->id,
            'encryption' => self::PORTS[(int) $data['port']] ?? 'tls',
        ]);
        if ($settings->isDirty(['host', 'port', 'username', 'password'])) {
            $settings->forceFill(['last_verified_at' => null, 'last_failure_at' => null]);
        }
        $settings->save();

        return $settings;
    }

    public function delete(User $actor): void
    {
        $family = $this->families->parentOf($actor)->family;
        FamilyMailSettings::query()->where('family_id', $family->id)->delete();
    }

    /** Sends a test mail to the parent who asks. Errors come back as a friendly message, never the server's answer. */
    public function sendTest(User $actor): void
    {
        $settings = $this->settingsFor($actor);
        if ($settings === null) {
            throw ValidationException::withMessages(['mail' => __('Save the mail account first.')]);
        }

        $mail = new FamilyNotificationMail(
            subjectLine: __('Test email from :app', ['app' => config('app.name')]),
            body: __('Your family mail account works. Family notifications can now be sent by email.'),
            url: url('/'),
            fromAddress: $settings->from_address,
            fromName: $settings->from_name,
            mailLocale: $actor->locale ?: app()->getLocale(),
        );

        if (! $this->deliver($settings, $actor->email, $mail, countsTowardLimit: false)) {
            throw ValidationException::withMessages(['mail' => __('The test email could not be sent. Check server, port, user name and password.')]);
        }
        $settings->forceFill(['last_verified_at' => now()])->save();
    }

    /** Whether the family can send notifications by mail right now. */
    public function activeFor(Family $family): ?FamilyMailSettings
    {
        return FamilyMailSettings::query()->where('family_id', $family->id)->where('enabled', true)->first();
    }

    /**
     * Sends one mail through the family account. Never throws: a failure is
     * logged without credentials and recorded for the parents, and the action
     * that caused the mail stays done.
     */
    public function deliver(FamilyMailSettings $settings, string $to, FamilyNotificationMail $mail, bool $countsTowardLimit = true): bool
    {
        if ($countsTowardLimit && ! $this->takeFromDailyLimit($settings)) {
            Log::warning('Family mail daily limit reached.', ['family_id' => $settings->family_id]);

            return false;
        }

        try {
            // Checked again at send time: DNS may have changed since saving (rebinding).
            $this->assertAllowedHost($settings->host);
            $this->mailers->make($settings)->to($to)->send($mail);

            return true;
        } catch (Throwable $e) {
            $settings->forceFill(['last_failure_at' => now()])->save();
            Log::warning('Family mail could not be sent.', ['family_id' => $settings->family_id, 'error' => $e::class]);

            return false;
        }
    }

    /** Rejects hosts that resolve to private, loopback, link-local or reserved addresses (SSRF). */
    public function assertAllowedHost(string $host): void
    {
        $invalid = fn () => ValidationException::withMessages(['host' => __('This mail server is not allowed. Use the public address of your mail provider.')]);

        if ($host === '' || ! preg_match('/^[a-z0-9.-]+$|^[0-9a-f:.]+$/i', $host)) {
            throw $invalid();
        }
        if (config('familyos.family_mail.allow_private_hosts')) {
            return;
        }

        $ips = $this->resolver->resolve($host);
        if ($ips === []) {
            throw ValidationException::withMessages(['host' => __('This mail server could not be found.')]);
        }
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false
                || IpUtils::checkIp($ip, self::BLOCKED_RANGES)) {
                throw $invalid();
            }
        }
    }

    /** Atomically counts one mail against today's limit; false when the limit is used up. */
    private function takeFromDailyLimit(FamilyMailSettings $settings): bool
    {
        $today = now()->toDateString();

        return DB::transaction(function () use ($settings, $today) {
            FamilyMailSettings::query()->whereKey($settings->id)
                ->where(fn ($q) => $q->whereNull('sent_on')->orWhere('sent_on', '!=', $today))
                ->update(['sent_on' => $today, 'sent_today' => 0]);

            return FamilyMailSettings::query()->whereKey($settings->id)
                ->whereColumn('sent_today', '<', 'daily_limit')
                ->increment('sent_today') === 1;
        });
    }
}
