<?php

namespace App\Services\Instance;

use App\Services\Auth\ReviewAccess;
use App\Services\Push\ApnsSender;
use App\Services\Push\WebPushSender;
use App\Support\Registration;

/**
 * First-run checklist for operators: what is missing in the configuration.
 * Shown on the admin dashboard; never reveals secret values, only whether
 * something is set.
 */
class SetupCheck
{
    public function __construct(private readonly InstanceService $instance) {}

    /**
     * @return list<array{key: string, label: string, ok: bool, required: bool, hint: string}>
     */
    public function items(): array
    {
        $mailer = (string) config('mail.default');
        $smtpHost = (string) config('mail.mailers.smtp.host');
        $mailOk = ! in_array($mailer, ['log', 'array'], true)
            && ($mailer !== 'smtp' || ! in_array($smtpHost, ['', '127.0.0.1', 'localhost'], true));
        $legal = $this->instance->legalLinks();

        return [
            [
                'key' => 'https',
                'label' => __('APP_URL uses HTTPS'),
                'ok' => str_starts_with((string) config('app.url'), 'https://'),
                'required' => true,
                'hint' => __('Passkeys, offline use and push notifications only work over HTTPS.'),
            ],
            [
                'key' => 'admin',
                'label' => __('ADMIN_EMAIL is set'),
                'ok' => filled(config('familyos.admin_email')),
                'required' => true,
                'hint' => __('The first admin account comes from ADMIN_EMAIL.'),
            ],
            [
                'key' => 'mail',
                'label' => __('Mail is configured'),
                'ok' => $mailOk,
                'required' => true,
                'hint' => __('Without mail nobody receives sign-in links or invitations. Set MAIL_MAILER and MAIL_HOST.'),
            ],
            [
                'key' => 'mail_from',
                'label' => __('Sender address is set'),
                'ok' => ! in_array((string) config('mail.from.address'), ['', 'hello@example.com'], true),
                'required' => true,
                'hint' => __('Set MAIL_FROM_ADDRESS to an address your mail provider may send from.'),
            ],
            [
                'key' => 'debug',
                'label' => __('Debug mode is off'),
                'ok' => ! config('app.debug'),
                'required' => true,
                'hint' => __('APP_DEBUG=true shows internal details to visitors. Turn it off in production.'),
            ],
            [
                'key' => 'push',
                'label' => __('Push notifications are set up'),
                'ok' => WebPushSender::configured(),
                'required' => false,
                'hint' => __('Optional. Generate keys with php artisan push:vapid-keys and set VAPID_PUBLIC_KEY and VAPID_PRIVATE_KEY.'),
            ],
            // Only for operators who run their own build of the iPhone app.
            ...(filled(config('familyos.apps.ios_app_id')) ? [[
                'key' => 'app_push',
                'label' => __('Push notifications of the iPhone app are set up'),
                'ok' => ApnsSender::configured(),
                'required' => false,
                'hint' => __('Optional. Set APNS_KEY and APNS_KEY_ID to the key from your Apple developer account.'),
            ]] : []),
            // Only when the operator has started to set it up.
            ...(ReviewAccess::configured() ? [[
                'key' => 'review',
                'label' => __('Test account for app reviews is ready'),
                'ok' => ReviewAccess::enabled(),
                'required' => false,
                'hint' => __('Set REVIEW_EMAIL to an address nobody uses here and REVIEW_CODE to at least 16 random letters or digits.'),
            ]] : []),
            [
                'key' => 'legal',
                'label' => __('Imprint and privacy policy exist'),
                'ok' => isset($legal['imprint'], $legal['privacy']),
                'required' => Registration::mode() !== Registration::CLOSED,
                'hint' => __('Needed before other families sign up. Fill in your details under Legal and generate the pages.'),
            ],
        ];
    }

    /** True when a required item is missing. */
    public function hasProblems(): bool
    {
        foreach ($this->items() as $item) {
            if ($item['required'] && ! $item['ok']) {
                return true;
            }
        }

        return false;
    }
}
