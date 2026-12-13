<?php

namespace Tests\Support;

use App\Models\FamilyMailSettings;
use App\Services\Mail\FamilyMailerFactory;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

/** Sends through Laravel's array mailer, or fails like an unreachable SMTP server. */
class FakeFamilyMailerFactory extends FamilyMailerFactory
{
    public bool $fail = false;

    /** @var list<FamilyMailSettings> */
    public array $used = [];

    public function make(FamilyMailSettings $settings): Mailer
    {
        $this->used[] = $settings;
        if ($this->fail) {
            throw new RuntimeException('Connection refused by smtp.example.com with user secret-user');
        }

        return Mail::mailer('array');
    }
}
