<?php

declare(strict_types=1);

return [
    // Laravel core providers (must be listed explicitly in this version of the skeleton)
    Illuminate\Filesystem\FilesystemServiceProvider::class,
    Illuminate\Foundation\Providers\ComposerServiceProvider::class,
    Illuminate\Database\DatabaseServiceProvider::class,
    Illuminate\Database\MigrationServiceProvider::class,
    Illuminate\Cache\CacheServiceProvider::class,
    Illuminate\Redis\RedisServiceProvider::class,
    Illuminate\Hashing\HashServiceProvider::class,
    Illuminate\Encryption\EncryptionServiceProvider::class,
    Illuminate\Queue\QueueServiceProvider::class,
    Illuminate\Mail\MailServiceProvider::class,
    Illuminate\Notifications\NotificationServiceProvider::class,
    Illuminate\Pagination\PaginationServiceProvider::class,
    Illuminate\Pipeline\PipelineServiceProvider::class,
    Illuminate\Auth\AuthServiceProvider::class,
    Illuminate\Broadcasting\BroadcastServiceProvider::class,
    Illuminate\Bus\BusServiceProvider::class,
    Illuminate\Cookie\CookieServiceProvider::class,
    Illuminate\Foundation\Providers\FormRequestServiceProvider::class,
    Illuminate\Foundation\Providers\FoundationServiceProvider::class,
    Illuminate\View\ViewServiceProvider::class,
    Illuminate\Session\SessionServiceProvider::class,
    Illuminate\Translation\TranslationServiceProvider::class,
    Illuminate\Validation\ValidationServiceProvider::class,
    // Laravel 12: ConsoleSupportServiceProvider is the aggregate provider that
    // registers ArtisanServiceProvider (db:wipe, db:seed, db:show, db:table,
    // db:monitor, all `make:*` generators, schedule:*, key:generate, etc.).
    // Without it, `php artisan migrate:fresh` fails with
    // "There are no commands defined in the 'db' namespace" because
    // FreshCommand delegates the schema wipe to `db:wipe` internally.
    Illuminate\Foundation\Providers\ConsoleSupportServiceProvider::class,

    // Application providers
    App\Providers\AppServiceProvider::class,
    App\Providers\DomainServiceProvider::class,
];
