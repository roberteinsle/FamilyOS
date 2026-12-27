<?php

namespace App\Services\Mail;

use App\Models\FamilyMailSettings;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Support\Facades\Mail;

/**
 * Builds a mailer for one family's SMTP account at send time. The global
 * mail configuration (system mail) is never touched.
 */
class FamilyMailerFactory
{
    public const TIMEOUT_SECONDS = 10;

    public function make(FamilyMailSettings $settings): Mailer
    {
        return Mail::build([
            'transport' => 'smtp',
            'scheme' => $settings->encryption === 'ssl' ? 'smtps' : 'smtp',
            'host' => $settings->host,
            'port' => $settings->port,
            'username' => $settings->username,
            'password' => $settings->password,
            // Never send the password without encryption, even if the server offers no STARTTLS.
            'require_tls' => true,
            'timeout' => self::TIMEOUT_SECONDS,
        ]);
    }
}
