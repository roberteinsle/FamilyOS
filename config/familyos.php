<?php

return [

    /*
    | Active modules, in tab bar order. Each key must be registered in the
    | ModuleRegistry by its module's service provider (App\Modules\…).
    | Family-level module settings come later; for now every family gets all
    | active modules.
    */
    'modules' => ['tasks', 'recipes', 'shopping'],

    /*
    | Photos attached to tasks (#29). Stored on the private disk "task-images",
    | re-encoded as WebP without metadata (EXIF, GPS) and scaled down.
    */
    'task_images' => [
        'max_per_task' => 10,
        'max_upload_kb' => 10240,
        'max_side' => 2048,
    ],

    /*
    | Profile pictures of members. Private disk "member-avatars", square WebP
    | without metadata, side in pixels; the upload limit is the one of task photos.
    */
    'avatars' => [
        'side' => 512,
    ],

    /*
    | Supported UI languages. The first entry is the default and the fallback
    | for browser language detection.
    */
    'locales' => [
        'en' => 'English',
        'de' => 'Deutsch',
        'fr' => 'Français',
        'es' => 'Español',
    ],

    /*
    | First admin account. Never hard-coded.
    */
    'admin_email' => env('ADMIN_EMAIL'),

    /*
    | Path of the admin area (Filament). /admin redirects there. Admins need a
    | passkey: the area asks for one on every new session.
    */
    'admin_path' => trim((string) env('ADMIN_PATH', 'verwaltung'), '/') ?: 'verwaltung',

    /*
    | Who can create an account (App\Support\Registration): "open" everyone,
    | "invite" people ask for an invitation and an admin decides, "closed" no
    | requests. The admin and people invited by their family always can.
    */
    'registration_mode' => env('REGISTRATION_MODE', 'invite'),

    /*
    | Public link to the source code (AGPL-3.0), shown on the landing page.
    | Empty: no link.
    */
    'source_url' => env('SOURCE_URL'),

    /*
    | This instance: who runs it and its legal pages. Every value is optional
    | and only set through the environment, so the code never holds anything
    | specific to one instance. Legal pages can also be written in the admin
    | area; an external URL here takes precedence over such a page.
    */
    'instance' => [
        'operator' => env('INSTANCE_OPERATOR'),
        'contact_email' => env('INSTANCE_CONTACT_EMAIL'),
        'imprint_url' => env('INSTANCE_IMPRINT_URL'),
        'privacy_url' => env('INSTANCE_PRIVACY_URL'),
        'terms_url' => env('INSTANCE_TERMS_URL'),
        // Banner on every page, e.g. planned maintenance. Empty: no banner.
        'notice' => env('INSTANCE_NOTICE'),
    ],

    /*
    | Limits per family against abuse on shared instances. 0 = no limit.
    */
    'limits' => [
        'members' => (int) env('FAMILY_MAX_MEMBERS', 12),
        'open_tasks' => (int) env('FAMILY_MAX_OPEN_TASKS', 500),
        'recipes' => (int) env('FAMILY_MAX_RECIPES', 1000),
        'shopping_products' => (int) env('FAMILY_MAX_SHOPPING_PRODUCTS', 1000),
    ],

    /*
    | System mail per day to people without an account, so an open instance
    | cannot be used to send mass mail. 0 = no limit. Sign-in links of existing
    | accounts never count.
    */
    'mail_limits' => [
        'invitations' => (int) env('MAIL_MAX_INVITATIONS_PER_DAY', 200),
        'registrations' => (int) env('MAIL_MAX_REGISTRATIONS_PER_DAY', 200),
        // Requests for an invitation, each one a confirmation mail.
        'access_requests' => (int) env('MAIL_MAX_ACCESS_REQUESTS_PER_DAY', 50),
        'access_requests_per_address' => 3,
        'invitations_per_address' => 3,
        'registrations_per_address' => 5,
    ],

    /*
    | Optional SMTP account per family for family notifications (never for
    | system mail). Hosts must resolve to public addresses unless a
    | self-hoster allows private ones (e.g. a mail server in the same LAN).
    */
    'family_mail' => [
        'allow_private_hosts' => (bool) env('FAMILY_MAIL_ALLOW_PRIVATE_HOSTS', false),
    ],

    /*
    | AI features. Every family brings its own provider key (family page);
    | there is deliberately no key for the whole instance.
    */
    'ai' => [
        // Providers a family can choose from, in this order. 'google' is built in
        // but off: Google's terms exclude apps that people under 18 may use.
        'providers' => env('AI_PROVIDERS', 'anthropic,openai,openrouter'),
        'models' => [
            'anthropic' => env('AI_MODEL', 'claude-opus-5-6'),
            'openai' => env('AI_MODEL_OPENAI', 'gpt-6.2-sol'),
            'google' => env('AI_MODEL_GOOGLE', 'gemini-4-hydrogen'),
            'openrouter' => env('AI_MODEL_OPENROUTER', 'anthropic/claude-opus-5.6'),
        ],
        // For a recipe without a picture. Empty: that provider creates none; Anthropic has no such model.
        'image_models' => [
            'openai' => env('AI_IMAGE_MODEL_OPENAI', 'gpt-image-2.6-flare'),
            'google' => env('AI_IMAGE_MODEL_GOOGLE', 'gemini-nano-banana-2.1'),
            'openrouter' => env('AI_IMAGE_MODEL_OPENROUTER', 'openai/gpt-image-2.6-flare'),
        ],
        // Per family, against surprises on the family's bill.
        'daily_requests' => (int) env('FAMILY_MAX_AI_REQUESTS_PER_DAY', 30),
    ],

    /*
    | Program that reads description and subtitles of public video posts.
    | It is part of the image; without it only the text of a post can be pasted.
    */
    'video' => ['yt_dlp' => env('YT_DLP_PATH', 'yt-dlp')],

    /*
    | Version shown to clients (GET /api/instance). The image sets GIT_SHA.
    */
    'version' => env('APP_VERSION', env('GIT_SHA', 'dev')),

    /*
    | Magic links: lifetime in minutes (standard: at most 15).
    */
    'magic_link_ttl' => 15,

    /*
    | Native apps. ios_app_id = "<Apple team ID>.<bundle ID>"; with it iOS opens
    | sign-in and invitation links in the app. Empty: links open the browser page,
    | which has a button for the app. An app that is not used for token_ttl_days
    | has to sign in again.
    */
    'apps' => [
        'scheme' => 'familyos',
        'ios_app_id' => env('IOS_APP_ID'),
        'token_ttl_days' => 90,
    ],

    /*
    | Sign-in with a fixed code for people who review the app for a store. It
    | opens one sample account with invented data and nothing else. Off unless
    | both are set; the code needs at least 16 letters or digits.
    */
    'review' => [
        'email' => env('REVIEW_EMAIL'),
        'code' => env('REVIEW_CODE'),
    ],

    /*
    | Age a person confirms before creating an account on their own (GDPR,
    | Art. 8). Younger children get an account when a parent invites them.
    */
    'minimum_age' => 16,

    /*
    | Invitation links, into a family or to this instance: lifetime in days.
    */
    'invitation_ttl_days' => 7,

    /*
    | Use CF-Connecting-IP as the visitor IP. Only turn on when the origin is
    | reachable through Cloudflare alone.
    */
    'trust_cloudflare' => (bool) env('TRUST_CLOUDFLARE', false),

    /*
    | Web Push (VAPID). Generate a key pair once with
    | `php artisan push:vapid-keys`; the private key only lives in Coolify.
    | Without keys the app works, just without push notifications.
    */
    'push' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        // Contact for push services: mailto: or https URL. Defaults to APP_URL.
        'subject' => env('VAPID_SUBJECT', env('APP_URL')),
        // The server only posts to the browsers' push services (no SSRF via
        // made-up endpoints). A host matches itself or any subdomain.
        'allowed_hosts' => [
            'fcm.googleapis.com',            // Chrome, Edge, Android
            'push.services.mozilla.com',     // Firefox
            'push.apple.com',                // Safari, iOS home screen apps
            'notify.windows.com',            // Windows
        ],
        // iPhone app: key from Apple (.p8, base64 encoded) and its ID. Team and
        // bundle ID come from IOS_APP_ID. "production" is right for TestFlight
        // and the App Store, false only for development builds.
        'apns' => [
            'key' => env('APNS_KEY'),
            'key_id' => env('APNS_KEY_ID'),
            'production' => (bool) env('APNS_PRODUCTION', true),
        ],
    ],

];
