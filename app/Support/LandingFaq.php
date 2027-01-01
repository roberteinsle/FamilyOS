<?php

namespace App\Support;

/**
 * Frequently asked questions of the public landing page. The same texts feed
 * the visible section, the FAQPage JSON-LD and llms.txt, so they never differ.
 * Only state what the app really does today; keep it in step with handbuch/.
 */
class LandingFaq
{
    /** @return list<array{question: string, answer: string}> in the current language */
    public static function items(): array
    {
        $app = config('app.name');

        // Only while people can ask for an invitation (App\Support\Registration).
        $invitation = Registration::acceptsRequests() ? [[
            'question' => __('How do I get an invitation?'),
            'answer' => __('Fill in the form “Request an invitation” and confirm your email address. Once it is approved, you get a link by email that is valid for :days days. Then you create your family and invite the others yourself.', ['days' => (int) config('familyos.invitation_ttl_days')]),
        ]] : [];

        return [
            [
                'question' => __('What is mental load?'),
                'answer' => __('Mental load is the constant thinking, planning and remembering that keeps a family running, from the swimming bag to the birthday present. In many families, mothers carry most of it. :app collects these to-dos in a shared list where everyone can see them and take them on.', ['app' => $app]),
            ],
            [
                'question' => __('Is :app only for mothers?', ['app' => $app]),
                'answer' => __('No, :app is for the whole family. The mental load only gets lighter when everyone joins in, so every member can create tasks, take them on and tick them off.', ['app' => $app]),
            ],
            [
                'question' => __('What does :app cost?', ['app' => $app]),
                'answer' => __('Nothing. :app is free of charge, without ads and without a subscription.', ['app' => $app]),
            ],
            ...$invitation,
            [
                'question' => __('Which devices does :app run on?', ['app' => $app]),
                'answer' => __('On iPhone, iPad, Android phones and computers, right in the browser. You can add it to the home screen like an app, without an app store. On iPhone and iPad, notifications need the app on the home screen and iOS 16.4 or later.'),
            ],
            [
                'question' => __('Does :app work without internet?', ['app' => $app]),
                'answer' => __('Yes. You can see your tasks, create new ones and tick them off while offline. As soon as the device is online again, the changes sync on their own.'),
            ],
            [
                'question' => __('Can children take part?'),
                'answer' => __('Yes. Small children do not need an account: parents add them by name, assign tasks to them and tick those off. For a child with their own device, a parent sends an invitation and agrees to the account. Children can then create tasks and tick them off themselves.'),
            ],
            [
                'question' => __('Who can see our data?'),
                'answer' => __('In the app, only the members of your family see your tasks and photos. There are no ads and no tracking. Parents can export all family data as a file or delete the family at any time.'),
            ],
            [
                'question' => __('Can :app read recipes from videos, photos or websites?', ['app' => $app]),
                'answer' => __('Yes. Many recipe websites can be imported by their link. For videos on TikTok, Instagram and Facebook, photos, texts and other pages, a family can add its own AI key; the AI provider bills the family directly. You always check a recipe before it is saved. Without a key, :app uses no AI.', ['app' => $app]),
            ],
            [
                'question' => __('Do I need a password?'),
                'answer' => __('No. You sign in with a link sent to your email or with a passkey, for example your fingerprint or face.'),
            ],
            [
                'question' => __('Can I run :app on my own server?', ['app' => $app]),
                'answer' => __('Yes. :app is open source under the AGPL-3.0 licence and runs with Docker on your own server, a NAS or a Raspberry Pi.', ['app' => $app]),
            ],
        ];
    }
}
