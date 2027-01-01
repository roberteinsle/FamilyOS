<?php

use App\Mail\AccessConfirmationMail;
use App\Mail\AccessInvitationMail;
use App\Mail\AccessReceivedMail;
use App\Mail\AccessRequestedMail;
use App\Mail\FamilyNotificationMail;
use App\Mail\InvitationMail;
use App\Mail\MagicLinkMail;
use App\Models\LegalPage;
use Illuminate\Mail\Mailable;

// Laravel's mail header shows the Laravel logo for an app that is still called "Laravel".
beforeEach(fn () => config(['app.name' => 'Family Mustermann OS']));

dataset('mails', [
    'sign-in link' => [fn (): Mailable => new MagicLinkMail('https://example.com/login/token', false)],
    'registration' => [fn (): Mailable => new MagicLinkMail('https://example.com/login/token', true)],
    'invitation' => [fn (): Mailable => new InvitationMail('https://example.com/invite/token', 'Erika Mustermann', 'Family Mustermann')],
    'request for an invitation' => [fn (): Mailable => new AccessRequestedMail('Erika Mustermann')],
    'confirmation of a request' => [fn (): Mailable => new AccessConfirmationMail('https://example.com/request-invitation/token', 'Erika')],
    'thanks for a request' => [fn (): Mailable => new AccessReceivedMail('Erika', 'Max Mustermann')],
    'invitation to the instance' => [fn (): Mailable => new AccessInvitationMail('https://example.com/invite/token', 'Erika')],
    'family notification' => [fn (): Mailable => new FamilyNotificationMail('Subject', 'Body', 'https://example.com/tasks', 'family@example.com', null, 'en')],
]);

it('uses the colors of the app and no images', function (Mailable $mail) {
    preg_match_all('/--color-(brand|ink|canvas|line):\s*(#[0-9a-f]{6})/', (string) file_get_contents(resource_path('css/app.css')), $colors);
    expect($colors[2])->toHaveCount(4);

    $html = $mail->render();

    foreach ($colors[2] as $color) {
        expect($html)->toContain($color);
    }
    // #18181b is the button of Laravel's default theme.
    expect($html)->not->toContain('#18181b')->not->toContain('<img');
})->with('mails');

it('translates the footer', function (string $locale, string $text) {
    $html = (new MagicLinkMail('https://example.com/login/token', false))->locale($locale)->render();

    expect($html)->toContain($text);
})->with([
    ['en', 'All rights reserved.'],
    ['de', 'Alle Rechte vorbehalten.'],
    ['fr', 'Tous droits réservés.'],
    ['es', 'Todos los derechos reservados.'],
]);

it('shows the legal links in a paragraph of their own', function (Mailable $mail) {
    LegalPage::create(['type' => 'imprint', 'locale' => 'en', 'content' => '## Operator']);

    expect($mail->render())->toMatch('#<p[^>]*>\s*<small[^>]*>\s*<a href="[^"]*/en/legal/imprint"#');
})->with('mails');
